<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

// Sent to the address a participant wants to move to: typing the code back on their page proves they own it
final class ParticipantEmailCode extends DrawNotification
{
    public function __construct(private readonly string $name, private readonly string $code) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(Lang::get('emails.participant_email_code.title', ['code' => $this->code]))
            ->view(['emails.participant_email_code', 'emails.participant_email_code_plain'], [
                'name' => $this->name,
                'code' => $this->code,
            ]);
    }
}
