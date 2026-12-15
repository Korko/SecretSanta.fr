<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Attributes\NeedsDrawSecret;
use App\Channels\TrackedMailChannel;
use App\Models\Draw;
use App\Models\Mail;
use App\Models\Participant;
use DrawCrypt;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\MaxExceptions;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Number;

#[NeedsDrawSecret]
#[Backoff(30)]
#[MaxExceptions(10)]
#[Tries(20)]
final class OrganizerRecap extends Notification implements ShouldBeEncrypted, ShouldQueueAfterCommit, TrackedNotification
{
    use Queueable;
    use SerializesModels;

    public function __construct(private Draw $draw) {}

    /**
     * Also used by TargetDrawn when the organizer takes part in the draw
     *
     * @return array<string, mixed>
     */
    public static function viewData(Draw $draw): array
    {
        return [
            'organizerName' => $draw->organizer_name,
            'expirationDate' => $draw->expires_at->isoFormat('LL'),
            'deletionDate' => $draw->deleted_at->isoFormat('LL'),
            'participantsCount' => $draw->participants->count(),
            ...self::eventDetails($draw),
            'panelLink' => URL::signedRoute('organizerPanel', ['draw' => $draw->hash]).'#'.base64_encode(DrawCrypt::getSecret()),
        ];
    }

    /**
     * "Le jour J" panel of the draw emails: each optional line only shows when given
     *
     * @return array{eventDate: string, location: string|null, budget: string|null}
     */
    public static function eventDetails(Draw $draw): array
    {
        return [
            'eventDate' => $draw->expires_at->isoFormat('dddd LL'),
            'location' => $draw->location,
            'budget' => $draw->budget === null ? null : self::euros($draw->budget),
        ];
    }

    // Tracked (return path, read receipt): a confirmed reception locks /fix, see Draw::organizerReceived()
    /** @return list<string> */
    public function via(Draw $draw): array
    {
        return [TrackedMailChannel::class];
    }

    // Draws made before the recap was tracked get their mail on the first send
    public function getTrackedMail(Participant|Draw $notifiable): Mail
    {
        return $this->draw->recapMail();
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(Draw $draw): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.organizer_recap_title', ['draw' => $this->draw->id]))
            ->view(['emails.organizer_recap', 'emails.organizer_recap_plain'], self::viewData($this->draw))
            ->attachData($this->draw->initialCsv(), $this->draw->initialCsvName(), ['mime' => 'text/csv']);
    }

    // "20 €", "15,50 €": no cents for a round amount
    private static function euros(string $budget): string
    {
        $amount = (float) $budget;
        $formatted = Number::currency($amount, Draw::BUDGET_CURRENCY, app()->getLocale(), $amount === floor($amount) ? 0 : 2);

        return $formatted === false ? $budget.' '.Draw::BUDGET_CURRENCY : $formatted;
    }
}
