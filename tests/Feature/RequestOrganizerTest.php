<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Facades\DrawCrypt;
use App\Models\Draw;
use App\Models\Participant;
use App\Notifications\OrganizerRecap;
use App\Notifications\ParticipantReported;
use App\Notifications\TargetChanged;
use App\Notifications\TargetDrawn;
use App\Notifications\TargetRenamed;
use App\Notifications\TargetWithdrawn;
use App\Services\LegacyDrawEncrypter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

function changeParticipants(Draw $draw, array $changes): TestResponse
{
    return ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), $changes);
}

function changeEmail(Participant $participant, string $email): TestResponse
{
    return ajaxPost(URL::signedRoute('organizerPanel.changeEmail', ['draw' => $participant->draw, 'participant' => $participant]), ['email' => $email]);
}

function sendReport(Participant $participant, ?string $reason): TestResponse
{
    return ajaxPost(URL::signedRoute('dearSanta.report', ['participant' => $participant]), array_filter(['reason' => $reason]));
}

test('the organizer can send again the target drawn email', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->last();
    $participant->mail->updateDeliveryStatus(DeliveryStatus::Error);
    Notification::fake(); // only what the panel sends

    changeEmail($participant, $participant->email)
        ->assertSuccessful()
        ->assertJsonPath('message', trans('message.sent'))
        // Followed from the start, like the first one
        ->assertJsonPath('participant.mail.delivery_status', 'created');

    Notification::assertCount(1);
    Notification::assertSentTo($participant, TargetDrawn::class);
});

test("the organizer can change a participant's email", function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->last();
    Notification::fake(); // only what the panel sends

    changeEmail($participant, 'test@test2.com')
        ->assertSuccessful()
        ->assertJsonPath('message', trans('organizer.up_and_sent'));

    expect($participant->fresh()->email)->toBe('test@test2.com')
        ->and($draw->fresh()->organizer_email)->toBe($draw->organizer_email);
    Notification::assertCount(1);
    Notification::assertSentTo($participant, TargetDrawn::class, fn (TargetDrawn $notification, array $channels, Participant $notifiable): bool => $notifiable->email === 'test@test2.com');
});

test('the organizer taking part keeps the draw in sync when they change their own email or name', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    $draw->update(['organizer_participant_id' => $organizer->id]);

    changeEmail($organizer, 'orga@example.com')->assertSuccessful();
    ajaxPost(URL::signedRoute('organizerPanel.changeName', ['draw' => $draw, 'participant' => $organizer]), ['name' => 'Orga'])->assertSuccessful();

    expect($draw->fresh()->only(['organizer_email', 'organizer_name']))->toBe(['organizer_email' => 'orga@example.com', 'organizer_name' => 'Orga']);
});

test('the organizer cannot give a participant an address', function (string $email, string $error): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    [$participant] = $draw->participants;
    $draw->refuseEmail('reported@example.com');

    changeEmail($participant, $email)->assertStatus(422)->assertJsonValidationErrors(['email' => trans($error)]);

    expect($participant->fresh()->email)->toBe($participant->email);
})->with([
    'left empty' => ['', 'validation.custom.organizer.email.required'],
    'that is not one' => ['not an email', 'validation.custom.organizer.email.format'],
    'that reported this draw' => ['Reported@example.com', 'organizer.report.refused_email'],
]);

test('the organizer can remove a participant: their santa gets their target, with what that one wrote', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$santa, $participant, $target] = $draw->participants;
    writeToSanta($target, 'Something warm');
    Notification::fake(); // only what the removal sends

    changeParticipants($draw, ['remove' => [$participant->hash]])->assertSuccessful()->assertJsonCount(3, 'participants');

    // Gone for good, not kept aside like the ones who withdraw from their page
    expect(Participant::query()->whereKey($participant->id)->exists())->toBeFalse()
        ->and($santa->fresh()->target->is($target))->toBeTrue();
    expectValidPairs($draw, 3);

    Notification::assertCount(1);
    expect((string) Notification::sent($santa, TargetWithdrawn::class)->sole()->toMail($santa->fresh())->render())
        ->toContain(e($target->name))
        ->toContain('Something warm');
});

