<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Models\Draw;
use App\Notifications\OrganizerEmailChanged;
use App\Notifications\OrganizerRecap;
use App\Notifications\TargetDrawn;
use App\Services\DrawFormHandler;
use App\Services\OrganizerEditor;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

// /fix from another browser than the one that made the draw (see FixFromSameBrowserTest): the link of any participant is
// enough, so a participant could take the panel over. Only until the current address is known to work then, and half an
// hour later, for whoever reads it to open the panel first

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

// What the scheduler does every minute, a while later
function workLater(int $seconds): void
{
    $secret = DrawCrypt::getSecret();
    test()->travel($seconds)->seconds();
    Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--memory' => 4096]);
    DrawCrypt::setSecret($secret); // the worker takes the one of each job
}

test('an address whose email came back is corrected at once', function (bool $takesPart, ?string $bounce): void {
    Notification::fake();
    $draw = $takesPart ? createServiceDraw(generateParticipants(3)) : createOrganizedDraw('orga@exampel.com');
    $organizer = $draw->organizer;
    ($organizer->mail ?? $draw->recapMail())->markAsError($bounce);
    $corrected = $draw->organizer_email.'x';
    $link = $draw->panelUrl();
    Notification::fake(); // only what the correction sends

    fixOrganizer($draw, $corrected)->assertSuccessful()->assertExactJson([
        'title' => trans('common.notify.fixed_organizer'),
        'message' => trans('message.fixedOrganizer', ['email' => $corrected]),
    ]);

    $draw = $draw->fresh();
    expect($draw->organizer_email)->toBe($corrected)
        ->and($draw->organizer?->email)->toBe($takesPart ? $corrected : null)
        ->and(($draw->organizer->mail ?? $draw->mail)->only(['delivery_status', 'error_code']))->toBe(['delivery_status' => DeliveryStatus::Created, 'error_code' => null])
        ->and($draw->panelUrl())->toBe($link);

    // Nobody to tell at the previous one
    Notification::assertCount(1);
    $takesPart ? Notification::assertSentTo($organizer, TargetDrawn::class) : Notification::assertSentTo($draw, OrganizerRecap::class);
})->with([
    'taking part' => [true, '5.1.1'],
    'not taking part' => [false, '5.1.2'],
    'without a word on why' => [false, null],
]);

test('any other address is corrected half an hour later, and told at once', function (?string $bounce): void {
    config(['queue.default' => 'database']);
    Notification::fake();
    $this->freezeSecond();
    $draw = createOrganizedDraw('orga@exampel.com');
    if ($bounce !== null) {
        $draw->recapMail()->markAsError($bounce);
    }

    $link = $draw->panelUrl();
    Notification::fake(); // only what the correction sends

    // Even right after the draw
    fixOrganizer($draw, 'orga@example.com')->assertSuccessful()->assertExactJson([
        'title' => trans('common.notify.fix_requested'),
        'message' => trans('message.fixOrganizerLater', ['email' => 'orga@example.com', 'minutes' => 30]),
    ]);

    workLater(1799);
    expect($draw->fresh()->organizer_email)->toBe('orga@exampel.com');
    Notification::assertCount(1);
    Notification::assertSentOnDemand(OrganizerEmailChanged::class, function (OrganizerEmailChanged $notification, array $channels, AnonymousNotifiable $notifiable): bool {
        foreach (mailParts($notification->toMail($notifiable)) as $part) {
            expect($part)->toContain(trans('emails.organizer_email_changed.body', ['email' => 'orga@example.com', 'minutes' => 30]))
                ->toContain(trans('emails.organizer_email_changed.otherwise'));
        }

        return $notifiable->routes['mail'] === ['orga@exampel.com' => 'Orga'];
    });

    workLater(1);
    expect($draw->fresh()->organizer_email)->toBe('orga@example.com');
    Notification::assertCount(2);
    Notification::assertSentTo($draw, OrganizerRecap::class, fn (OrganizerRecap $notification, array $channels, Draw $notifiable): bool => $notifiable->organizer_email === 'orga@example.com');

    // The one asking may be a participant: they can't cut the link of the organizer
    expect($draw->fresh()->panelUrl())->toBe($link);
})->with([
    'nothing known about its email' => [null],
    // It came back, but from an address that exists
    'its mailbox is full' => ['5.2.2'],
    'its server refused the email' => ['5.7.1'],
]);

