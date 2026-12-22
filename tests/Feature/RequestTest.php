<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Draw;
use DrawCrypt;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

it('stores nothing people typed in clear', function (): void {
    Notification::fake();

    // "typed-" can't appear by chance in an encrypted value, which is base64
    ajaxPost('/', drawForm([
        'participant-organizer' => '0',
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

it('translates the 404 page', function (string $lang, string $title): void {
    App::setLocale($lang);

    $this->view('errors.404')->assertSee($title, false);
})->with([
    ['fr', 'Oups, cette page n&#039;existe pas'],
    ['en', 'Oops, this page does not exist'],
    ['de', 'Ups, diese Seite existiert nicht'],
]);

it('answers an unknown page with the 404 status and its title', function (): void {
    $this->get('/cette-page-n-existe-pas')
        ->assertNotFound()
        ->assertSee('<title>'.e(__('404.title')).'</title>', false);
});

it('sends the security headers', function (): void {
    $this->get('/')
        ->assertSuccessful()
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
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
