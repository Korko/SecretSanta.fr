<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Contracts\WithDrawSecret;
use App\Jobs\ChangeOrganizerEmail;
use App\Models\Draw;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Lang;

// Sent to the organizer's address when /fix is asked to replace it, half an hour later (ChangeOrganizerEmail). If it
// wasn't them, they only have to open their panel
#[Backoff(30)]
#[Tries(10)]
final class OrganizerEmailChanged extends Notification implements ShouldBeEncrypted, ShouldQueueAfterCommit, WithDrawSecret
{
    use Queueable;

    public function __construct(private readonly Draw $draw, private readonly string $newEmail) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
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
            ->subject(Lang::get('emails.organizer_email_changed.title', ['draw' => $this->draw->id]))
            ->view(['emails.organizer_email_changed', 'emails.organizer_email_changed_plain'], [
                'organizerName' => $this->draw->organizer_name,
                'newEmail' => $this->newEmail,
                'minutes' => ChangeOrganizerEmail::DELAY_MINUTES,
            ]);
    }
}
