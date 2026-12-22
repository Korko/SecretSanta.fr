<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Draw;
use DrawCrypt;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\URL;

use function PHPUnit\Framework\assertNotEquals;

it('stores database crypted entries', function (): void {
    $draw = Draw::factory()
        ->hasParticipants(3)
        ->create();

    $decrypted = $draw->participants[0]->name;

    DrawCrypt::shouldReceive('decrypt')
        ->andReturnArg(0);

    assertNotEquals($draw->participants[0]->name, $decrypted);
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

it('says a draw is over in the language of the domain', function (): void {
    config(['app.domains' => ['fr' => 'example.fr', 'en' => 'example.com']]);
    URL::useOrigin('https://example.com');

    $this->get(URL::signedRoute('organizerPanel', ['draw' => 'zzzzz']))
        ->assertNotFound()
        ->assertSee('<html class="no-js" lang="en">', false);
});

it('only lets the site scripts run, the inline one through its nonce', function (): void {
    $response = $this->get('/')->assertSuccessful();

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("frame-ancestors 'none'", "object-src 'none'", "base-uri 'self'")
        ->and($csp)->toMatch("/script-src 'self' 'nonce-[^']+'(;|$)/")
        ->and($csp)->not->toContain('https:', '*');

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
