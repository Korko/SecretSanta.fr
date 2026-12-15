<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Channels\TrackedMailChannel;
use App\Models\DearSanta as DearSantaModel;
use App\Models\Draw;
use App\Models\Mail;
use App\Models\Participant;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Queue\SerializesModels;

final class DearSanta extends DrawNotification implements TrackedNotification
{
    use SerializesModels;

    public function __construct(private DearSantaModel $dearSanta) {}

    /**
     * Get the notification's delivery channels.
     */
    /** @return list<string> */
    public function via(Participant $santa): array
    {
        return [TrackedMailChannel::class];
    }

    public function getTrackedMail(Participant|Draw $notifiable): Mail
    {
        return $this->dearSanta->mail;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(Participant $santa): MailMessage
    {
        $url = $santa->pageUrl();

        return (new MailMessage)
            ->subject(__('emails.dear_santa.title', ['draw' => $santa->draw->id]))
            ->view(['emails.dearsanta', 'emails.dearsanta_plain'], [
                'content' => $this->dearSanta->mail_body,
                'targetName' => $santa->target->name,
                'dearSantaLink' => $url,
            ]);
    }
}