test('the organizer can remove one of two participants giving to each other', function (): void {
    Notification::fake();
    $draw = drawInPairs();
    [$left, $leaving] = $draw->participants;
    Notification::fake(); // only what the removal sends

    changeParticipants($draw, ['remove' => [$leaving->hash]])->assertSuccessful();

    // The one left goes in between two others, whose santa changes target too
    expectValidPairs($draw, 3);
    Notification::assertCount(2);
    Notification::assertSentTo($left, TargetWithdrawn::class);
    Notification::assertSentTo($left->fresh()->santa, TargetChanged::class);
});

test('the organizer can force a removal that breaks an exclusion, a participant cannot', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$a, $b, $c, $d] = $draw->participants;
    // Once B leaves, there is nobody else for A
    $a->exclusions()->attach([$c->id, $d->id]);

    ajaxPost(URL::signedRoute('dearSanta.withdraw', ['participant' => $b]))
        ->assertStatus(422)->assertJsonValidationErrors(['exclusions' => trans('dearsanta.withdraw.blocked', ['organizer' => $draw->organizer_name])]);
    changeParticipants($draw, ['remove' => [$b->hash]])
        ->assertStatus(422)->assertJsonValidationErrors(['exclusions' => trans('organizer.cannot_withdraw', ['name' => $b->name])]);
    expectValidPairs($draw, 4);

    changeParticipants($draw, ['remove' => [$b->hash], 'force' => 1])->assertSuccessful();
    expect($a->fresh()->target->is($c))->toBeTrue();
    expectValidPairs($draw, 3);
});

test('the one left of two giving to each other is not placed against the exclusions either', function (): void {
    Notification::fake();
    $draw = drawInPairs();
    [$left, $leaving, $c, $d] = $draw->participants;
    // Between C and D, or between D and C: either way someone would get a person they excluded
    $left->exclusions()->attach($d);
    $d->exclusions()->attach($left);

    changeParticipants($draw, ['remove' => [$leaving->hash]])
        ->assertStatus(422)->assertJsonValidationErrors(['exclusions' => trans('organizer.cannot_withdraw', ['name' => $leaving->name])]);
    expectValidPairs($draw, 4);

    // Only one of the two places left
    $d->exclusions()->detach();
    changeParticipants($draw, ['remove' => [$leaving->hash]])->assertSuccessful();
    expect($left->fresh()->target->is($c))->toBeTrue()
        ->and($left->fresh()->santa->is($d))->toBeTrue();
});

test('the organizer can add a participant, only their santa is notified', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    $before = $draw->participants->mapWithKeys(fn (Participant $participant): array => [$participant->id => $participant->target->id]);
    Notification::fake(); // only what the addition sends

    changeParticipants($draw, ['add' => [['name' => 'Newbie', 'email' => 'newbie@example.com']]])
        ->assertSuccessful()->assertJsonCount(5, 'participants');

    // In between a santa and their target
    $new = $draw->participants()->get()->firstWhere('email', 'newbie@example.com');
    expect($new->name)->toBe('Newbie')
        ->and($new->target->id)->toBe($before[$new->santa->id]);
    expectValidPairs($draw, 5);

    Notification::assertCount(2);
    Notification::assertSentTo($new, TargetDrawn::class);
    Notification::assertSentTo($new->santa, TargetChanged::class);
});

test('a participant added gets, with their target, what that one wrote and the ideas given for them', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    foreach ($draw->participants as $i => $participant) {
        writeToSanta($participant, 'from '.$participant->name);
        giveIdea($draw->participants[($i + 1) % 4], $participant, 'idea for '.$participant->name);
    }

    Notification::fake(); // only what the addition sends
    changeParticipants($draw, ['add' => [['name' => 'Newbie', 'email' => 'newbie@example.com']]])->assertSuccessful();

    $new = $draw->participants()->get()->firstWhere('name', 'Newbie');
    expect((string) Notification::sent($new, TargetDrawn::class)->sole()->toMail($new)->render())
        ->toContain(e('from '.$new->target->name))
        ->toContain(e('idea for '.$new->target->name));
    // In that single email: nothing else for them, nor for anyone but their santa
    Notification::assertCount(2);
});

