<?php

declare(strict_types=1);

namespace App\Central\Billing\Notifications;

use App\Central\Billing\Reminders\ReminderMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A subscription reminder to a school's Super Admin or the school's own address (D-234), in plain Indonesian, with
 * a button to the school's Langganan page. Sent from the reminder job, so it is not queued again.
 */
final class SubscriptionReminderMail extends Mailable
{
    public function __construct(
        public readonly ReminderMessage $reminder,
        public readonly ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reminder->subject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.billing.pengingat-langganan', with: [
            'greeting' => $this->recipientName === null || $this->recipientName === '' ? 'Halo' : 'Halo, '.$this->recipientName,
            'paragraphs' => $this->reminder->paragraphs,
            'actionLabel' => $this->reminder->actionLabel,
            'actionUrl' => $this->reminder->actionUrl,
        ]);
    }
}
