<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Draw;
use DrawCrypt;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\URL;

// Sent to the organizer when a participant leaves the draw from their own page (their santa got a new target):
// they can bring them back from their panel, if someone else got their email and withdrew in their place
final class ParticipantWithdrew extends DrawNotification
{
    public function __construct(private readonly string $name) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $draw = $notifiable instanceof Draw ? $notifiable : null;

        return (new MailMessage)
            ->subject(Lang::get('emails.participant_withdrew.title', ['draw' => $draw?->id, 'name' => $this->name]))
            ->view(['emails.participant_withdrew', 'emails.participant_withdrew_plain'], [
                'organizerName' => $draw?->organizer_name,
                'name' => $this->name,
                'panelLink' => $draw instanceof Draw ? URL::signedRoute('organizerPanel', ['draw' => $draw->hash]).'#'.base64_encode(DrawCrypt::getSecret()) : '',
            ]);
    }
}
