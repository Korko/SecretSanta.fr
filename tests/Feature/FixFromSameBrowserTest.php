<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Jobs\SolveDraw;
use App\Models\Draw;
use App\Models\DrawTracking;
use App\Notifications\OrganizerLinkReplaced;
use App\Notifications\OrganizerRecap;
use App\Notifications\TargetDrawn;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

// /fix from the browser that made the draw: it was given the token of its tracking and the secret of the draw, which
// nobody else has. It corrects the address of the organizer without the link of a participant, at once and whatever the
// address, and the panel sent to the previous one stops opening

beforeEach(fn () => Notification::fake());

// What the browser keeps of a draw it made
function drawFromBrowser(string $email, bool $takesPart = false): array
{
    $organizer = ['name' => 'Orga', 'email' => $email];
    $form = $takesPart ? drawForm(['participants' => [$organizer, ...generateParticipants(3, false)]]) : outsiderForm(['organizer' => $organizer]);

    return ajaxPost('/', $form)->assertStatus(202)->json('tracking');
}

function fixFromBrowser(array $tracking, string $email, array $headers = []): TestResponse
{
    DrawCrypt::setSecret(random_bytes(16)); // the server has none but the one it is sent

    return ajaxPost(URL::route('fixOrganizer.fromSameBrowser', ['tracking' => $tracking['id']]), ['email' => $email], [
        'X-TRACKING-TOKEN' => $tracking['token'],
        'X-DRAW-SECRET' => $tracking['secret'],
        ...$headers,
    ]);
}

function drawOf(array $tracking): Draw
{
    DrawCrypt::setSecret(base64_decode((string) $tracking['secret']));

    return DrawTracking::query()->where('uuid', $tracking['id'])->sole()->draw;
}

test('the address of the organizer is corrected at once, whatever it was, and only the new panel opens', function (bool $takesPart): void {
    $tracking = drawFromBrowser('someone.else@example.net', $takesPart);
    $wrong = drawOf($tracking)->panelUrl();
    Notification::fake(); // only what the correction sends

    fixFromBrowser($tracking, 'orga@example.com')->assertSuccessful()->assertExactJson([
        'title' => trans('common.notify.fixed_organizer'),
        'message' => trans('message.fixedOrganizer', ['email' => 'orga@example.com']),
    ]);

    $draw = drawOf($tracking);
    expect($draw->organizer_email)->toBe('orga@example.com')
        ->and($draw->organizer?->email)->toBe($takesPart ? 'orga@example.com' : null)
        ->and(($draw->organizer->mail ?? $draw->mail)->delivery_status)->toBe(DeliveryStatus::Created);

    // Their email, taking part or not, and a word to the previous address
    Notification::assertCount(2);
    $takesPart ? Notification::assertSentTo($draw->organizer, TargetDrawn::class) : Notification::assertSentTo($draw, OrganizerRecap::class);
    Notification::assertSentOnDemand(OrganizerLinkReplaced::class);

    $this->flushHeaders()->get($wrong)->assertGone();
    openLink($draw->panelUrl())->assertSuccessful()->assertJsonPath('organizerName', 'Orga');
})->with(['taking part' => true, 'not taking part' => false]);

test('the previous address is told that its link stopped working, not the new address', function (): void {
    config(['app.email' => 'contact@example.com']);
    fixFromBrowser(drawFromBrowser('someone.else@example.net'), 'orga@example.com')->assertSuccessful();

    Notification::assertSentOnDemand(OrganizerLinkReplaced::class, function (OrganizerLinkReplaced $notification, array $channels, AnonymousNotifiable $notifiable): bool {
        foreach (mailParts($notification->toMail($notifiable)) as $part) {
            expect($part)->toContain(trans('emails.organizer_link_replaced.body'))->toContain('contact@example.com')->not->toContain('orga@example.com');
        }

        return $notifiable->routes['mail'] === ['someone.else@example.net' => 'Orga'];
    });
});

test('the address is corrected as many times as needed, without waiting', function (): void {
    $tracking = drawFromBrowser('orga@exampel.com');

    fixFromBrowser($tracking, 'someone.else@example.net')->assertSuccessful();
    $wrong = drawOf($tracking)->panelUrl();
    fixFromBrowser($tracking, 'orga@example.com')->assertSuccessful();

    expect(drawOf($tracking)->organizer_email)->toBe('orga@example.com');
    $this->flushHeaders()->get($wrong)->assertGone();
});