test('an organizer taking part gets their target at the corrected address, with the recap and what their target wrote', function (): void {
    config(['queue.default' => 'database']);
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $organizer = $draw->organizer;
    writeToSanta($organizer->target, 'What size are you?');

    fixOrganizer($draw, $corrected = $organizer->email.'x')->assertSuccessful()->assertJsonPath('title', trans('common.notify.fix_requested'));
    Notification::fake(); // only what the change sends
    workLater(1800);

    expect($draw->fresh()->organizer_email)->toBe($corrected)
        ->and($organizer->fresh()->email)->toBe($corrected);
    // No recap of its own
    Notification::assertCount(1);
    $mail = Notification::sent($organizer, TargetDrawn::class)->sole()->toMail($organizer->fresh());
    expect(mailParts($mail)['text'])->toContain('What size are you?')
        ->and(array_column($mail->rawAttachments, 'name'))->toBe([$draw->initialCsvName()]);
});

test('meanwhile, neither the new address nor the secret of the draw can be read', function (): void {
    config(['queue.default' => 'database']);
    Notification::fake();
    $draw = createOrganizedDraw('orga@exampel.com');
    DB::table('jobs')->delete();

    fixOrganizer($draw, 'orga@example.com')->assertSuccessful();

    $kept = print_r([json_decode((string) DB::table('jobs')->sole()->payload, true), DB::table('draws')->sole()], true);
    expect($kept)->toContain('ChangeOrganizerEmail')->not->toContain('orga@example.com')->not->toContain(base64_encode(DrawCrypt::getSecret()));
});

