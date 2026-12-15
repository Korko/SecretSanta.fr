<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ReportReason;
use App\Models\Draw;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

// Sent to the organizer when a participant reports their target email: a mistyped address is best fixed
// right away, before the right person thinks they were forgotten
final class ParticipantReported extends DrawNotification
{
    public function __construct(private readonly string $name, private readonly string $email, private readonly ReportReason $reason) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(Draw $draw): MailMessage
    {
        return (new MailMessage)
            ->subject(Lang::get('emails.participant_reported.title', ['draw' => $draw->id, 'name' => $this->name]))
            ->view(['emails.participant_reported', 'emails.participant_reported_plain'], [
                'organizerName' => $draw->organizer_name,
                'name' => $this->name,
                'email' => $this->email,
                'reason' => $this->reason->value,
                'panelLink' => $draw->panelUrl(),
            ]);
    }
}