test('each santa whose target changes gets a single email, however many come and go', function (): void {
    Notification::fake();
    $draw = drawInCircle(6);
    [$first, $second] = $draw->participants;
    $before = $draw->participants->mapWithKeys(fn (Participant $participant): array => [$participant->id => $participant->target->id]);
    foreach ($draw->participants as $participant) {
        writeToSanta($participant, 'What size are you?');
    }

    Notification::fake(); // only what the change sends
    changeParticipants($draw, [
        'remove' => [$first->hash, $second->hash],
        'add' => [['name' => 'N1', 'email' => 'n1@example.com'], ['name' => 'N2', 'email' => 'n2@example.com'], ['name' => 'N3', 'email' => 'n3@example.com']],
    ])->assertSuccessful()->assertJsonCount(7, 'participants');

    expectValidPairs($draw, 7);
    $changed = $draw->participants()->get()->reject(fn (Participant $participant): bool => ($before[$participant->id] ?? null) === $participant->target->id);
    $emails = collect(Notification::sentNotifications()[Participant::class])->map(fn (array $sent): int => collect($sent)->flatten(1)->count());
    expect($emails->all())->toEqual(array_fill_keys($changed->modelKeys(), 1));
    Notification::assertSentTimes(TargetDrawn::class, 3);
});

test('the organizer cannot add someone', function (array $add, string $field, string $error): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $draw->participants->last()->update(['name' => 'Taken']);
    $draw->refuseEmail('reported@example.com');

    changeParticipants($draw, ['add' => $add])->assertStatus(422)->assertJsonValidationErrors([$field => trans($error)]);

    expect($draw->participants()->count())->toBe(3);
})->with([
    'without a name' => [[['name' => '', 'email' => 'new@example.com']], 'add.0.name', 'validation.custom.randomform.participant.name.required'],
    'under a name already taken' => [[['name' => 'Taken', 'email' => 'new@example.com']], 'add.0.name', 'validation.custom.randomform.participant.name.distinct'],
    'twice under the same name' => [[['name' => 'New', 'email' => 'new@example.com'], ['name' => 'New', 'email' => 'other@example.com']], 'add.1.name', 'validation.custom.randomform.participant.name.distinct'],
    'without an address' => [[['name' => 'New', 'email' => '']], 'add.0.email', 'validation.custom.randomform.participant.email.required'],
    'at a malformed address' => [[['name' => 'New', 'email' => 'not an email']], 'add.0.email', 'validation.custom.randomform.participant.email.format'],
    'at an address that reported this draw' => [[['name' => 'New', 'email' => 'Reported@example.com']], 'add.0.email', 'organizer.report.refused_email'],
]);

test('the organizer cannot add someone under a name over 255 characters', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();

    changeParticipants($draw, ['add' => [['name' => str_repeat('é', 256), 'email' => 'new@example.com']]])->assertStatus(422)->assertJsonValidationErrors('add.0.name');
    expect($draw->participants()->count())->toBe(3);

    changeParticipants($draw, ['add' => [['name' => str_repeat('é', 255), 'email' => 'new@example.com']]])->assertSuccessful();
});

test('the organizer cannot go under 3 participants, but can replace one of the last three', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $leaving = $draw->participants->first();

    changeParticipants($draw, ['remove' => [$leaving->hash]])
        ->assertStatus(422)->assertJsonValidationErrors(['participants' => trans('error.withdraw')]);
    expectValidPairs($draw, 3);

    changeParticipants($draw, ['remove' => [$leaving->hash], 'add' => [['name' => 'New', 'email' => 'new@example.com']]])->assertSuccessful();
    expectValidPairs($draw, 3);
});

test('the organizer cannot remove someone of another draw', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(4)->create();
    $stranger = Draw::factory()->hasParticipants(4)->create()->participants->first();

    changeParticipants($draw, ['remove' => [$stranger->hash]])->assertStatus(422)->assertJsonValidationErrors('remove.0');

    expect($stranger->fresh())->not->toBeNull();
});

