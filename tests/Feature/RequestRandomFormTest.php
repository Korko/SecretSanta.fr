<?php

declare(strict_types=1);

use App\Jobs\SolveDraw;
use App\Models\Draw;
use App\Models\Participant;
use App\Models\ParticipantLimit;
use App\Notifications\OrganizerRecap as OrganizerRecapNotif;
use App\Notifications\TargetDrawn;
use App\Services\URLParser;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;

it('saves the draw as filled in the form', function (): void {
    Notification::fake();

    ajaxPost('/', drawForm([
        'participants' => [
            ['name' => 'Alice', 'email' => 'alice@example.com', 'exclusions' => ['1']],
            ['name' => 'Bob', 'email' => 'bob@example.com', 'exclusions' => ['0', '2']],
            ['name' => 'Carol', 'email' => 'carol@example.com'],
            ['name' => 'Dave', 'email' => 'dave@example.com'],
        ],
        'title' => 'Christmas with {TARGET}',
        'content-email' => 'Hello {SANTA}, find something for {TARGET}',
        'data-expiration' => now()->addDays(2)->toDateString(),
    ]))->assertStatus(202)->assertJsonPath('message', trans('message.sent'));

    $draw = Draw::query()->sole();
    expect($draw)
        ->mail_title->toBe('Christmas with {TARGET}')
        ->mail_body->toBe('Hello {SANTA}, find something for {TARGET}')
        ->organizer_name->toBe('Alice')
        ->organizer_email->toBe('alice@example.com')
        ->and($draw->expires_at->toDateString())->toBe(now()->addDays(2)->toDateString())
        ->and($draw->participants->map(fn (Participant $participant): array => [$participant->name, $participant->email, $participant->exclusions->pluck('name')->all()])->all())->toBe([
            ['Alice', 'alice@example.com', ['Bob']],
            ['Bob', 'bob@example.com', ['Alice', 'Carol']],
            ['Carol', 'carol@example.com', []],
            ['Dave', 'dave@example.com', []],
        ]);
});

// What the whole site is for
it('tells everyone who to give to, where the organizer asked for it', function (): void {
    Notification::fake();

    // Their exclusions leave Alice only Bob, Bob only Carol and Carol only Alice
    ajaxPost('/', drawForm([
        'participants' => [
            ['name' => 'Alice', 'email' => 'alice@example.com', 'exclusions' => ['2']],
            ['name' => 'Bob', 'email' => 'bob@example.com', 'exclusions' => ['0']],
            ['name' => 'Carol', 'email' => 'carol@example.com', 'exclusions' => ['1']],
        ],
        'title' => 'Christmas of {SANTA} and {TARGET}',
        // Typed by hand, not with the buttons of the form
        'content-email' => 'Hello {santa}, find something for {TARGET}',
    ]))->assertSuccessful();

    foreach (['Alice' => 'Bob', 'Bob' => 'Carol', 'Carol' => 'Alice'] as $santa => $target) {
        $participant = Draw::query()->sole()->participants->firstWhere('name', $santa);
        $mail = Notification::sent($participant, TargetDrawn::class)->sole()->toMail($participant);

        expect($mail->subject)->toEndWith("Christmas of {$santa} and {$target}");
        foreach (mailParts($mail) as $part) {
            expect($part)->toContain("Hello {$santa}, find something for {$target}");
        }
    }
});

it('sends everyone a single email, with the recap in the one of the organizer taking part', function (): void {
    Notification::fake();

    ajaxPost('/', drawForm())->assertSuccessful();

    $draw = Draw::query()->sole();
    $recaps = $draw->participants->map(function (Participant $participant): array {
        $mail = Notification::sent($participant, TargetDrawn::class)->sole()->toMail($participant);

        return ['recap' => $mail->data()['organizer'] !== null, 'attachments' => count($mail->rawAttachments)];
    });

    expect($recaps->all())->toBe([
        ['recap' => true, 'attachments' => 1],
        ['recap' => false, 'attachments' => 0],
        ['recap' => false, 'attachments' => 0],
    ]);
    Notification::assertCount(3);
});

