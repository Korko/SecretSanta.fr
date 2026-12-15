<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Attributes\NeedsDrawSecret;
use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Lang;

// Not tracked on purpose: the santa's row on the organizer panel would start over right after a change of
// participants, and show who now gives to whom (the newcomer's santa, for one)
#[NeedsDrawSecret]
#[Backoff(30)]
#[Tries(10)]
final class TargetWithdrawn extends Notification implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * Get the notification's delivery channels.
     */
    /** @return list<string> */
    public function via(Participant $santa): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(Participant $santa): MailMessage
    {
        $title = Lang::get('emails.target_withdrawn.title', [
            'draw' => $santa->draw->id,
        ]);

        return (new MailMessage)
            ->subject($title)
            ->view(['emails.target_withdrawn', 'emails.target_withdrawn_plain'], [
                'santaName' => $santa->name,
                // The new target, what they wrote to their santa and the ideas given for them, in this single email
                ...TargetMessages::viewData($santa),
            ]);
    }
}