test('the organizer cannot go over the participants limit, and is told who to contact', function (): void {
    config(['app.max_participants' => 4, 'app.email' => 'admin@example.com']);
    $draw = Draw::factory()->hasParticipants(4)->create();
    Notification::fake();

    changeParticipants($draw, ['add' => [['name' => 'N1', 'email' => 'n1@example.com']]])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['participants' => trans('validation.custom.randomform.participants.max', ['max' => 4, 'email' => 'admin@example.com'])]);

    expect($draw->participants()->count())->toBe(4);
    Notification::assertNothingSent();
});

test('the organizer changing far too many participants is refused without checking each one', function (array $change): void {
    config(['app.max_participants' => 4, 'app.email' => 'admin@example.com']);
    $draw = Draw::factory()->hasParticipants(3)->create();

    changeParticipants($draw, $change)
        ->assertStatus(422)
        ->assertJsonPath('errors', ['participants' => [trans('validation.custom.randomform.participants.max', ['max' => 4, 'email' => 'admin@example.com'])]]);
})->with([
    'added' => [['add' => array_fill(0, 5, ['name' => '', 'email' => 'not an email'])]],
    'removed' => [['remove' => array_fill(0, 5, 'unknown')]],
]);

test('a draw over the participants limit can still lose someone', function (): void {
    Notification::fake();
    config(['app.max_participants' => 4]);
    $draw = Draw::factory()->hasParticipants(6)->create();

    changeParticipants($draw, ['remove' => [$draw->participants->first()->hash]])->assertSuccessful();

    expect($draw->participants()->count())->toBe(5);
});

test('a draw made with a raised limit keeps it in the panel', function (): void {
    Notification::fake();
    config(['app.max_participants' => 4]);
    $draw = Draw::factory()->hasParticipants(4)->create(['max_participants' => 5]);

    changeParticipants($draw, ['add' => [['name' => 'N1', 'email' => 'n1@example.com']]])->assertSuccessful();
    changeParticipants($draw, ['add' => [['name' => 'N2', 'email' => 'n2@example.com']]])->assertStatus(422)->assertJsonValidationErrors('participants');

    expect($draw->participants()->count())->toBe(5);
});

test('the administrator can raise the participants limit of an existing draw', function (): void {
    Notification::fake();
    config(['app.max_participants' => 4]);
    $draw = Draw::factory()->hasParticipants(4)->create();
    $url = URL::signedRoute('organizerPanel', ['draw' => $draw]).'#'.base64_encode(DrawCrypt::getSecret());

    // The panel greys "add" out at the limit
    expect(ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json('maxParticipants'))->toBe(4);

    $this->artisan('secretsanta:allow-draw-participants', ['url' => $url, 'max' => 3])->assertFailed();
    $this->artisan('secretsanta:allow-draw-participants', ['url' => $url, 'max' => 6])->assertSuccessful();

    expect($draw->fresh()->max_participants)->toBe(6)
        ->and(ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json('maxParticipants'))->toBe(6);
    changeParticipants($draw, ['add' => [['name' => 'N1', 'email' => 'n1@example.com']]])->assertSuccessful();
});

test('the organizer can rename a participant, only their santa is told', function (): void {
    Notification::fake();
    $draw = drawInCircle(3);
    [$santa, $participant] = $draw->participants;
    $participant->update(['name' => "Bob O'Connor"]);
    Notification::fake(); // only what the change sends

    ajaxPost(URL::signedRoute('organizerPanel.changeName', ['draw' => $draw, 'participant' => $participant]), ['name' => '  Bobby  '])
        ->assertSuccessful()->assertExactJson(['message' => trans('organizer.renamed'), 'participant' => ['hash' => $participant->hash, 'name' => 'Bobby']]);

    expect($participant->fresh()->name)->toBe('Bobby')
        ->and($draw->fresh()->organizer_name)->toBe($draw->organizer_name);
    Notification::assertCount(1);
    foreach (mailParts(Notification::sent($santa, TargetRenamed::class)->sole()->toMail($santa)) as $part) {
        expect($part)->toContain("Bob O'Connor")->toContain('Bobby');
    }
});

