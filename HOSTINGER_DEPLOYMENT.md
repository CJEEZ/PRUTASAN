# Deploying PRUTEXPRES to Hostinger

## Keep the admin account and application data

User accounts, including the admin account, are stored in the database. A code
upload does not carry the old database with it. To keep the current admin and
other records, back up the current database and import that backup into the
Hostinger database before deploying migrations. Keep using that same database
for future releases.

Do not run `migrate:fresh`, delete/recreate the database, or import the old
database after running migrations on an empty database. Those actions can
remove or replace existing application data.

## Hostinger setup

1. Choose a Hostinger plan that supports the PHP version required by
   `composer.json` (PHP 8.2 or newer), the required PHP extensions, SSH access,
   Composer, and a MySQL database.
2. Keep the Laravel project outside the publicly served directory when
   possible. Set the website document root to the project's `public` folder.
   Never make the project root (which contains `.env`) publicly accessible.
3. Back up the current database, create the Hostinger database, and import the
   backup before running migrations. Keep a separate backup of uploaded files
   from `storage/app/public`.
4. Configure the production `.env` in the project root. Do not commit or expose
   it. At minimum configure:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.example
   APP_KEY=base64:your-existing-or-new-generated-key
   DB_CONNECTION=mysql
   DB_HOST=your-hostinger-database-host
   DB_PORT=3306
   DB_DATABASE=your_database_name
   DB_USERNAME=your_database_user
   DB_PASSWORD=your_database_password
   PUBLIC_STORAGE_PATH=/absolute/path/to/your/public_html/storage
   IPROG_SMS_API_TOKEN=your_rotated_iprog_sms_api_token
   IPROG_SMS_PROVIDER=0
   ADMIN_EMAIL=admin@fruitexpress.com
   ADMIN_NAME=Admin User
   # Optional when using the secure interactive admin:ensure prompt
   ADMIN_PASSWORD=
   ```

   Keep the same `APP_KEY` and database between deployments. Never use the
   sample values above as actual credentials.
   `PUBLIC_STORAGE_PATH` must point to the writable `storage` directory served
   at `https://your-domain.example/storage`. Hostinger uses the site's
   `public_html/storage` directory; local development can omit this variable
   and uses `storage/app/public`.
   SMS credentials belong only in the environment file or hosting secrets,
   never in source control or chat. Rotate any token that has been exposed.
   When the IPROG token is configured, checkout informs customers that order,
   payment, status, and delivery updates will be sent by SMS to the supplied
   phone number. If the token is unset, checkout clearly indicates that SMS
   updates are unavailable. New orders only enable SMS when the token is
   configured at checkout; existing orders retain their current setting. After
   changing production environment values, rebuild Laravel's cached
   configuration with `php artisan config:clear` followed by
   `php artisan config:cache`.
5. From the project root using Hostinger SSH/Terminal, install production
   dependencies, build or upload the Vite assets, and run migrations:

   ```sh
   composer install --no-dev --optimize-autoloader
   php artisan config:clear
   php artisan migrate --force
   php artisan admin:ensure
   php artisan admin:status
   php artisan storage:link
   php artisan config:cache
   ```

   If Node.js is unavailable on the hosting plan, run `npm ci` and `npm run
   build` locally, then upload `public/build`.
6. Set writable permissions for `storage` and `bootstrap/cache`. Confirm the
   domain's document root serves the Laravel `public` directory.

## Email notifications

Every new in-app notification is emailed to its recipient's account email
address. This includes order, return, message, promotion, wallet, and system
notifications. Email delivery runs after the database transaction commits.
Transport failures are written to the Laravel log; the in-app notification is
kept.

To enable delivery from Hostinger, create or activate a mailbox for the domain
in hPanel, then configure the production `.env` with that mailbox's SMTP
credentials:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=notifications@your-domain.example
MAIL_PASSWORD=your-mailbox-password
MAIL_FROM_ADDRESS=notifications@your-domain.example
MAIL_FROM_NAME="${APP_NAME}"
```

Replace the example mailbox and password with the real values. Never commit
them or share them in chat. After updating the production environment, rebuild
Laravel's cached configuration:

```sh
php artisan config:clear
php artisan config:cache
```

The local `.env.example` intentionally uses the `log` mailer, which records
messages locally instead of delivering them. Production SMTP credentials are
required for real email delivery.

## Admin account behavior

`php artisan admin:ensure` creates the canonical admin only if that email is
missing. It restores that account if it was soft-deleted, but will not replace
an existing admin's password during a routine deploy. If `ADMIN_PASSWORD` is
not configured, the command securely prompts for a password and confirmation
when run from an interactive SSH terminal. It never writes the password into
the database unhashed or prints it.

To create a missing admin on Hostinger without putting a password in `.env`,
run this from an interactive SSH terminal:

```sh
php artisan config:clear
php artisan admin:ensure
php artisan config:cache
```

For an existing admin whose password needs to be reset, run
`php artisan admin:ensure --reset-password`; it will securely prompt for a new
password and confirmation when `ADMIN_PASSWORD` is not set. If `ADMIN_PASSWORD`
is configured, that protected value is used instead.

If the canonical email already belongs to a non-admin account, the command
fails without changing that account. Resolve the email conflict deliberately
before provisioning the admin.

If admin sign-in fails, first check `ADMIN_EMAIL` against the admin account's
email in the imported database. Then run `php artisan config:clear` followed
by `php artisan admin:status`. If the account exists but its password is not
working, run `php artisan admin:ensure --reset-password` and enter a new
password in the secure terminal prompts, then rebuild the config cache.
