<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Attributes\NeedsDrawSecret;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

// A mail about a draw: queued once the transaction is committed, encrypted, with the draw secret to read its data.
// Laravel reads Backoff and Tries up the parents: a notification overrides them with its own attribute
#[NeedsDrawSecret]
#[Backoff(30)]
#[Tries(10)]
abstract class DrawNotification extends Notification implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    use Queueable;
}