test('renaming a participant to the same name tells nobody', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    Notification::fake(); // only what the change sends

    ajaxPost(URL::signedRoute('organizerPanel.changeName', ['draw' => $participant->draw, 'participant' => $participant]), ['name' => $participant->name])->assertSuccessful();

    Notification::assertNothingSent();
});

test('the organizer cannot give a participant such a name', function (string $name, string $error): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    [$participant, $other] = $draw->participants;
    $other->update(['name' => 'Taken']);

    ajaxPost(URL::signedRoute('organizerPanel.changeName', ['draw' => $draw, 'participant' => $participant]), ['name' => $name])
        ->assertStatus(422)->assertJsonValidationErrors(['name' => trans($error, ['attribute' => trans('validation.attributes.name'), 'max' => 255])]);

    expect($participant->fresh()->name)->toBe($participant->name);
})->with([
    'empty' => ['', 'validation.custom.randomform.participant.name.required'],
    'already taken' => [' Taken ', 'validation.custom.randomform.participant.name.distinct'],
    'over 255 characters' => [str_repeat('a', 256), 'validation.max.string'],
]);

test('the organizer can download the participants with their exclusions', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$a, $b, $c, $d] = $draw->participants;
    $a->exclusions()->attach([$c->id, $d->id]);

    $csv = ajaxGet(URL::signedRoute('organizerPanel.csvInit', ['draw' => $draw]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->getContent();

    // Not the targets: that would tell who gives to whom
    expect(csvRows($csv))->toBe([
        [$a->name, $a->email, $c->name.','.$d->name],
        [$b->name, $b->email, ''],
        [$c->name, $c->email, ''],
        [$d->name, $d->email, ''],
    ]);
});

test('the organizer can download them with the targets, not to give twice to the same person', function (array $attributes): void {
    Notification::fake();
    $draw = drawInCircle(4, $attributes);
    [$a, $b, $c, $d] = $draw->participants;
    $a->exclusions()->attach($c);

    $csv = ajaxGet(URL::signedRoute('organizerPanel.csvFinal', ['draw' => $draw]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->getContent();

    expect(csvRows($csv))->toBe([
        [$a->name, $a->email, $c->name.','.$b->name],
        [$b->name, $b->email, $c->name],
        [$c->name, $c->email, $d->name],
        [$d->name, $d->email, $a->name],
    ]);
})->with([
    'once the event is over' => [['expires_at' => '2020-12-24']],
    'once the targets are revealed' => [['targets_revealed_at' => '2020-12-24 12:00:00']],
]);

test('the targets cannot be downloaded until the event is over or they are revealed', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();

    ajaxGet(URL::signedRoute('organizerPanel.csvFinal', ['draw' => $draw]))->assertForbidden();
});

test('an address with an escaped quote stays in its CSV cell', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    // A valid address, whose \" used to end the cell: what follows made its own
    $participant->update(['email' => '"a\\",=1+1,\\"b"@example.com']);

    expect(csvRows($draw->fresh()->initialCsv()))->toContain([$participant->name, $participant->email, '']);
});

test('the CSV comments follow the locale', function (string $locale, string $today): void {
    $this->travelTo('2026-12-01');
    $draw = Draw::factory()->hasParticipants(3)->create();
    App::setLocale($locale);

    expect(csvRows($draw->initialCsv(), comments: true))->toBe([
        ['# '.trans('common.csv.generated', ['date' => $today, 'app' => config('app.name'), 'url' => config('app.url')], $locale)],
        ['# '.trans('common.csv.usage', locale: $locale)],
    ]);
})->with([['fr', '01/12/2026'], ['en', '12/01/2026']]);

test('the organizer recap dates follow the email locale', function (): void {
    $draw = Draw::factory()->create(['expires_at' => '2026-12-24']);

    App::setLocale('en');
    expect(OrganizerRecap::viewData($draw)['expirationDate'])->toBe('December 24, 2026');

    App::setLocale('fr');
    expect(OrganizerRecap::viewData($draw)['expirationDate'])->toBe('24 décembre 2026');
});