it('sends a recap of their own to an organizer who does not take part', function (): void {
    Notification::fake();

    ajaxPost('/', outsiderForm())->assertSuccessful();

    $draw = Draw::query()->sole();
    expect($draw)
        ->organizer_name->toBe('foo')
        ->organizer_email->toBe('foo@foobar.com')
        ->organizer_participant_id->toBeNull()
        ->organizer->toBeNull()
        ->and($draw->routeNotificationForMail())->toBe(['foo@foobar.com' => 'foo'])
        ->and($draw->participants)->toHaveCount(3);

    Notification::assertSentToOnce($draw, OrganizerRecapNotif::class);
    $draw->participants->each(fn (Participant $participant) => Notification::assertSentToOnce($participant, TargetDrawn::class));
    Notification::assertCount(4);
});

it('sends to the organizer the link to their panel', function (): void {
    Notification::fake();

    ajaxPost('/', outsiderForm())->assertSuccessful();

    $draw = Draw::query()->sole();
    $link = Notification::sent($draw, OrganizerRecapNotif::class)->sole()->toMail($draw)->data()['panelLink'];

    $this->get($link)->assertSuccessful();

    // The support commands find the draw from it
    expect(resolve(URLParser::class)->draw($link)?->is($draw))->toBeTrue();
});

it('attaches to the recap the participants and their exclusions, to fill in the form again next year', function (bool $takingPart): void {
    Notification::fake();
    $participants = [
        ['name' => 'Alice', 'email' => 'alice@example.com', 'exclusions' => ['1']],
        ['name' => 'Bob', 'email' => 'bob@example.com', 'exclusions' => ['0', '2']],
        ['name' => 'Carol', 'email' => 'carol@example.com'],
        ['name' => 'Dave', 'email' => 'dave@example.com'],
    ];

    ajaxPost('/', $takingPart ? drawForm(['participants' => $participants]) : outsiderForm(['participants' => $participants]))->assertSuccessful();

    $draw = Draw::query()->sole();
    $attachments = $takingPart
        ? Notification::sent($draw->organizer, TargetDrawn::class)->sole()->toMail($draw->organizer)->rawAttachments
        : Notification::sent($draw, OrganizerRecapNotif::class)->sole()->toMail($draw)->rawAttachments;

    expect($attachments)->toHaveCount(1)
        ->and($attachments[0]['options']['mime'])->toBe('text/csv')
        ->and($attachments[0]['name'])->toBe('secretsanta_'.now()->addDays(2)->toDateString().'_init.csv')
        ->and(csvRows($attachments[0]['data']))->toBe([
            ['Alice', 'alice@example.com', 'Bob'],
            ['Bob', 'bob@example.com', 'Alice,Carol'],
            ['Carol', 'carol@example.com', ''],
            ['Dave', 'dave@example.com', ''],
        ]);
})->with(['an organizer who does not take part' => false, 'an organizer taking part' => true]);

it('can deal with hundreds of participants', function (): void {
    // The emails are jobs of their own: only the draw is about the number of participants
    Notification::fake();
    // Above the default limit: an administrator can raise it (MAX_PARTICIPANTS)
    config(['app.max_participants' => 400]);

    ajaxPost('/', drawForm(['participants' => generateParticipants(400, false)]))->assertJsonPath('tracking.state', 'drawn');

    expectValidPairs(Draw::query()->sole(), 400);
    Notification::assertSentTimes(TargetDrawn::class, 400);
})->group('massive');

it('records the participating organizer explicitly', function (): void {
    Notification::fake();

    // Typed before they chose to take part: ignored
    ajaxPost('/', drawForm(['organizer' => ['name' => 'foo', 'email' => 'foo@foobar.com']]))->assertSuccessful();

    $draw = Draw::query()->sole();
    $first = $draw->participants->first();
    expect($draw->organizer_participant_id)->toBe($first->id)
        ->and($draw->organizer_email)->toBe($first->email)
        ->and($first->isOrganizer())->toBeTrue()
        ->and($draw->participants->get(1)->isOrganizer())->toBeFalse();

    // Still the organizer after changing their email
    $first->email = 'other@example.com';
    $first->save();

    expect($first->fresh()->isOrganizer())->toBeTrue();
});

