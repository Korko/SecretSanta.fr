<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Draw;
use App\Notifications\OrganizerRecap;
use App\Notifications\TargetDrawn;

// The organizer's own address, when their panel can't fix it: its link went to a wrong one
final readonly class OrganizerEditor
{
    public function __construct(private Draw $draw) {}

    // The links already sent stop working, whoever got them (see RefuseReplacedLink): the panel, with the participant
    // part it holds
    public function correct(string $email): void
    {
        // Before changing organizer_email, by which the organizer of an older draw is known
        $organizer = $this->draw->organizer;

        $this->draw->organizer_email = $email;
        $this->draw->organizer_received_at = null; // whoever opened the panel, not from this address
        $this->draw->link_version++;
        $this->draw->save();

        if ($organizer !== null) {
            $organizer->email = $email;
            $organizer->replaceLink();
            $organizer->save();
        }

        ($organizer->mail ?? $this->draw->recapMail())->markAsCreated();
    }

    // Like at the draw: taking part, the organizer gets the recap within their target email only
    public function send(): void
    {
        $organizer = $this->draw->organizer;
        if ($organizer !== null) {
            // With what their target wrote or was given: a new address never got it
            $organizer->mail->markAsCreated();
            $organizer->notify(new TargetDrawn);
        } else {
            $this->draw->recapMail()->markAsCreated();
            $this->draw->notify(new OrganizerRecap($this->draw));
        }
    }
}
