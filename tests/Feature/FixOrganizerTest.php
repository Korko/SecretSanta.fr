<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Models\Draw;
use App\Notifications\OrganizerEmailChanged;
use App\Notifications\OrganizerRecap;
use App\Notifications\TargetDrawn;
use App\Services\DrawFormHandler;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

// /fix: an organizer who mistyped their address got nothing. They correct it from the link of any participant, as long
// as nothing proves that the address works: a participant could take the panel over

// The organizer doesn't take part: the recap is their only email
function createOrganizedDraw(string $organizerEmail): Draw
{
    return (new DrawFormHandler)
        ->withOrganizer(['name' => 'Orga', 'email' => $organizerEmail])
        ->withParticipants(generateParticipants(3))
        ->withExpiration(date('Y-m-d', strtotime('+2 days')))
        ->withTitle('test mail {SANTA} => {TARGET} title')
        ->withBody('test mail {SANTA} => {TARGET} body')
        ->save();
}

function fixOrganizer(Draw $draw, string $email): TestResponse
{
    return ajaxPost(URL::route('fixOrganizer.handle'), ['url' => participantLink($draw), 'email' => $email]);
}

test('the organizer corrects an address their recap could not reach', function (): void {
    Notification::fake();
    $draw = createOrganizedDraw('orga@exampel.com');
    $draw->recapMail()->markAsError('5.1.2');
    $this->travel(10)->minutes();
    Notification::fake(); // only what the correction sends

    fixOrganizer($draw, 'orga@example.com')->assertSuccessful()->assertExactJson([
        'title' => trans('common.notify.fixed_organizer'),
        'message' => trans('message.fixedOrganizer', ['email' => 'orga@example.com']),
    ]);

    expect($draw->fresh()->organizer_email)->toBe('orga@example.com')
        ->and($draw->fresh()->mail->only(['delivery_status', 'error_code']))->toBe(['delivery_status' => DeliveryStatus::Created, 'error_code' => null]);
    Notification::assertCount(2);
    Notification::assertSentTo($draw, OrganizerRecap::class, fn (OrganizerRecap $notification, array $channels, Draw $notifiable): bool => $notifiable->organizer_email === 'orga@example.com');
    // The previous address is told, in case it wasn't them
    Notification::assertSentOnDemand(OrganizerEmailChanged::class, fn (OrganizerEmailChanged $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === ['orga@exampel.com' => 'Orga']
        && str_contains(mailParts($notification->toMail($notifiable))['text'], 'orga@example.com'));
});

test('an organizer taking part gets their target at the corrected address, with the recap and what their target wrote', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $organizer = $draw->organizer;
    writeToSanta($organizer->target, 'What size are you?');
    $organizer->mail->markAsError('5.1.2');
    $this->travel(10)->minutes();
    Notification::fake(); // only what the correction sends

    fixOrganizer($draw, $corrected = $organizer->email.'x')->assertSuccessful()->assertJsonPath('message', trans('message.fixedOrganizer', ['email' => $corrected]));

    expect($draw->fresh()->organizer_email)->toBe($corrected)
        ->and($organizer->fresh()->email)->toBe($corrected)
        ->and($organizer->fresh()->mail->only(['delivery_status', 'error_code']))->toBe(['delivery_status' => DeliveryStatus::Created, 'error_code' => null]);
    // No recap of its own: only the warning goes with it
    Notification::assertCount(2);
    Notification::assertSentOnDemand(OrganizerEmailChanged::class);
    $mail = Notification::sent($organizer, TargetDrawn::class)->sole()->toMail($organizer->fresh());
    expect(mailParts($mail)['text'])->toContain('What size are you?')
        ->and(array_column($mail->rawAttachments, 'name'))->toBe([$draw->initialCsvName()]);
});

