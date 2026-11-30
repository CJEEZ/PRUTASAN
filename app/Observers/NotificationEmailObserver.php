<?php

namespace App\Observers;

use App\Mail\EventNotificationMail;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class NotificationEmailObserver
{
    public function created(Notification $notification): void
    {
        $notificationId = $notification->getKey();

        DB::afterCommit(function () use ($notificationId): void {
            $eventNotification = Notification::with('user')->find($notificationId);

            if (! $eventNotification || ! $eventNotification->user) {
                Log::warning('Email notification skipped because its recipient is unavailable.', [
                    'notification_id' => $notificationId,
                ]);

                return;
            }

            $recipient = $eventNotification->user;

            try {
                Mail::to($recipient->email)->send(
                    new EventNotificationMail($eventNotification, $recipient->name),
                );
            } catch (TransportExceptionInterface $exception) {
                Log::error('Failed to deliver an event notification email.', [
                    'notification_id' => $eventNotification->id,
                    'user_id' => $recipient->id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        });
    }
}
