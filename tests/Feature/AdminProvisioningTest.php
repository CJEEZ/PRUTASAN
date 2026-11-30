<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'admin.email' => 'admin@example.com',
            'admin.name' => 'Deployment Admin',
            'admin.password' => 'initial-admin-password-123',
        ]);
    }

    public function test_admin_ensure_creates_the_canonical_admin_from_configuration(): void
    {
        $this->assertSame(0, Artisan::call('admin:ensure'));

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame('Deployment Admin', $admin->name);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('initial-admin-password-123', $admin->password));
    }

    public function test_admin_ensure_does_not_change_an_existing_admin_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'admin',
            'password' => 'existing-admin-password',
        ]);

        config(['admin.password' => 'new-deployment-password-456']);

        $this->assertSame(0, Artisan::call('admin:ensure'));

        $this->assertTrue(Hash::check('existing-admin-password', $admin->fresh()->password));
    }

    public function test_admin_ensure_restores_a_soft_deleted_admin_without_changing_its_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'admin',
            'password' => 'existing-admin-password',
        ]);
        $admin->delete();

        $this->assertSame(0, Artisan::call('admin:ensure'));

        $this->assertNull($admin->fresh()->deleted_at);
        $this->assertTrue(Hash::check('existing-admin-password', $admin->fresh()->password));
    }

    public function test_admin_password_changes_only_when_explicitly_requested(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'admin',
            'password' => 'existing-admin-password',
        ]);

        $this->assertSame(0, Artisan::call('admin:ensure', ['--reset-password' => true]));

        $this->assertTrue(Hash::check('initial-admin-password-123', $admin->fresh()->password));
    }

    public function test_admin_ensure_fails_without_a_password_in_noninteractive_mode(): void
    {
        config(['admin.password' => null]);

        $this->assertSame(1, Artisan::call('admin:ensure', ['--no-interaction' => true]));
        $this->assertDatabaseMissing('users', ['email' => 'admin@example.com']);
    }

    public function test_admin_ensure_prompts_securely_when_no_password_is_configured(): void
    {
        config(['admin.password' => null]);

        $this->artisan('admin:ensure')
            ->expectsQuestion('Admin password (at least 12 characters)', 'interactive-admin-password-123')
            ->expectsQuestion('Confirm admin password', 'interactive-admin-password-123')
            ->expectsOutput('Canonical admin account created.')
            ->assertExitCode(0);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('interactive-admin-password-123', $admin->password));
    }

    public function test_admin_status_reports_a_ready_admin_without_revealing_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $this->assertSame(0, Artisan::call('admin:status'));
        $this->assertStringContainsString('exists, has the admin role, and is active', Artisan::output());
        $this->assertStringNotContainsString('initial-admin-password-123', Artisan::output());
    }

    public function test_admin_status_fails_when_the_configured_email_does_not_match_an_admin(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'seller',
        ]);

        $this->assertSame(1, Artisan::call('admin:status'));
        $this->assertStringContainsString('not an admin', Artisan::output());
    }

    public function test_database_seeder_preserves_existing_admin_account_and_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'role' => 'admin',
            'password' => 'existing-admin-password',
        ]);

        $this->seed();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);
        $this->assertTrue(Hash::check('existing-admin-password', $admin->fresh()->password));
    }
}
