<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\WithDrawSecret;
use App\Mail\DkimTransport;
use App\Solvers\CycleSolver;
use App\Solvers\SolverInterface;
use DrawCrypt;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Crypto\DkimSigner;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     */
    public const string HOME = '/home';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            SolverInterface::class,
            CycleSolver::class
        );

        // Dates are written in the app timezone: the session must use the same one so that MySQL stores real UTC.
        // The current offset (DST included), computed per request as the config may be cached
        foreach (['mysql', 'mariadb'] as $connection) {
            config(["database.connections.$connection.timezone" => date('P')]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->bootJobs();
        $this->bootMail();
        $this->bootRateLimiters();

        // No migrate:fresh, db:wipe... in production. Essentials only does it when APP_ENV is "production", not "prod"
        DB::prohibitDestructiveCommands($this->app->environment(['prod', 'production']));
    }

    // Here and not in routes/web.php, which is not loaded once the routes are cached
    public function bootRateLimiters(): void
    {
        // Every page and call (whole web group, see bootstrap/app.php)
        RateLimiter::for('global', fn (Request $request): Limit => Limit::perMinute(100)->by((string) $request->ip()));

        // Each of these sends emails, to any address for a new draw: keeps the domain reputation safe from spam.
        // Only the requests that went through count: a refused form (no solution, typo) sends nothing
        RateLimiter::for('draw', fn (Request $request): Limit => Limit::perHour(20)->by((string) $request->ip())
            ->after(fn (Response $response): bool => $response->isSuccessful()));
        // The tracking of a draw is followed by websocket, polled only without one
        RateLimiter::for('tracking', fn (Request $request): Limit => Limit::perMinute(30)->by((string) $request->ip()));
        RateLimiter::for('email', fn (Request $request): Limit => Limit::perHour(60)->by((string) $request->ip())
            ->after(fn (Response $response): bool => $response->isSuccessful()));
    }

    public function bootMail(): void
    {
        Mail::extend('dkim', function (array $config): DkimTransport {
            $signer = new DkimSigner(
                'file://'.config()->string('mail.dkim_private_key'),
                config()->string('mail.dkim_domain'),
                config()->string('mail.dkim_selector'),
                ['algorithm' => config('mail.dkim_algo')],
                config()->string('mail.dkim_passphrase'),
            );

            return new DkimTransport(
                Mail::createSymfonyTransport(config()->array('mail.mailers.'.(is_string($config['mailer'] ?? null) ? $config['mailer'] : ''))),
                $signer,
            );
        });
    }

    public function bootJobs(): void
    {
        Queue::createPayloadUsing(function (?string $connection, ?string $queue, array $payload): array {
            $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
            // The worker renders the emails: in the language of the request (domain), not APP_LOCALE
            $data['locale'] = $this->app->getLocale();
            // The secret only for what asks for it: the job itself at this point, or the notification it sends
            $job = $data['commandName'] ?? null;
            if (($job instanceof SendQueuedNotifications ? $job->notification : $job) instanceof WithDrawSecret) {
                $data['secret'] = base64_encode(DrawCrypt::getSecret());
            }

            return ['data' => $data];
        });

        $this->app->make(Dispatcher::class)->listen(JobProcessing::class, function (JobProcessing $event): void {
            // A job without secret gets a new one, like a new draw, not the one of the previous job:
            // it would encrypt with it and send it in its links. Decrypting existing data then fails
            // The sync queue runs the job in the request: a job that did not ask for the secret keeps the request's
            // data.iv: its former name, in jobs queued before the rename
            $secret = data_get($event->job->payload(), 'data.secret', data_get($event->job->payload(), 'data.iv'));
            if ($event->connectionName !== 'sync' || is_a($event->job->resolveName(), WithDrawSecret::class, true)) {
                DrawCrypt::setSecret(is_string($secret) ? base64_decode($secret) : DrawCrypt::generateSecret());
            }

            $locale = data_get($event->job->payload(), 'data.locale');
            if (is_string($locale)) {
                $this->app->setLocale($locale);
            }
        });
    }
}