// Whoever got the email may open the panel before the organizer notices. Later on it is more likely to be the organizer
test('a panel already opened only prevents it after the first hour', function (bool $takesPart, int $seconds, bool $corrected): void {
    $this->freezeSecond();
    $tracking = drawFromBrowser('someone.else@example.net', $takesPart);
    openLink(drawOf($tracking)->panelUrl())->assertSuccessful();
    $this->travel($seconds)->seconds();
    Notification::fake(); // only what the correction sends

    $response = fixFromBrowser($tracking, 'orga@example.com');

    if ($corrected) {
        $response->assertSuccessful();
        expect(drawOf($tracking)->organizer_email)->toBe('orga@example.com')
            ->and(drawOf($tracking)->organizerReceived())->toBeFalse();
    } else {
        $response->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.alreadyReceived'));
        expect(drawOf($tracking)->organizer_email)->toBe('someone.else@example.net');
        Notification::assertNothingSent();
    }
})->with(['taking part' => true, 'not taking part' => false])->with([
    'within the hour' => [3599, true],
    'an hour later' => [3600, false],
]);

test('a panel nobody opened is corrected until the event', function (): void {
    $tracking = drawFromBrowser('someone.else@example.net');
    $this->travel(1)->day();

    fixFromBrowser($tracking, 'orga@example.com')->assertSuccessful();

    expect(drawOf($tracking)->organizer_email)->toBe('orga@example.com');
});

test('nobody else can', function (Closure $headers): void {
    $tracking = drawFromBrowser('someone.else@example.net');
    $headers = $headers();
    Notification::fake(); // only what the correction sends

    fixFromBrowser($tracking, 'orga@example.com', $headers)->assertForbidden();

    expect(drawOf($tracking)->organizer_email)->toBe('someone.else@example.net');
    Notification::assertNothingSent();
})->with([
    // The secret is in the link of every participant, and the id of the tracking may be shared
    'without the token' => fn (): array => ['X-TRACKING-TOKEN' => ''],
    'with another token' => fn (): array => ['X-TRACKING-TOKEN' => ajaxPost('/', outsiderForm())->json('tracking.token')],
    'without the secret' => fn (): array => ['X-DRAW-SECRET' => ''],
    'with another secret' => fn (): array => ['X-DRAW-SECRET' => base64_encode(random_bytes(16))],
]);

test('their email is sent again to the same address, every five minutes at most', function (): void {
    $this->freezeSecond();
    $tracking = drawFromBrowser('orga@example.com');
    $link = drawOf($tracking)->panelUrl();

    $this->travel(300)->seconds();
    fixFromBrowser($tracking, 'orga@example.com')->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.resendDelayTooShort'));

    $this->travel(1)->seconds();
    Notification::fake(); // only what comes next
    fixFromBrowser($tracking, 'orga@example.com')->assertSuccessful()->assertJsonPath('title', trans('common.notify.resent_organizer'));

    // Nothing was corrected: the same link
    Notification::assertCount(1);
    expect(drawOf($tracking)->panelUrl())->toBe($link);
});

test('an address that asked not to take part is not used again', function (): void {
    $tracking = drawFromBrowser('orga@exampel.com');
    drawOf($tracking)->refuseEmail('someone.else@example.net');

    fixFromBrowser($tracking, 'someone.else@example.net')->assertStatus(422)->assertJsonPath('errors.email.0', trans('organizer.report.refused_email'));

    expect(drawOf($tracking)->organizer_email)->toBe('orga@exampel.com');
});

test('the form says what is missing or malformed', function (string $email, string $error): void {
    fixFromBrowser(drawFromBrowser('orga@exampel.com'), $email)->assertStatus(422)->assertJsonPath('errors', ['email' => [trans($error)]]);
})->with([
    'no address' => ['', 'validation.custom.fixOrganizer.email.required'],
    'not an address' => ['orga@gmail,com', 'validation.custom.organizer.email.format'],
]);

test('there is nothing to correct in a draw that is gone', function (Closure $meanwhile): void {
    $tracking = drawFromBrowser('orga@exampel.com');
    $meanwhile(drawOf($tracking));
    Notification::fake(); // only what the correction sends

    fixFromBrowser($tracking, 'orga@example.com')->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.drawNotFoundOrExpired'));

    Notification::assertNothingSent();
})->with([
    'its event being over' => fn (Draw $draw): bool => $draw->update(['expires_at' => today()->subDay()]),
    'deleted by whoever opened the panel' => fn (Draw $draw): ?bool => $draw->delete(),
]);

test('there is nothing to correct until the draw is made, nor when it fails', function (): void {
    Bus::fake();
    $tracking = drawFromBrowser('orga@exampel.com');

    fixFromBrowser($tracking, 'orga@example.com')->assertStatus(422)->assertJsonPath('errors.email.0', trans('form.k.solving'));

    Bus::dispatched(SolveDraw::class)->sole()->failed();
    fixFromBrowser($tracking, 'orga@example.com')->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.drawNotFoundOrExpired'));
});