it('keeps apart a parent organizing for children sharing their email', function (): void {
    Notification::fake();

    $participants = generateParticipants(3);
    $participants[0]['email'] = 'parent@example.com';
    $participants[1]['email'] = 'parent@example.com';

    ajaxPost('/', outsiderForm([
        'organizer' => ['name' => 'Parent', 'email' => 'parent@example.com'],
        'participants' => $participants,
    ]))->assertSuccessful();

    $draw = Draw::query()->sole();
    expect($draw->organizer_participates)->toBeFalse()
        ->and($draw->organizer)->toBeNull()
        ->and($draw->participants->first()->isOrganizer())->toBeFalse();
});

it('finds the organizer of a draw made before they were recorded by their email', function (string $email, bool $organizer): void {
    $draw = createServiceDraw(generateParticipants(3));
    $draw->organizer_participant_id = null;
    $draw->organizer_participates = null;
    $draw->organizer_email = $email;
    $draw->save();

    $first = $draw->participants->first();
    $first->email = 'first@example.com';
    $first->save();

    expect($draw->fresh()->organizer?->id)->toBe($organizer ? $first->id : null);
})->with([
    'the first participant' => ['first@example.com', true],
    'someone who does not take part' => ['other@example.com', false],
]);

it('limits the number of draws per hour from the same address, refused forms aside', function (): void {
    Bus::fake();

    for ($i = 0; $i < 25; $i++) {
        ajaxPost('/', [])->assertStatus(422);
    }

    for ($i = 0; $i < 20; $i++) {
        ajaxPost('/', drawForm())->assertSuccessful();
    }

    ajaxPost('/', drawForm())->assertStatus(429)->assertJson(['message' => trans('error.throttle')]);
    Bus::assertDispatchedTimes(SolveDraw::class, 20);

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
    ajaxPost('/', drawForm())->assertSuccessful();

    $this->withServerVariables([]);
    $this->travel(61)->minutes();
    ajaxPost('/', drawForm())->assertSuccessful();
});

