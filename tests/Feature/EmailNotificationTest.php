<?php

namespace Tests\Feature;

use App\Mail\EventNotificationMail;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class EmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_in_app_notifications_are_emailed_to_the_recipient_after_commit(): void
    {
        Mail::fake();

        $recipient = User::factory()->create([
            'email' => 'fruitexpress-customer@example.com',
        ]);

        $notification = DB::transaction(fn (): Notification => Notification::create([
            'user_id' => $recipient->id,
            'type' => 'message',
            'title' => 'A new message',
            'message' => 'Your seller sent you an update.',
        ]));

        DB::commit();

        Mail::assertSent(EventNotificationMail::class, function (EventNotificationMail $mail) use ($notification, $recipient): bool {
            $mail->assertSeeInHtml('Your seller sent you an update.');
            $mail->assertSeeInText('Your seller sent you an update.');

            return $mail->hasTo($recipient->email)
                && $mail->eventNotification->is($notification)
                && $mail->recipientName === $recipient->name;
        });
    }

    public function test_notifications_from_rolled_back_transactions_are_not_emailed(): void
    {
        Mail::fake();

        $recipient = User::factory()->create();

        try {
            DB::transaction(function () use ($recipient): void {
                Notification::create([
                    'user_id' => $recipient->id,
                    'type' => 'order_update',
                    'title' => 'Order updated',
                    'message' => 'Your order has shipped.',
                ]);

                throw new RuntimeException('Roll back the test transaction.');
            });
        } catch (RuntimeException) {
            // The test intentionally rolls back to verify after-commit delivery.
        }

        Mail::assertNothingSent();
    }
}
