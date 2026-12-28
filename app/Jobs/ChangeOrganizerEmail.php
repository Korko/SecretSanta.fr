<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Facades\DrawCrypt;
use App\Models\Draw;
use App\Services\OrganizerEditor;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Delay;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\DB;

// The address asked for on /fix, half an hour later. The current one was told (OrganizerEmailChanged): whoever reads it
// only has to open the panel for nothing to change
#[Backoff(30)]
#[Delay(self::DELAY_MINUTES * 60)]
#[Tries(10)]
final class ChangeOrganizerEmail implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    use Queueable;

    public const int DELAY_MINUTES = 30;

    // Encrypted here, unlike the one WithDrawSecret adds to the payload: it stays in the queue all that time
    private readonly string $secret;

    public function __construct(private readonly int $drawId)
    {
        $this->secret = base64_encode(DrawCrypt::getSecret());
    }

    public function handle(): void
    {
        DrawCrypt::setSecret(base64_decode($this->secret));

        DB::transaction(function (): void {
            // Locked: the panel may be opening right now, or another address being asked for
            $draw = Draw::query()->lockForUpdate()->find($this->drawId);
            $email = $draw?->pending_organizer_email;

            // Given up, or another address was asked for since: its own job is on its way
            if ($draw === null || $email === null || $draw->organizerEmailWaits() || $draw->expired || $draw->organizerReceived()) {
                return;
            }

            $editor = new OrganizerEditor($draw);
            $editor->change($email);
            $editor->send();
        });
    }
}