test('the organizer can delete all data', function (string $eventDay): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create(['expires_at' => now()->modify($eventDay)]);

    ajaxDelete(URL::temporarySignedRoute('organizerPanel.delete', 3600, ['draw' => $draw]))
        ->assertSuccessful()
        ->assertExactJson(['message' => trans('organizer.deleted')]);

    expect($draw->fresh())->toBeNull()
        ->and(Participant::query()->count())->toBe(0);
})->with(['before the event' => '+2 days', 'after the event' => '-2 days']);

test('the organizer can reveal the targets, once, and participants see it', function (): void {
    Notification::fake();
    $draw = drawInCircle(3);
    [$a, $b, $c] = $draw->participants;
    $targets = [$a->hash => $b->name, $b->hash => $c->name, $c->hash => $a->name];
    $panel = fn () => ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertSuccessful();
    $participantPage = fn () => ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $a]))->assertSuccessful();
    $reveal = fn () => ajaxPost(URL::signedRoute('organizerPanel.revealTargets', ['draw' => $draw]))->assertSuccessful();

    $panel()->assertJsonPath('targets', null);
    $participantPage()->assertJsonPath('targetsRevealed', false);

    $reveal()->assertJsonPath('targets', $targets);
    $revealedAt = $draw->fresh()->targets_revealed_at->toJSON();

    // Revealing again keeps the first date
    $this->travel(1)->hours();
    $reveal()->assertJsonPath('targetsRevealedAt', $revealedAt);
    $panel()->assertJsonPath('targetsRevealedAt', $revealedAt)->assertJsonPath('targets', $targets);
    $participantPage()->assertJsonPath('targetsRevealed', true);
});

test('the targets show on the organizer panel once the event is over, without revealing them', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->expired()->create();

    expect(ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertSuccessful()->json('targets'))
        ->toBe($draw->participants->mapWithKeys(fn ($p): array => [$p->hash => $p->target->name])->all())
        ->and($draw->fresh()->targets_revealed_at)->toBeNull();

    // What a panel left open past the end fetches, without reloading
    ajaxGet(URL::signedRoute('organizerPanel.fetchState', ['draw' => $draw]))->assertSuccessful()
        ->assertJsonPath('expired', true)
        ->assertJsonCount(3, 'targets');
});

test('the organizer can move the event from tomorrow to a year ahead', function (string $day, string $end, string $deletion): void {
    $this->travelTo('2026-12-01 15:00');
    $draw = Draw::factory()->create();

    // The panel then shows when it ends, and when its data goes
    ajaxPost(URL::signedRoute('organizerPanel.changeDate', ['draw' => $draw]), ['expires_at' => $day])
        ->assertSuccessful()->assertExactJson(['expires_at' => $day, 'ends_at' => $end, 'deleted_at' => $deletion]);

    expect($draw->fresh()->expires_at->toDateString())->toBe($day);
})->with([
    ['2026-12-02', '2026-12-02T23:00:00.000000Z', '2027-01-02'],
    ['2027-12-01', '2027-12-01T23:00:00.000000Z', '2028-01-01'],
]);

test('the organizer cannot move the event', function (string $day, string $error): void {
    $this->travelTo('2026-12-01 15:00');
    $draw = Draw::factory()->create(['expires_at' => '2026-12-24']);

    ajaxPost(URL::signedRoute('organizerPanel.changeDate', ['draw' => $draw]), ['expires_at' => $day])
        ->assertStatus(422)->assertJsonValidationErrors(['expires_at' => trans('validation.custom.randomform.expiration.'.$error)]);

    expect($draw->fresh()->expires_at->toDateString())->toBe('2026-12-24');
})->with([
    'to today' => ['2026-12-01', 'min'],
    'over a year ahead' => ['2027-12-02', 'max'],
    'to a date in another format' => ['24/12/2026', 'format'],
    'to no date' => ['', 'required'],
]);

