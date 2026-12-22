<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use NunoMaduro\Essentials\Configurables\ShouldBeStrict;

// APP_ENV is "prod" for the scheduler, "production" for Laravel and its packages: both must do
dataset('production', ['prod', 'production']);

it('deletes the ended draws and reads the bounces in production', function (string $environment): void {
    $events = collect(resolve(Schedule::class)->events());

    foreach (['model:prune', 'secretsanta:parse-bounces', 'secretsanta:clean-bounces'] as $command) {
        $event = $events->firstOrFail(fn (Event $event): bool => str_contains((string) $event->command, $command));
        expect($event->runsInEnvironment($environment))->toBeTrue()
            ->and($event->runsInEnvironment('local'))->toBeFalse();
    }
})->with('production');

it('does not break a page for a lazy loading in production', function (string $environment, bool $strict): void {
    $server = $_SERVER;
    $_SERVER['APP_ENV'] = $environment;

    try {
        expect((require config_path('essentials.php'))[ShouldBeStrict::class])->toBe($strict);
    } finally {
        $_SERVER = $server;
    }
})->with([['prod', false], ['production', false], ['local', true]]);

it('refuses the commands emptying the database in production', function (string $environment): void {
    app()->detectEnvironment(fn (): string => $environment);

    try {
        new AppServiceProvider(app())->boot();

        // Only shows its queries if it is not refused
        $this->artisan('migrate:rollback', ['--pretend' => true, '--force' => true])->assertFailed();
    } finally {
        // The migrations are rolled back after each test
        app()->detectEnvironment(fn (): string => 'testing');
        DB::prohibitDestructiveCommands(false);
    }
})->with('production');