test('an address that works can no longer be corrected', function (bool $takesPart, Closure $proof): void {
    Notification::fake();
    $draw = $takesPart ? createServiceDraw(generateParticipants(3)) : createOrganizedDraw('orga@example.com');
    $proof($draw);
    $this->travel(10)->minutes();
    $email = $draw->organizer_email;
    Notification::fake(); // only what the correction sends

    fixOrganizer($draw, $email.'x')->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.alreadyReceived'));

    expect($draw->fresh()->organizer_email)->toBe($email);
    Notification::assertNothingSent();
})->with([
    'the panel was opened' => [false, fn (Draw $draw): TestResponse => ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertSuccessful()],
    // A read receipt, or an auto-reply
    'the recap was confirmed received' => [false, fn (Draw $draw) => $draw->recapMail()->markAsRead()],
    'taking part, their target email was' => [true, fn (Draw $draw) => $draw->organizer->mail->markAsRead()],
    // The delivery starts over, not what the panel proved
    'the panel was opened, then their email sent again from there' => [true, function (Draw $draw): void {
        ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertSuccessful();
        test()->travel(10)->minutes();
        ajaxPost(URL::signedRoute('organizerPanel.changeEmail', ['draw' => $draw, 'participant' => $draw->organizer]), ['email' => $draw->organizer_email])->assertSuccessful();
        expect($draw->organizer->mail->fresh()->delivery_status)->toBe(DeliveryStatus::Created);
    }],
]);

test('the organizer has their email sent again to the same address', function (bool $received): void {
    Notification::fake();
    $draw = createOrganizedDraw('orga@example.com');
    if ($received) {
        $draw->recapMail()->markAsRead();
    }

    $this->travel(10)->minutes();
    Notification::fake(); // only what the request sends

    fixOrganizer($draw, 'orga@example.com')->assertSuccessful()->assertExactJson([
        'title' => trans('common.notify.resent_organizer'),
        'message' => trans('message.fixedOrganizer', ['email' => 'orga@example.com']),
    ]);

    // Nothing changed: no warning to the address
    Notification::assertCount(1);
    Notification::assertSentTo($draw, OrganizerRecap::class);
    expect($draw->fresh()->mail->delivery_status)->toBe(DeliveryStatus::Created);

    // The delivery starts over, which neither proves that the address works nor forgets that it does
    $this->travel(10)->minutes();
    fixOrganizer($draw, 'orga@example.org');
    expect($draw->fresh()->organizer_email)->toBe($received ? 'orga@example.com' : 'orga@example.org');
})->with(['known to work' => true, 'not known to work' => false]);

test('an organizer taking part has their target sent again to the same address, without a recap of its own', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $this->travel(10)->minutes();
    Notification::fake(); // only what the request sends

    fixOrganizer($draw, $draw->organizer_email)->assertSuccessful()->assertJsonPath('message', trans('message.fixedOrganizer', ['email' => $draw->organizer_email]));

    Notification::assertCount(1);
    Notification::assertSentTo($draw->organizer, TargetDrawn::class);
});

test('nothing can be corrected in the first ten minutes after the draw, without telling when it opens', function (): void {
    Notification::fake();
    $this->freezeSecond();
    $draw = createOrganizedDraw('orga@exampel.com');
    Notification::fake(); // only what the correction sends

    $this->travel(599)->seconds();
    fixOrganizer($draw, 'orga@example.com')->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.tooEarly', ['minutes' => 10]));
    expect($draw->fresh()->organizer_email)->toBe('orga@exampel.com');
    Notification::assertNothingSent();

    $this->travel(1)->seconds();
    fixOrganizer($draw, 'orga@example.com')->assertSuccessful();
});

test('the organizer is not sent their email more than every five minutes', function (bool $takesPart): void {
    $this->freezeSecond();
    $draw = $takesPart ? createServiceDraw(generateParticipants(3)) : createOrganizedDraw('orga@example.com');
    $this->travel(10)->minutes();
    fixOrganizer($draw, $draw->organizer_email)->assertSuccessful();
    Notification::fake(); // only what comes next

    $this->travel(300)->seconds();
    fixOrganizer($draw, $draw->organizer_email)->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.resendDelayTooShort'));
    Notification::assertNothingSent();

    $this->travel(1)->seconds();
    fixOrganizer($draw, $draw->organizer_email)->assertSuccessful();
    Notification::assertCount(1);
})->with(['who takes part' => true, 'who does not' => false]);

