<?php

declare(strict_types=1);

use App\Contracts\WithDrawSecret;
use App\Providers\ComposerServiceProvider;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

arch()->preset()->php();
arch()->preset()->security()->ignoring(['assert', ComposerServiceProvider::class]); // fixed git commands for the footer version

// kit presets not enabled: strict() forbids protected methods in final classes (Eloquent accessors),
// laravel() needs resource-style controllers.

// Sent from inside transactions (new draw, participants change): nothing must go out if it rolls back
arch('notifications are queued after the transaction commits')
    ->expect('App\Notifications')
    ->classes()
    ->toImplement(ShouldQueueAfterCommit::class);

// They hold names, addresses and messages, in a draw the worker can't read without its secret
arch('notifications wait encrypted, with the draw secret')
    ->expect('App\Notifications')
    ->classes()
    ->toImplement([ShouldBeEncrypted::class, WithDrawSecret::class]);

// The page told to refresh would read the data from before the change
arch('events are broadcast after the transaction commits')
    ->expect('App\Events')
    ->classes()
    ->toImplement(ShouldDispatchAfterCommit::class);

// A failed job is not kept (config/queue.php): a mail server hiccup must not lose the email
arch('notifications are retried', function (): void {
    expect('App\Notifications')->classes()->toHaveAttribute(Tries::class);
    expect('App\Notifications')->classes()->toHaveAttribute(Backoff::class);
});