test('the draw stays open until the end of the event day', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create(['expires_at' => '2026-12-24']);
    $participant = $draw->participants->first();
    $midnight = CarbonImmutable::parse('2026-12-25');

    $this->travelTo($midnight->subSecond());
    ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertJsonPath('ends_at', $midnight->toJSON());
    changeEmail($participant, $participant->email)->assertSuccessful();

    $this->travelTo($midnight);
    changeEmail($participant, $participant->email)->assertForbidden();
});

test('an ended draw refuses any change, and says it is over', function (string $action, array $change = []): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(4)->create();
    $this->travelTo($draw->ends_at);

    // The panel switches to "over" from this answer, even with a browser clock running late
    // (only some of these routes are about a participant: the others ignore them)
    ajaxPost(URL::signedRoute('organizerPanel.'.$action, ['draw' => $draw, 'participant' => $draw->participants->first()]), $change)
        ->assertForbidden()
        ->assertJson(['expired' => true]);
})->with([
    ['changeEmail', ['email' => 'new@example.com']],
    ['changeName', ['name' => 'Someone else']],
    ['changeDate', ['expires_at' => '2037-01-01']],
    ['changeEventDetails', ['location' => 'Elsewhere']],
    ['changeParticipants', ['add' => [['name' => 'New', 'email' => 'new@example.com']]]],
    ['restore', ['email' => 'new@example.com']],
]);

test('a participant report shows on their page and on the organizer panel, until they take it back', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    $reported = fn (): array => [
        ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->json('report'),
        ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $participant->draw]))->json("participants.{$participant->hash}.report"),
    ];

    sendReport($participant, 'whatever')->assertStatus(422);
    expect($reported())->toBe([null, null]);

    sendReport($participant, 'not_me')->assertSuccessful()->assertJsonPath('report', 'not_me');
    expect($reported())->toBe(['not_me', 'not_me']);

    sendReport($participant, null)->assertSuccessful()->assertJsonPath('report', null);
    expect($reported())->toBe([null, null]);
    // The address is accepted again too
    changeEmail($participant, $participant->email)->assertSuccessful();
});

test('a reported address stays refused in this draw, for anyone', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    [$participant, $other] = $draw->participants;
    sendReport($participant, 'not_me')->assertSuccessful();
    $refused = ['email' => trans('organizer.report.refused_email')];

    // Resent as is, given to someone else, or added again
    changeEmail($participant, mb_strtoupper($participant->email))->assertStatus(422)->assertJsonValidationErrors($refused);
    changeEmail($other, $participant->email)->assertStatus(422)->assertJsonValidationErrors($refused);
    changeParticipants($draw, ['add' => [['name' => 'Back', 'email' => $participant->email]]])
        ->assertStatus(422)->assertJsonValidationErrors(['add.0.email' => $refused['email']]);
});

test('an address stays refused whatever the others report, or take back', function (): void {
    Notification::fake();
    [$reporting, $hesitating, $other] = Draw::factory()->hasParticipants(3)->create()->participants;
    sendReport($reporting, 'not_me')->assertSuccessful();
    sendReport($hesitating, 'not_participating')->assertSuccessful();
    sendReport($hesitating, null)->assertSuccessful();

    changeEmail($other, $reporting->email)->assertStatus(422);
    changeEmail($other, $hesitating->email)->assertSuccessful();
});

test('fixing the reported address of a participant answers their report', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    sendReport($participant, 'not_me')->assertSuccessful();

    changeEmail($participant, 'fixed@example.com')->assertSuccessful();

    expect($participant->fresh()->report)->toBeNull();
});

test('a participant report is emailed to the organizer, once per reason', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $participant = $draw->participants->last();

    sendReport($participant, 'not_me')->assertSuccessful();
    // The same again: nothing new to tell
    sendReport($participant, 'not_me')->assertSuccessful();
    Notification::assertSentToTimes($draw, ParticipantReported::class, 1);
    // The address to fix, and the panel to fix it
    Notification::assertSentTo($draw, ParticipantReported::class, function (ParticipantReported $notification) use ($draw, $participant): bool {
        $html = (string) $notification->toMail($draw)->render();

        return str_contains($html, e($participant->email)) && str_contains($html, '/org/'.$draw->hash);
    });

    // A cancellation tells nothing, another reason does
    sendReport($participant, null)->assertSuccessful();
    Notification::assertSentToTimes($draw, ParticipantReported::class, 1);
    sendReport($participant, 'not_participating')->assertSuccessful();
    Notification::assertSentToTimes($draw, ParticipantReported::class, 2);
});

