<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Contracts\WithDrawSecret;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Lang;

// Sent to the previous organizer address when the browser that made the draw corrects it: the link of the panel sent
// there stopped working. Most likely someone else's address: not a word of the new one
#[Backoff(30)]
#[Tries(10)]
final class OrganizerLinkReplaced extends Notification implements ShouldBeEncrypted, ShouldQueueAfterCommit, WithDrawSecret
{
    use Queueable;

    public function __construct(private readonly int $drawId, private readonly string $organizerName) {}

    /**
     * Get the notification's delivery channels.
     */
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(Lang::get('emails.organizer_email_changed.title', ['draw' => $this->drawId]))
            ->view(['emails.organizer_link_replaced', 'emails.organizer_link_replaced_plain'], [
                'organizerName' => $this->organizerName,
            ]);
    }
}
