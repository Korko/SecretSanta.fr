<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Enums\ReportReason;
use App\Models\Draw;
use App\Models\Participant;
use App\Notifications\TargetChanged;
use App\Notifications\TargetDrawn;
use App\Services\ParticipantsEditor;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

// A participant who withdrew is kept aside: the organizer can bring them back, when someone else had got their
// email (a mistyped address) and withdrawn in their place

function restore(Draw $draw, Participant $participant, string $email, bool $force = false): TestResponse
{
    return ajaxPost(URL::signedRoute('organizerPanel.restore', ['draw' => $draw]), ['participant' => $participant->hash, 'email' => $email] + ($force ? ['force' => 1] : []));
}

test('the organizer brings back someone who withdrew, at the right address', function (): void {
    Notification::fake();
    $draw = drawInCircle(5);
    [$participant] = $draw->participants;
    writeToSanta($participant, 'What size are you?');
    // Whoever got their email opened it, said it was not for them, then withdrew
    $participant->mail->updateDeliveryStatus(DeliveryStatus::Read);
    $participant->report = ReportReason::NotMe;
    $participant->save();
    withdraw($participant);

    Notification::fake(); // only what their return sends
    restore($draw, $participant, ' right@example.com ')
        ->assertSuccessful()
        ->assertJsonCount(5, 'participants')
        ->assertJsonCount(0, 'withdrawn')
        ->assertJsonPath("participants.{$participant->hash}.email", 'right@example.com')
        ->assertJsonPath("participants.{$participant->hash}.report", null)
        ->assertJsonPath("participants.{$participant->hash}.mail.delivery_status", 'created');
    expectValidPairs($draw, 5);

    // Their target goes to the right address, and someone gives to them again, told what they had written
    $santa = $participant->refresh()->santa;
    Notification::assertCount(2);
    Notification::assertSentTo($participant, TargetDrawn::class, fn (TargetDrawn $notification, array $channels, Participant $notifiable): bool => $notifiable->email === 'right@example.com');
    expect((string) Notification::sent($santa, TargetChanged::class)->sole()->toMail($santa)->render())->toContain('What size are you?');

    // Their page works again, with the link of that email only
    ajaxGet($participant->signedRoute('dearSanta.fetch'))->assertSuccessful();
    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->assertGone();
});

test('someone brought back at the same address keeps their link', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$participant] = $draw->participants;
    withdraw($participant);

    restore($draw, $participant, $participant->email)->assertSuccessful();

    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->assertSuccessful();
});

test('bringing someone back respects the exclusions, unless the organizer forces it', function (bool $theirs): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$participant] = $draw->participants;
    withdraw($participant);

    foreach ($draw->participants()->get() as $other) {
        $theirs ? $participant->exclusions()->attach($other) : $other->exclusions()->attach($participant);
    }

    restore($draw, $participant, $participant->email)
        ->assertStatus(422)->assertJsonValidationErrors(['exclusions' => trans('organizer.cannot_restore', ['name' => $participant->name])]);
    expect($participant->fresh()->withdrawn_at)->not->toBeNull();
    expectValidPairs($draw, 3);

    restore($draw, $participant, $participant->email, force: true)->assertSuccessful();
    expectValidPairs($draw, 4);
})->with(['they exclude everyone left' => true, 'everyone left excludes them' => false]);

test('someone cannot be brought back at an address', function (string $email, string $error): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$participant] = $draw->participants;
    withdraw($participant);
    $draw->fresh()->refuseEmail('reported@example.com');

    restore($draw, $participant, $email)->assertStatus(422)->assertJsonValidationErrors(['email' => trans($error)]);

    expect($participant->fresh()->withdrawn_at)->not->toBeNull();
})->with([
    'left empty' => ['', 'validation.custom.organizer.email.required'],
    'that is not one' => ['not an email', 'validation.custom.organizer.email.format'],
    'that reported this draw' => ['Reported@example.com', 'organizer.report.refused_email'],
]);

test('someone cannot be brought back under a name taken since', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$participant, $other] = $draw->participants;
    withdraw($participant);
    $other->update(['name' => $participant->name]);

    restore($draw, $participant, $participant->email)
        ->assertStatus(422)->assertJsonValidationErrors(['participant' => trans('validation.custom.randomform.participant.name.distinct')]);

    expect($participant->fresh()->withdrawn_at)->not->toBeNull();
});

test('someone cannot be brought back in a draw full since', function (): void {
    Notification::fake();
    config(['app.max_participants' => 4]);
    $draw = drawInCircle(4);
    [$participant] = $draw->participants;
    withdraw($participant);
    new ParticipantsEditor($draw->fresh())->apply([], [['name' => 'New', 'email' => 'new@example.com']]);

    restore($draw, $participant, $participant->email)->assertStatus(422)->assertJsonValidationErrors('participants');

    expect($participant->fresh()->withdrawn_at)->not->toBeNull();
    expectValidPairs($draw, 4);
});

test('only someone who withdrew from this draw can be brought back', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$there] = $draw->participants;
    [$elsewhere] = drawInCircle(4)->participants;
    withdraw($elsewhere);

    foreach ([$there, $elsewhere] as $participant) {
        restore($draw, $participant, $participant->email)->assertStatus(422)->assertJsonValidationErrors('participant');
    }

    expectValidPairs($draw, 4);
});

test('who withdrew is left out of the recap, and of the exclusions there', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$participant, $b, $c, $d] = $draw->participants;
    $b->exclusions()->attach([$participant->id, $c->id]);

    withdraw($participant);

    expect(csvRows($draw->fresh()->initialCsv()))->toBe([
        [$b->name, $b->email, $c->name],
        [$c->name, $c->email, ''],
        [$d->name, $d->email, ''],
    ]);
});

test('who withdrew is deleted with the draw', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    withdraw($draw->participants->first());

    $draw->fresh()->delete();

    expect(Participant::query()->count())->toBe(0);
});