test('the organizer taking part cannot report themselves', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    $draw->update(['organizer_email' => $organizer->email]);

    sendReport($organizer, 'not_me')->assertForbidden();
    expect($organizer->fresh()->report)->toBeNull();
});

test('opening the panel proves the organizer received the email it was linked from', function (bool $takesPart): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    if ($takesPart) {
        $draw->update(['organizer_email' => $organizer->email]);
    }

    ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertSuccessful();

    // Their target email when they take part, the recap otherwise
    expect($organizer->mail->fresh()->delivery_status === DeliveryStatus::Read)->toBe($takesPart)
        ->and($draw->mail->fresh()->delivery_status === DeliveryStatus::Read)->toBe(! $takesPart);
})->with([true, false]);

test('opening their dearSanta page proves the organizer taking part received the panel link', function (bool $takesPart): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    if ($takesPart) {
        $draw->update(['organizer_email' => $organizer->email]);
    }

    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $organizer]))->assertSuccessful();

    expect($draw->fresh()->organizer_received_at !== null)->toBe($takesPart);
})->with([true, false]);

test('the organizer taking part whose target email was received is backfilled as having received the panel link', function (bool $takesPart): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    if ($takesPart) {
        $draw->update(['organizer_email' => $organizer->email]);
    }

    // Before the read status existed, a target email opened by its recipient was only marked as received
    $organizer->mail->updateDeliveryStatus(DeliveryStatus::Received);

    // The backfill only concerns draws written before DrawEncrypter, when a fixed IV per draw made equal emails
    // give equal ciphertexts: store them in that legacy format
    $legacy = new LegacyDrawEncrypter(base64_decode(mb_substr(config()->string('app.key'), 7)), config()->string('app.cipher'));
    $legacy->setIV(DrawCrypt::getSecret());
    DB::table('participants')->where('id', $organizer->id)->update(['email' => $legacy->encrypt($organizer->email)]);
    DB::table('draws')->where('id', $draw->id)->update(['organizer_email' => $legacy->encrypt($draw->fresh()->organizer_email)]);

    (require database_path('migrations/2026_11_07_000003_backfill_organizer_received_at.php'))->up();

    expect($draw->fresh()->organizer_received_at !== null)->toBe($takesPart);
})->with([true, false]);

test('the organizer panel gets nothing internal of the emails, their return path for one', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    $internal = array_flip(['notification', 'mailable_id', 'mailable_type', 'error_code']);

    foreach (['organizerPanel.fetch', 'organizerPanel.fetchState'] as $route) {
        $mail = ajaxGet(URL::signedRoute($route, ['draw' => $draw]))->assertSuccessful()->json("participants.{$participant->hash}.mail");

        expect($mail)->toHaveKeys(['id', 'delivery_status', 'bounce_reason', 'updated_at'])
            ->and(array_intersect_key($mail, $internal))->toBe([]);
    }
});

test('the draw secret is only read from the header, never from the request input', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $url = URL::signedRoute('organizerPanel.revealTargets', ['draw' => $draw]);
    $secret = base64_encode(DrawCrypt::getSecret());

    // The right secret as a parameter (it would end up in logs as ?secret=), a wrong one in the header: refused
    ajaxPost($url, ['secret' => $secret], ['X-DRAW-SECRET' => base64_encode(random_bytes(16))])->assertForbidden();
    expect($draw->fresh()->targets_revealed_at)->toBeNull();

    DrawCrypt::setSecret(base64_decode($secret));
    ajaxPost($url, [], ['X-DRAW-SECRET' => $secret])->assertSuccessful();
    expect($draw->fresh()->targets_revealed_at)->not->toBeNull();
});
