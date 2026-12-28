<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Participant;
use DrawCrypt;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use RuntimeException;

it('stores nothing people typed in clear', function (): void {
    Notification::fake();

    // "typed-" can't appear by chance in an encrypted value, which is base64
    ajaxPost('/', drawForm([
        'participant-organizer' => null,
        'organizer' => ['name' => 'typed-organizer', 'email' => 'typed-organizer@example.com'],
        'participants' => [
            ['name' => 'typed-one', 'email' => 'typed-one@example.com'],
            ['name' => 'typed-two', 'email' => 'typed-two@example.com'],
            ['name' => 'typed-three', 'email' => 'typed-three@example.com'],
        ],
        'title' => 'typed-title',
        'content-email' => 'typed-content {TARGET}',
        'data-location' => 'typed-place',
        'data-budget' => '4242.42',
    ]))->assertSuccessful();

    $draw = Draw::query()->sole();
    $participant = $draw->participants->first();
    ajaxPost(URL::signedRoute('dearSanta.contact', ['participant' => $participant]), ['content' => 'typed-message'])->assertSuccessful();
    ajaxPost(URL::signedRoute('dearSanta.suggest', ['participant' => $participant]), ['recipient' => $participant->santa->hash, 'content' => 'typed-idea'])->assertSuccessful();
    ajaxPost(URL::signedRoute('dearSanta.request_email_change', ['participant' => $participant]), ['email' => 'typed-new@example.com'])->assertSuccessful();
    ajaxPost(URL::signedRoute('dearSanta.report', ['participant' => $participant]), ['reason' => 'not_me'])->assertSuccessful();

    // It is all there, for who has the draw secret
    expect($draw)->mail_title->toBe('typed-title')->mail_body->toBe('typed-content {TARGET}')->location->toBe('typed-place')->budget->toBe('4242.42')
        ->and($participant->fresh())->name->toBe('typed-one')->pending_email->toBe('typed-new@example.com')
        ->and($participant->dearSantas->sole()->mail_body)->toBe('typed-message')
        ->and($participant->sentSuggestions->sole()->mail_body)->toBe('typed-idea');

    $stored = collect(Schema::getTables())->map(fn (array $table): string => DB::table($table['name'])->get()->toJson())->implode("\n");
    expect($stored)->not->toContain('typed-')
        ->not->toContain('4242.42');
});

it('logs an unexpected error without what people typed, nor their link', function (): void {
    $contexts = [];
    Log::listen(function (MessageLogged $logged) use (&$contexts): void {
        $contexts[] = Arr::except($logged->context, 'exception');
    });
    Route::post('/failing', fn (): never => throw new RuntimeException('Out of order'));

    ajaxPost('/failing?signature=typed-signature', ['name' => 'typed-name', 'participants' => [['email' => 'typed@example.com']]])->assertServerError();

    expect($contexts)->toBe([['url' => url('/failing'), 'input_keys' => ['name', 'participants', 'signature']]]);
});

it('picks the language from the domain', function (string $host, string $lang): void {
    config(['app.domains' => ['fr' => 'example.fr', 'en' => 'example.com']]);

    $this->get("https://{$host}/")
        ->assertSuccessful()
        ->assertSee('<html class="no-js" lang="'.$lang.'">', false);
})->with([
    ['example.fr', 'fr'],
    ['www.example.fr', 'fr'],
    ['example.com', 'en'],
    ['localhost', 'fr'],
]);

it('answers an unknown page with the 404 status, in the language of the domain', function (string $host, string $lang): void {
    config(['app.domains' => ['fr' => 'example.fr', 'en' => 'example.com']]);

    $this->get("https://{$host}/no-such-page")
        ->assertNotFound()
        ->assertSee('<title>'.e(trans('404.title', locale: $lang)).'</title>', false);
})->with([['example.fr', 'fr'], ['example.com', 'en']]);

it('says in the language of the domain that an event is over', function (): void {
    Notification::fake();
    config(['app.domains' => ['fr' => 'example.fr', 'en' => 'example.com']]);
    URL::forceRootUrl('https://example.com');
    $draw = drawInCircle(3);
    $this->travelTo($draw->ends_at);

    $this->get(URL::signedRoute('dearSanta', ['participant' => $draw->participants->first()]))
        ->assertNotFound()
        ->assertSee(trans('404.title', locale: 'en'));
});

it('says that it is over to who opens the links of a deleted draw, or the one of someone who left', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$left, $other] = $draw->participants;
    $page = fn (Participant $participant): string => URL::signedRoute('dearSanta', ['participant' => $participant]);
    $panel = URL::signedRoute('organizerPanel', ['draw' => $draw]);

    withdraw($left);
    $this->get($page($left))->assertNotFound()->assertViewIs('missingDraw');
    $this->get($page($other))->assertSuccessful()->assertViewIs('dearSanta');

    $draw->delete();
    foreach ([$page($other), $panel] as $link) {
        $this->get($link)->assertNotFound()->assertViewIs('missingDraw');
    }
});

it('shows every question of the FAQ, with its answer', function (): void {
    $page = $this->get('/faq')->assertSuccessful();

    foreach (trans('faq.questions') as $questions) {
        foreach ($questions as $question => $answer) {
            $page->assertSeeInOrder([$question, $answer]);
        }
    }
});