test('only a typo is corrected: up to three characters', function (string $email, bool $typo): void {
    Notification::fake();
    $draw = createOrganizedDraw('orga@example.com');
    $this->travel(10)->minutes();
    Notification::fake(); // only what the correction sends

    $response = fixOrganizer($draw, $email);

    if ($typo) {
        $response->assertSuccessful();
        expect($draw->fresh()->organizer_email)->toBe($email);
    } else {
        $response->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.distanceEmailTooBig'));
        expect($draw->fresh()->organizer_email)->toBe('orga@example.com');
        Notification::assertNothingSent();
    }
})->with([
    'three' => ['orgaxyz@example.com', true],
    'four' => ['orgawxyz@example.com', false],
]);

test('the form says what is missing or malformed', function (array $fields, string $field, string $error): void {
    ajaxPost(URL::route('fixOrganizer.handle'), $fields + ['url' => 'https://example.com', 'email' => 'orga@example.com'])
        ->assertStatus(422)->assertJsonPath('errors', [$field => [trans($error)]]);
})->with([
    'no link' => [['url' => ''], 'url', 'validation.custom.fixOrganizer.url.required'],
    'no address' => [['email' => ''], 'email', 'validation.custom.fixOrganizer.email.required'],
    'not an address' => [['email' => 'orga@gmail,com'], 'email', 'validation.custom.organizer.email.format'],
]);

test('a link is refused like an unknown one', function (Closure $link): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(4));
    $email = $draw->organizer_email;
    $secret = DrawCrypt::getSecret();
    $this->travel(10)->minutes();
    $url = $link($draw);
    Notification::fake(); // only what the correction sends

    ajaxPost(URL::route('fixOrganizer.handle'), ['url' => $url, 'email' => $email.'x'])
        ->assertStatus(422)->assertJsonPath('errors.url.0', trans('error.fixOrganizer.drawNotFoundOrExpired'));

    DrawCrypt::setSecret($secret); // not the one of the link
    expect($draw->fresh()->organizer_email)->toBe($email);
    Notification::assertNothingSent();
})->with([
    // The part after # is the draw secret
    'without its secret' => fn (Draw $draw): string => explode('#', participantLink($draw))[0],
    'with another secret' => fn (Draw $draw): string => explode('#', participantLink($draw))[0].'#'.base64_encode(random_bytes(16)),
    // Everyone's page holds the hashes of the others (gift ideas), and the secret is the same for the whole draw
    'without its signature' => fn (Draw $draw): string => URL::route('dearSanta', ['participant' => $draw->participants->last()->hash]).'#'.base64_encode(DrawCrypt::getSecret()),
    'with the hash of someone else' => fn (Draw $draw): string => str_replace($draw->participants->last()->hash, $draw->participants[1]->hash, participantLink($draw)),
    'of a participant who left' => function (Draw $draw): string {
        $link = participantLink($draw);
        $draw->participants->last()->delete();

        return $link;
    },
    'of a draw that ended' => function (Draw $draw): string {
        $draw->update(['expires_at' => today()->subDay()]);

        return participantLink($draw);
    },
    'to something else' => fn (Draw $draw): string => 'https://example.com/#'.base64_encode(DrawCrypt::getSecret()),
]);

// Behind a proxy, the app may sign in http what the address bar shows in https
test('a link is taken in http or in https', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $this->travel(10)->minutes();

    $link = str_replace('http://', 'https://', participantLink($draw), $count);
    expect($count)->toBe(1);
    ajaxPost(URL::route('fixOrganizer.handle'), ['url' => $link, 'email' => $draw->organizer_email.'x'])->assertSuccessful();
});

test('a link replaced since tells to use the latest one, which works', function (): void {
    Notification::fake();
    $draw = createOrganizedDraw('orga@exampel.com');
    $participant = $draw->participants->last();
    $replaced = $participant->pageUrl();
    $participant->replaceLink();
    $participant->save();

    $this->travel(10)->minutes();
    $fix = fn (string $url): TestResponse => ajaxPost(URL::route('fixOrganizer.handle'), ['url' => $url, 'email' => 'orga@example.com']);

    $fix($replaced)->assertStatus(422)->assertJsonPath('errors.url.0', trans('404.replaced.body'));
    expect($draw->fresh()->organizer_email)->toBe('orga@exampel.com');

    $fix($participant->pageUrl())->assertSuccessful();
    expect($draw->fresh()->organizer_email)->toBe('orga@example.com');
});
