<?php

declare(strict_types=1);

use App\Exceptions\DrawEnded;
use App\Http\Middleware\HandleDrawSecret;
use App\Http\Middleware\Language;
use App\Http\Middleware\RefuseCrossSite;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Korko\Validator\ValidatorServiceProvider;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        ValidatorServiceProvider::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // $middleware->throttleApi();

        $middleware->alias([
            'decrypt.secret' => HandleDrawSecret::class,
        ]);

        $middleware->web(remove: [
            EncryptCookies::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
        ]);
        // For every answer: an unknown page has no route, and the link of an ended or deleted draw is refused while binding it,
        // before the middleware of the web routes. Locale from the domain (APP_DOMAIN_*), APP_LOCALE otherwise
        $middleware->append([Language::class, SecurityHeaders::class]);
        // Before the draw or the participant of a link is looked for: a link leading nowhere counts in the limit too
        $middleware->web(prepend: [RefuseCrossSite::class, ThrottleRequests::using('global')]);

        $middleware->priority([
            // Before the bindings: the answer to a link without its signature must not tell whether its draw exists
            ValidateSignature::class,
            SubstituteBindings::class,
            HandleDrawSecret::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Only the field names: the values are names, emails and messages kept encrypted everywhere else
        $exceptions->context(fn (): array => [
            'url' => Request::url(),
            'input_keys' => array_keys(Request::all()),
        ]);

        // Nor the recipient, which the mail server quotes when it refuses an email
        $exceptions->map(function (UnexpectedResponseException $e): UnexpectedResponseException {
            new ReflectionProperty(Exception::class, 'message')->setValue($e, preg_replace('/[^\s<>"]*@[^\s<>"]+/', '[email]', $e->getMessage()));

            return $e;
        });

        $exceptions->render(fn (ValidationException $e, $request) => response()->json([
            'message' => trans('error.validation'),
            'errors' => $e->errors(),
        ], 422));

        // Altered or truncated link: a client error, the "event probably over" page for a browser
        $exceptions->render(fn (InvalidSignatureException $e, HttpRequest $request) => $request->expectsJson()
            ? response()->json(['message' => trans('error.signature')], 403)
            : response()->view('missingDraw', [], 403));

        // An expected answer (the page switches to "over"), not an error to log
        $exceptions->dontReport(DrawEnded::class);

        // Too many draws or emails: the form shows this message, not Laravel's "Too Many Attempts."
        $exceptions->render(fn (ThrottleRequestsException $e, HttpRequest $request) => $request->expectsJson()
            ? response()->json(['message' => trans('error.throttle')], 429, $e->getHeaders())
            : null);
    })->create();
