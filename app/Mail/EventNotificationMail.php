<?php

namespace App\Mail;

use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Notification $eventNotification,
        public string $recipientName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'FruitExpress notification: '.$this->eventNotification->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notifications.event',
            text: 'emails.notifications.event-text',
        );
    }
}