test('an address that works can no longer be corrected', function (bool $takesPart, Closure $proof): void {
    Notification::fake();
    $draw = $takesPart ? createServiceDraw(generateParticipants(3)) : createOrganizedDraw('orga@example.com');
    $email = $draw->organizer_email;
    config(['queue.default' => 'database']);

    // Even once it was asked: this is what the delay is for
    fixOrganizer($draw, $email.'x')->assertSuccessful();
    $proof($draw);
    Notification::fake(); // only what comes next
    workLater(1800);

    fixOrganizer($draw, $email.'x')->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.alreadyReceived'));
    workLater(1800);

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
    fixOrganizer($draw, 'orga@example.org')->assertStatus($received ? 422 : 200);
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

test('only the latest request counts', function (): void {
    config(['queue.default' => 'database']);
    Notification::fake();
    $this->freezeSecond();
    $draw = createOrganizedDraw('orga@exampel.com');
    fixOrganizer($draw, 'orga@examplee.com')->assertSuccessful();

    // The address asked first was wrong too. Not every minute: each request sends an email
    $this->travel(300)->seconds();
    fixOrganizer($draw, 'orga@example.com')->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.resendDelayTooShort'));
    $this->travel(1)->seconds();
    fixOrganizer($draw, 'orga@example.com')->assertSuccessful();
    Notification::assertSentOnDemandTimes(OrganizerEmailChanged::class, 2);

    workLater(1799);
    expect($draw->fresh()->organizer_email)->toBe('orga@exampel.com');
    workLater(1);
    expect($draw->fresh()->organizer_email)->toBe('orga@example.com');
});

test('the same request made twice counts once', function (): void {
    config(['queue.default' => 'database']);
    Notification::fake();
    $this->freezeSecond();
    $draw = createOrganizedDraw('orga@exampel.com');
    $answer = fixOrganizer($draw, 'orga@example.com')->assertSuccessful()->json();

    $this->travel(1799)->seconds();
    fixOrganizer($draw, 'orga@example.com')->assertSuccessful()->assertExactJson($answer);

    Notification::assertSentOnDemandTimes(OrganizerEmailChanged::class, 1);
    workLater(1);
    expect($draw->fresh()->organizer_email)->toBe('orga@example.com');
});

test('a request whose job was lost can be made again', function (): void {
    config(['queue.default' => 'database']);
    Notification::fake();
    $draw = createOrganizedDraw('orga@exampel.com');
    fixOrganizer($draw, 'orga@example.com')->assertSuccessful();
    DB::table('jobs')->delete();
    $this->travel(30)->minutes();

    fixOrganizer($draw, 'orga@example.com')->assertSuccessful();
    workLater(1800);

    expect($draw->fresh()->organizer_email)->toBe('orga@example.com');
});

test('a request is given up', function (Closure $meanwhile): void {
    config(['queue.default' => 'database']);
    Notification::fake();
    $draw = createOrganizedDraw('orga@exampel.com');
    fixOrganizer($draw, 'orga@example.com')->assertSuccessful();
    $this->travel(10)->minutes();
    $expected = $meanwhile($draw);
    Notification::fake(); // only what comes next

    workLater(1800);

    expect($draw->fresh()?->organizer_email)->toBe($expected);
    Notification::assertNothingSent();
    expect(DB::table('jobs')->count())->toBe(0);
})->with([
    'when the current address turns out to be the right one' => [function (Draw $draw): string {
        fixOrganizer($draw, 'orga@exampel.com')->assertSuccessful()->assertJsonPath('title', trans('common.notify.resent_organizer'));

        return 'orga@exampel.com';
    }],
    'when the address was corrected another way' => [function (Draw $draw): string {
        new OrganizerEditor($draw->fresh())->correct('someone.else@example.net');

        return 'someone.else@example.net';
    }],
    'once the event is over' => [function (Draw $draw): string {
        $draw->update(['expires_at' => today()->subDay()]);

        return 'orga@exampel.com';
    }],
    'with its draw' => [function (Draw $draw): null {
        $draw->delete();

        return null;
    }],
]);

test('the organizer is not sent their email more than every five minutes', function (bool $takesPart): void {
    $this->freezeSecond();
    $draw = $takesPart ? createServiceDraw(generateParticipants(3)) : createOrganizedDraw('orga@example.com');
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
    Notification::fake(); // only what the correction sends

    $response = fixOrganizer($draw, $email);

    if ($typo) {
        $response->assertSuccessful();
        Notification::assertCount(1);
    } else {
        $response->assertStatus(422)->assertJsonPath('errors.email.0', trans('error.fixOrganizer.distanceEmailTooBig'));
        Notification::assertNothingSent();
    }
})->with([
    'three' => ['orgaxyz@example.com', true],
    'four' => ['orgawxyz@example.com', false],
]);

test('an address that asked not to take part is not used again', function (): void {
    Notification::fake();
    $draw = createOrganizedDraw('orga@example.com');
    $draw->refuseEmail('orga@example.org');
    Notification::fake(); // only what the correction sends

    fixOrganizer($draw, 'orga@example.org')->assertStatus(422)->assertJsonPath('errors.email.0', trans('organizer.report.refused_email'));

    Notification::assertNothingSent();
});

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
    $url = $link($draw);
    Notification::fake(); // only what the correction sends

    ajaxPost(URL::route('fixOrganizer.handle'), ['url' => $url, 'email' => $email.'x'])
        ->assertStatus(422)->assertJsonPath('errors.url.0', trans('error.fixOrganizer.drawNotFoundOrExpired'));

    Notification::assertNothingSent();
    expect($draw->fresh()->pending_organizer_email_at)->toBeNull();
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

    $fix = fn (string $url): TestResponse => ajaxPost(URL::route('fixOrganizer.handle'), ['url' => $url, 'email' => 'orga@example.com']);

    $fix($replaced)->assertStatus(422)->assertJsonPath('errors.url.0', trans('404.replaced.body'));
    expect($draw->fresh()->pending_organizer_email)->toBeNull();

    $fix($participant->pageUrl())->assertSuccessful();
    expect($draw->fresh()->pending_organizer_email)->toBe('orga@example.com');
});