it('limits the number of participants and says who to contact', function (): void {
    Notification::fake();
    config(['app.max_participants' => 4, 'app.email' => 'admin@example.com']);

    ajaxPost('/', drawForm(['participants' => generateParticipants(5, false)]))
        ->assertStatus(422)
        ->assertJsonPath('errors.participants', [trans('validation.custom.randomform.participants.max', ['max' => 4, 'email' => 'admin@example.com'])]);

    expect(Draw::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('refuses a form over the limit without checking each of its participants', function (): void {
    Notification::fake();
    config(['app.max_participants' => 4]);

    // A small form can hold thousands of them: checking each one takes a second or more
    ajaxPost('/', ['participants' => array_fill(0, 5, ['name' => '', 'email' => 'not an email'])])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['participants', 'title'])
        ->assertJsonMissingValidationErrors(['participants.0.name', 'participants.0.email']);
});

it('refuses more exclusions than there can be participants, without checking each one', function (): void {
    Notification::fake();
    config(['app.max_participants' => 4]);

    $participants = generateParticipants(3, false);
    $participants[1]['exclusions'] = array_fill(0, 5, 'x');

    ajaxPost('/', drawForm(['participants' => $participants]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('participants.1.exclusions')
        ->assertJsonMissingValidationErrors('participants.1.exclusions.0');
});

it('refuses a form another site makes its visitors send', function (): void {
    Notification::fake();

    ajaxPost('/', drawForm(), ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();
    expect(Draw::query()->count())->toBe(0);

    ajaxPost('/', drawForm(), ['Sec-Fetch-Site' => 'same-origin'])->assertSuccessful();
    // Following a link from another site is fine
    $this->get('/', ['Sec-Fetch-Site' => 'cross-site'])->assertSuccessful();
});

// What the page tells its form: how many participants, the code to send with them, and whether the link is no good
function formLimit(?string $code): array
{
    return Arr::only(test()->get('/'.($code === null ? '' : '?limit='.$code))->assertSuccessful()->original->getData(), ['maxParticipants', 'limitCode', 'limitInvalid']);
}

it('lets an administrator link raise the limit for a single draw', function (): void {
    Notification::fake();
    config(['app.max_participants' => 4]);

    [, $code] = ParticipantLimit::generate(6);
    $form = drawForm(['limit' => $code, 'participants' => generateParticipants(6, false)]);

    expect(formLimit($code))->toBe(['maxParticipants' => 6, 'limitCode' => $code, 'limitInvalid' => false]);

    ajaxPost('/', $form)->assertSuccessful();
    expect(Draw::query()->sole()->max_participants)->toBe(6);

    // Used: back to the usual limit, and the page says so
    ajaxPost('/', $form)->assertStatus(422)->assertJsonValidationErrors('participants');
    expect(formLimit($code))->toBe(['maxParticipants' => 4, 'limitCode' => null, 'limitInvalid' => true]);
    expect(Draw::query()->count())->toBe(1);
});

it('only warns of an invalid administrator link when there is one', function (): void {
    config(['app.max_participants' => 50]);
    // The same words as when another draw uses the link while this one is being filled in. In a script: quotes are escaped
    $warning = addcslashes(trans('form.k.failed.limit'), "'\\");

    expect(formLimit(null))->toBe(['maxParticipants' => 50, 'limitCode' => null, 'limitInvalid' => false])
        ->and(formLimit('unknown'))->toBe(['maxParticipants' => 50, 'limitCode' => null, 'limitInvalid' => true]);
    $this->get('/')->assertDontSee($warning, false);
    $this->get('/?limit=unknown')->assertSee($warning, false);
});

it('creates the administrator links from the command line', function (): void {
    config(['app.max_participants' => 50]);

    expect(Artisan::call('secretsanta:allow-participants', ['max' => '120']))->toBe(0)
        ->and(preg_match('#http\S+#', Artisan::output(), $link))->toBe(1);

    // Its code is only shown there: the link itself has to work
    $this->get($link[0])->assertViewHas('maxParticipants', 120)->assertViewHas('limitInvalid', false);
});

it('refuses an administrator link that would not raise the limit', function (string $max): void {
    config(['app.max_participants' => 50]);

    $this->artisan('secretsanta:allow-participants', ['max' => $max])->expectsOutputToContain('above the default one (50)')->assertFailed();

    expect(ParticipantLimit::query()->count())->toBe(0);
})->with(['the usual limit' => '50', 'less' => '10', 'not a number' => 'many']);

it('lists the administrator links, the last one first', function (): void {
    $this->freezeSecond();
    [$active] = ParticipantLimit::generate(80);
    [$used] = ParticipantLimit::generate(100);
    $draw = createServiceDraw(generateParticipants(3));
    ParticipantLimit::query()->findOrFail($used)->consume($draw);

    $now = now()->toDateTimeString();
    expect(commandTables('secretsanta:participant-limits'))->toBe([
        ['ID', 'Max', 'Created', 'Status', 'Used', 'Draw'],
        [(string) $used, '100', $now, 'used', $now, (string) $draw->id],
        [(string) $active, '80', $now, 'active', '', ''],
    ]);
});

it('revokes the administrator links', function (): void {
    [$revoked, $code] = ParticipantLimit::generate(80);
    [$kept] = ParticipantLimit::generate(100);

    $this->artisan('secretsanta:revoke-participant-limit', ['id' => $revoked, '--force' => true])->assertSuccessful();

    expect(ParticipantLimit::query()->pluck('id')->all())->toBe([$kept]);
    expect(formLimit($code)['limitInvalid'])->toBeTrue();

    $this->artisan('secretsanta:revoke-participant-limit', ['id' => $revoked, '--force' => true])->assertFailed();
});

it('leaves a draw its limit when the link it was made with is revoked, and says so', function (): void {
    Notification::fake();
    config(['app.max_participants' => 50]);
    [$id, $code] = ParticipantLimit::generate(80);
    ajaxPost('/', drawForm(['limit' => $code]))->assertSuccessful();

    $this->artisan('secretsanta:revoke-participant-limit', ['id' => $id, '--force' => true])
        ->expectsOutputToContain('Already used: the draw keeps its limit of 80 participants')
        ->assertSuccessful();

    expect(Draw::query()->sole()->maxParticipants())->toBe(80);
});

it('deletes a used administrator link with its draw', function (): void {
    [$id] = ParticipantLimit::generate(80);
    $draw = createServiceDraw(generateParticipants(3));
    ParticipantLimit::query()->findOrFail($id)->consume($draw);

    $draw->delete();

    expect(ParticipantLimit::query()->find($id))->toBeNull();
});