it('shows the pages around the draws', function (string $url, string $view): void {
    $this->get($url)->assertSuccessful()->assertViewIs($view);
})->with([
    'the legal notice' => ['/legal', 'legal'],
    'the correction of an address' => ['/fix', 'fixOrganizer'],
]);

it('sends the security headers', function (): void {
    $this->get('/')
        ->assertSuccessful()
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('sends the security headers with the pages not found too', function (string $url): void {
    $this->get($url)
        ->assertNotFound()
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy');
})->with([
    'unknown page' => '/cette-page-n-existe-pas',
    'link of a deleted draw' => fn (): string => URL::signedRoute('organizerPanel', ['draw' => 'zzzzz']),
]);

it('answers a link without its signature the same way whether its draw exists or not', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();

    foreach (["/org/{$draw->hash}", '/org/zzzzz', "/dearSanta/{$draw->participants->first()->hash}", '/dearSanta/zzzzz'] as $url) {
        $this->get($url)->assertForbidden()->assertViewIs('missingDraw');
    }
});

it('counts the links leading nowhere in the limit of requests', function (): void {
    $url = URL::signedRoute('organizerPanel', ['draw' => 'zzzzz']);

    for ($i = 0; $i < 100; $i++) {
        $this->get($url)->assertNotFound();
    }

    $this->get($url)->assertTooManyRequests();
});

it('only lets the site scripts run, the inline one through its nonce', function (): void {
    $response = $this->get('/')->assertSuccessful();

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("frame-ancestors 'none'", "object-src 'none'", "base-uri 'self'")
        ->and($csp)->toMatch("/script-src 'self' 'nonce-[^']+'(;|$)/")
        ->and($csp)->not->toContain('https:')
        ->and($csp)->not->toContain('*');

    // The @javascript block (window.global) carries the nonce of the header, a new one on each response
    preg_match("/'nonce-([^']+)'/", $csp, $nonce);
    $response->assertSee('<script nonce="'.$nonce[1].'">', false);
    expect($this->get('/')->headers->get('Content-Security-Policy'))->not->toContain($nonce[1]);
});

it('answers an altered link with a client error, not a server one', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $panel = URL::signedRoute('organizerPanel', ['draw' => $draw]);
    $fetch = URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]);

    $this->get($panel.'x')->assertForbidden()->assertViewIs('missingDraw');
    ajaxGet($fetch.'x')->assertForbidden()->assertJsonPath('message', trans('error.signature'));

    // The secret is the URL hash: truncated or altered
    ajaxGet($fetch, ['X-DRAW-SECRET' => base64_encode('short')])->assertForbidden();
    ajaxGet($fetch, ['X-DRAW-SECRET' => base64_encode(random_bytes(mb_strlen(DrawCrypt::getSecret(), '8bit')))])->assertForbidden();
});

// Every address about a draw or one of its participants, those to come included. The secret comes after the # of the links: no log
// has it. The pages open without it, as they hold nothing of the draw, and so do the channels, which only tell what became of an email
it('opens nothing of a draw without a signed link and its secret', function (bool $signed, bool $secret, array $open): void {
    Notification::fake();
    $draw = drawInCircle(4, ['targets_revealed_at' => now()]);
    $parameters = ['draw' => $draw, 'participant' => $draw->participants->first()];
    $headers = ['X-DRAW-SECRET' => base64_encode($secret ? DrawCrypt::getSecret() : random_bytes(16))];

    $opened = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RegisteredRoute $route): bool => array_intersect($route->parameterNames(), array_keys($parameters)) !== [])
        ->reject(function (RegisteredRoute $route) use ($signed, $parameters, $headers): bool {
            $needed = Arr::only($parameters, $route->parameterNames());
            $link = $signed ? URL::temporarySignedRoute($route->getName(), 3600, $needed) : route($route->getName(), $needed);

            return prepareAjax($headers)->json($route->methods()[0], $link)->isForbidden();
        });

    expect($opened->map->getName()->values()->all())->toEqualCanonicalizing($open);
})->with([
    'not signed' => [false, true, []],
    'with another secret' => [true, false, ['dearSanta', 'dearSanta.broadcastAuth', 'organizerPanel', 'organizerPanel.broadcastAuth']],
]);

it('still reads the draw secret from X-HASH-IV, sent by pages loaded before the rename', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $fetch = URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]);
    $secret = base64_encode(DrawCrypt::getSecret());

    DrawCrypt::setSecret(DrawCrypt::generateSecret());
    ajaxGet($fetch, ['X-DRAW-SECRET' => '', 'X-HASH-IV' => $secret])->assertSuccessful();
});

it('keeps security.txt valid: its Expires field is due for renewal a month ahead', function (): void {
    preg_match('/^Expires: (.+)$/m', (string) file_get_contents(public_path('.well-known/security.txt')), $match);

    // RFC 9116: required, and less than a year ahead. This fails a month before it lapses, to renew it in time
    expect($match[1] ?? null)->not->toBeNull()
        ->and(Date::parse($match[1])->isAfter(now()->addMonth()))->toBeTrue()
        ->and(Date::parse($match[1])->isBefore(now()->addYear()->addMonth()))->toBeTrue();
});
