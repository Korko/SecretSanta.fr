<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Facades\DrawCrypt;
use App\Models\Draw;
use App\Notifications\DearSanta;
use App\Notifications\GiftSuggestion;
use App\Notifications\OrganizerRecap;
use App\Notifications\ParticipantReported;
use App\Notifications\TargetChanged;
use App\Notifications\TargetDrawn;
use App\Notifications\TargetMessages;
use App\Notifications\TargetRenamed;
use App\Notifications\TargetWithdrawn;
use App\Services\LegacyDrawEncrypter;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

use function PHPUnit\Framework\assertEquals;
use function PHPUnit\Framework\assertNotEquals;
use function PHPUnit\Framework\assertNull;
use function PHPUnit\Framework\assertTrue;

test('the organizer can send again the target drawn email', function (): void {
    Notification::fake();

    $draw = Draw::factory()
        ->hasParticipants(3)
        ->create();
    $participant = $draw->participants->random();

    $path = URL::signedRoute('organizerPanel.changeEmail', [
        'draw' => $draw,
        'participant' => $participant,
    ]);

    ajaxPost($path, ['email' => $participant->email])
        ->assertSuccessful()
        ->assertJsonStructure(['message']);

    Notification::assertSentTo($participant, TargetDrawn::class);
});

test("the organizer can change a participant's email", function (): void {
    Notification::fake();

    $draw = Draw::factory()
        ->hasParticipants(3)
        ->create();
    $participant = $draw->participants->random();

    $path = URL::signedRoute('organizerPanel.changeEmail', [
        'draw' => $draw,
        'participant' => $participant,
    ]);

    $before = $participant->email;

    ajaxPost($path, ['email' => 'test@test2.com'])
        ->assertSuccessful()
        ->assertJsonStructure(['message']);

    $participant = $participant->fresh();
    $after = $participant->email;

    assertNotEquals($before, $after);
    assertEquals('test@test2.com', $after);

    Notification::assertSentTo($participant, TargetDrawn::class);
});

test('the organizer can withdraw a participant', function (): void {
    Notification::fake();

    // With 5 participants, at least one is in a cycle of 3+ (a 2-cycle can't be withdrawn)
    $draw = Draw::factory()
        ->hasParticipants(5)
        ->create();
    $participant = $draw->participants->first(fn ($participant) => $participant->santa->isNot($participant->target));

    $santa = $participant->santa;
    $target = $participant->target;

    // The target writes to their santa: the participant about to leave
    ajaxPost(URL::signedRoute('dearSanta.contact', ['participant' => $target]), [
        'content' => 'test dearSanta mail content',
    ])
        ->assertSuccessful()
        ->assertJsonStructure(['message']);

    Notification::assertSentTo($participant, DearSanta::class);

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), ['remove' => [$participant->hash]])
        ->assertSuccessful()
        ->assertJsonStructure(['participants']);

    $santa = $santa->fresh();
    $participant = $participant->fresh();
    $target = $target->fresh();

    assertEquals($santa->target->id, $target->id);
    assertEquals($target->santa->id, $santa->id);

    // Their new target's messages come in that same email, which leaves the target's page as it was
    Notification::assertSentToTimes($santa, TargetWithdrawn::class, 1);
    Notification::assertSentTo($santa, TargetWithdrawn::class, fn (TargetWithdrawn $notification): bool => str_contains((string) $notification->toMail($santa)->render(), 'test dearSanta mail content'));
    Notification::assertNotSentTo($santa, TargetMessages::class);
    Notification::assertNotSentTo($santa, DearSanta::class);
});

test('a participant added to the draw gets the messages their target already wrote, in their target email', function (): void {
    Notification::fake();

    $draw = Draw::factory()->hasParticipants(3)->create();
    foreach ($draw->participants as $participant) {
        ajaxPost(URL::signedRoute('dearSanta.contact', ['participant' => $participant]), ['content' => 'from '.$participant->name])
            ->assertSuccessful();
    }

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), [
        'add' => [['name' => 'Newcomer', 'email' => 'newcomer@example.com']],
    ])->assertSuccessful();

    $newcomer = $draw->participants()->get()->firstOrFail(fn ($participant): bool => $participant->name === 'Newcomer');
    Notification::assertSentToTimes($newcomer, TargetDrawn::class, 1);
    Notification::assertSentTo($newcomer, TargetDrawn::class, fn (TargetDrawn $notification): bool => str_contains((string) $notification->toMail($newcomer)->render(), e('from '.$newcomer->target->name)));
    Notification::assertNotSentTo($newcomer, TargetMessages::class);
    Notification::assertNotSentTo($newcomer, DearSanta::class);
});

test("a participant moved to a new address gets their target's messages there, in their target email", function (): void {
    Notification::fake();

    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    ajaxPost(URL::signedRoute('dearSanta.contact', ['participant' => $participant->target]), ['content' => 'lost message'])
        ->assertSuccessful();

    $url = URL::signedRoute('organizerPanel.changeEmail', ['draw' => $draw, 'participant' => $participant]);
    Notification::fake(); // only what the panel sends

    // Same address or a new one: a single email each time, the messages along with the target
    ajaxPost($url, ['email' => $participant->email])->assertSuccessful();
    Notification::assertSentToTimes($participant, TargetDrawn::class, 1);

    ajaxPost($url, ['email' => 'moved@example.com'])->assertSuccessful();
    Notification::assertSentToTimes($participant, TargetDrawn::class, 2);
    Notification::assertSentTo($participant, TargetDrawn::class, fn (TargetDrawn $notification): bool => str_contains((string) $notification->toMail($participant)->render(), 'lost message'));
    Notification::assertNotSentTo($participant, TargetMessages::class);
});

test('the organizer can withdraw a participant in a 2-cycle', function (): void {
    Notification::fake();

    $draw = Draw::factory()->hasParticipants(4)->create();
    [$a, $b, $c, $d] = $draw->participants->all();
    // A <-> B, C <-> D
    foreach ([[$a, $b], [$b, $a], [$c, $d], [$d, $c]] as [$santa, $target]) {
        $target->santa()->associate($santa)->save();
    }

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), ['remove' => [$b->hash]])
        ->assertSuccessful();

    $otherSanta = $a->fresh()->santa;
    assertTrue(in_array($otherSanta->id, [$c->id, $d->id], true));
    assertTrue(in_array($a->fresh()->target->id, [$c->id, $d->id], true));
    Notification::assertSentTo($a, TargetWithdrawn::class);
    Notification::assertSentTo($otherSanta, TargetChanged::class);
});

test('the organizer can add a participant, only their santa is notified', function (): void {
    $draw = Draw::factory()->hasParticipants(4)->create();
    Notification::fake();
    $before = $draw->participants->mapWithKeys(fn ($p): array => [$p->id => $p->target->id]);

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), [
        'add' => [['name' => 'Newbie', 'email' => 'newbie@example.com']],
    ])->assertSuccessful()->assertJsonCount(5, 'participants');

    $new = $draw->fresh()->participants->firstWhere('name', 'Newbie');
    $santa = $new->santa;
    assertEquals($before[$santa->id], $new->target->id);
    Notification::assertSentTo($new, TargetDrawn::class);
    Notification::assertSentTo($santa, TargetChanged::class);
    Notification::assertSentTimes(TargetChanged::class, 1);
    Notification::assertSentTimes(TargetDrawn::class, 1);
});

test('the organizer can add and remove several participants, each santa gets one email', function (): void {
    $draw = Draw::factory()->hasParticipants(6)->create();
    Notification::fake();
    [$a, $b] = $draw->participants->all();
    // Everyone wrote to their santa, and got a gift idea: a santa with a new target gets them in that same email
    foreach ($draw->participants as $participant) {
        ajaxPost(URL::signedRoute('dearSanta.contact', ['participant' => $participant]), ['content' => 'from '.$participant->name])
            ->assertSuccessful();
        $sender = $draw->participants->firstOrFail(fn ($other): bool => ! $other->is($participant) && ! $other->is($participant->santa));
        ajaxPost(URL::signedRoute('dearSanta.suggest', ['participant' => $sender]), ['recipient' => $participant->hash, 'content' => 'idea for '.$participant->name])
            ->assertSuccessful();
    }

    // Only what the change sends
    Notification::fake();

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), [
        'remove' => [$a->hash, $b->hash],
        'add' => [['name' => 'N1', 'email' => 'n1@example.com'], ['name' => 'N2', 'email' => 'n2@example.com'], ['name' => 'N3', 'email' => 'n3@example.com']],
    ])->assertSuccessful()->assertJsonCount(7, 'participants');

    $draw = $draw->fresh();
    assertEquals(7, $draw->participants->count());
    assertEquals(7, $draw->participants->pluck('santa_id')->filter()->unique()->count());
    Notification::assertSentTimes(TargetDrawn::class, 3);
    foreach ($draw->participants as $participant) {
        // At most one email per santa, whatever the number of changes: their new target's messages and ideas included
        $emails = collect([TargetDrawn::class, TargetChanged::class, TargetWithdrawn::class, TargetMessages::class, DearSanta::class, GiftSuggestion::class])
            ->sum(fn (string $notification): int => Notification::sent($participant, $notification)->count());
        assertTrue($emails <= 1, "{$participant->name} got {$emails} emails");
    }
});

test('adding or removing participants updates the final CSV availability', function (): void {
    $draw = Draw::factory()->hasParticipants(4)->create();
    Notification::fake();
    $draw->next_solvable = false;
    $draw->save();

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), [
        'add' => [['name' => 'N1', 'email' => 'n1@example.com']],
    ])->assertSuccessful()->assertJsonPath('finalCsvAvailable', true);

    assertTrue($draw->fresh()->next_solvable);
});

test('a draw made with a raised limit keeps it in the panel', function (): void {
    config(['app.max_participants' => 4]);
    $draw = Draw::factory()->hasParticipants(4)->create(['max_participants' => 5]);
    Notification::fake();

    $url = URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]);
    ajaxPost($url, ['add' => [['name' => 'N1', 'email' => 'n1@example.com']]])->assertSuccessful();
    ajaxPost($url, ['add' => [['name' => 'N2', 'email' => 'n2@example.com']]])->assertStatus(422)->assertJsonValidationErrors('participants');

    assertEquals(5, $draw->fresh()->participants->count());
});

test('the organizer cannot add a name already taken nor go under 3 participants', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $url = URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]);

    ajaxPost($url, ['add' => [['name' => $draw->participants->first()->name, 'email' => 'x@example.com']]])->assertStatus(422);
    ajaxPost($url, ['remove' => [$draw->participants->first()->hash]])->assertStatus(422);
    assertEquals(3, $draw->fresh()->participants->count());
});

test('the organizer can download initial data', function (): void {
    $draw = Draw::factory()
        ->hasParticipants(3)
        ->create();

    $path = URL::signedRoute('organizerPanel.csvInit', [
        'draw' => $draw,
    ]);

    ajaxGet($path)
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertSuccessful();
});

test('an address with an escaped quote stays in its CSV cell', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    // A valid address, that a participant can choose: \" used to end the cell, and what follows made its own, a formula
    $participant->update(['email' => '"a\\",=1+1,\\"b"@example.com']);

    // As a spreadsheet reads it (RFC 4180)
    $rows = array_map(fn (string $line): array => str_getcsv($line, escape: ''), explode("\n", $draw->fresh()->initialCsv()));

    expect($rows)->toContain([$participant->name, $participant->email, '']);
});

test('the CSV comments follow the locale', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();

    App::setLocale('en');
    expect($draw->initialCsv())->toContain('# This file can be used to prefill the participants');

    App::setLocale('fr');
    expect($draw->initialCsv())->toContain('# Ce fichier peut être utilisé pour préremplir les participants');
});

test('the organizer cannot download total data if the draw is not expired', function (): void {
    $draw = Draw::factory()
        ->hasParticipants(3)
        ->create();

    $path = URL::signedRoute('organizerPanel.csvFinal', [
        'draw' => $draw,
    ]);

    ajaxGet($path)->assertStatus(403);
});

test('the organizer can download total data if the draw is expired', function (): void {
    $draw = Draw::factory()
        ->hasParticipants(3)
        ->expired()
        ->create();

    $path = URL::signedRoute('organizerPanel.csvFinal', [
        'draw' => $draw,
    ]);

    ajaxGet($path)
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertSuccessful();
});

test('the organizer can download total data once targets are revealed', function (): void {
    $draw = Draw::factory()
        ->hasParticipants(3)
        ->create(['targets_revealed_at' => now()]);
    $participant = $draw->participants->first();

    $csv = ajaxGet(URL::signedRoute('organizerPanel.csvFinal', ['draw' => $draw]))
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertSuccessful()
        ->getContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->and(array_map(str_getcsv(...), explode("\n", mb_substr((string) $csv, 1))))
        ->toContain([$participant->name, $participant->email, $participant->target->name]);
});

test('the organizer recap dates follow the email locale', function (): void {
    $draw = Draw::factory()->create(['expires_at' => '2026-12-24']);

    App::setLocale('en');
    expect(OrganizerRecap::viewData($draw)['expirationDate'])->toBe('December 24, 2026');

    App::setLocale('fr');
    expect(OrganizerRecap::viewData($draw)['expirationDate'])->toBe('24 décembre 2026');
});

test('the organizer can delete all data before expiration', function (): void {
    $draw = Draw::factory()
        ->hasParticipants(3)
        ->create();

    $path = URL::signedRoute('organizerPanel.delete', [
        'draw' => $draw,
    ]);

    ajaxDelete($path)
        ->assertSuccessful()
        ->assertJsonStructure(['message']);

    assertNull($draw->fresh());
});

test('the organizer can delete all data after expiration', function (): void {
    $draw = Draw::factory()
        ->hasParticipants(3)
        ->expired()
        ->create();

    $path = URL::signedRoute('organizerPanel.delete', [
        'draw' => $draw,
    ]);

    ajaxDelete($path)
        ->assertSuccessful()
        ->assertJsonStructure(['message']);

    assertNull($draw->fresh());
});

test('the organizer can reveal the targets, once, and participants see it', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();

    $fetch = fn () => ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertSuccessful();
    $participantFetch = fn () => ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->assertSuccessful();

    expect($fetch()->json('targets'))->toBeNull()
        ->and($participantFetch()->json('targetsRevealed'))->toBeFalse();

    $response = ajaxPost(URL::signedRoute('organizerPanel.revealTargets', ['draw' => $draw]))->assertSuccessful();
    $revealedAt = $draw->fresh()->targets_revealed_at;

    expect($revealedAt)->not->toBeNull()
        ->and($response->json('targets'))->toBe(
            $draw->participants->mapWithKeys(fn ($p): array => [$p->hash => $p->target->name])->all()
        );

    // Revealing again keeps the first date
    ajaxPost(URL::signedRoute('organizerPanel.revealTargets', ['draw' => $draw]))->assertSuccessful();
    expect($draw->fresh()->targets_revealed_at->equalTo($revealedAt))->toBeTrue()
        ->and($fetch()->json('targets'))->toHaveCount(3)
        ->and($participantFetch()->json('targetsRevealed'))->toBeTrue();
});

test('the organizer can change the event date', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $path = URL::signedRoute('organizerPanel.changeDate', ['draw' => $draw]);
    $date = now()->addDays(20)->format('Y-m-d');

    ajaxPost($path, ['expires_at' => $date])->assertSuccessful();
    assertEquals($date, $draw->refresh()->expires_at->format('Y-m-d'));

    ajaxPost($path, ['expires_at' => now()->subDay()->format('Y-m-d')])->assertStatus(422);
    assertEquals($date, $draw->refresh()->expires_at->format('Y-m-d'));
});

test('the organizer cannot change the date of an expired draw', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->expired()->create();

    ajaxPost(URL::signedRoute('organizerPanel.changeDate', ['draw' => $draw]), ['expires_at' => now()->addDays(5)->format('Y-m-d')])
        ->assertForbidden();
});

test('the draw stays open until the end of the event day', function (): void {
    Notification::fake();
    $this->travelTo(now()->setTime(23, 30));

    $draw = Draw::factory()->hasParticipants(3)->create(['expires_at' => today()]);
    $participant = $draw->participants->first();

    expect($draw->expired)->toBeFalse()
        ->and(ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json('ends_at'))
        ->toBe(today()->addDay()->toJSON());

    ajaxPost(URL::signedRoute('organizerPanel.changeEmail', ['draw' => $draw, 'participant' => $participant]), ['email' => $participant->email])
        ->assertSuccessful();

    $this->travelTo(today()->addDay());
    expect($draw->fresh()->expired)->toBeTrue();

    // The panel switches to "over" from this answer, even with a browser clock running late
    ajaxPost(URL::signedRoute('organizerPanel.changeEmail', ['draw' => $draw, 'participant' => $participant]), ['email' => $participant->email])
        ->assertForbidden()
        ->assertJson(['expired' => true]);
    ajaxPost(URL::signedRoute('organizerPanel.changeDate', ['draw' => $draw]), ['expires_at' => now()->addDays(5)->format('Y-m-d')])
        ->assertForbidden()
        ->assertJson(['expired' => true]);
    ajaxPost(URL::signedRoute('organizerPanel.changeName', ['draw' => $draw, 'participant' => $participant]), ['name' => 'Someone else'])
        ->assertForbidden()
        ->assertJson(['expired' => true]);
});

test('the targets show on the organizer panel once the event is over, without revealing them', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->expired()->create();

    expect(ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertSuccessful()->json('targets'))
        ->toBe($draw->participants->mapWithKeys(fn ($p): array => [$p->hash => $p->target->name])->all())
        ->and($draw->fresh()->targets_revealed_at)->toBeNull();

    // What a panel left open past the end fetches, without reloading
    expect(ajaxGet(URL::signedRoute('organizerPanel.fetchState', ['draw' => $draw]))->assertSuccessful()->json())
        ->toMatchArray(['expired' => true])
        ->and(ajaxGet(URL::signedRoute('organizerPanel.fetchState', ['draw' => $draw]))->json('targets'))->toHaveCount(3);
});

test('a participant report shows on the organizer panel, and fixing the address clears it', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();

    ajaxPost(URL::signedRoute('dearSanta.report', ['participant' => $participant]), ['reason' => 'not_me'])
        ->assertSuccessful()->assertJson(['report' => 'not_me']);
    ajaxPost(URL::signedRoute('dearSanta.report', ['participant' => $participant]), ['reason' => 'whatever'])
        ->assertStatus(422);

    ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))
        ->assertJsonPath("participants.{$participant->hash}.report", 'not_me');

    // The reported address stays refused in this draw: resent, given to someone else, or re-added after removal
    $reported = $participant->email;
    ajaxPost(URL::signedRoute('organizerPanel.changeEmail', ['draw' => $draw, 'participant' => $participant]), ['email' => mb_strtoupper($reported)])
        ->assertStatus(422)->assertJsonValidationErrors('email');
    ajaxPost(URL::signedRoute('organizerPanel.changeEmail', ['draw' => $draw, 'participant' => $draw->participants->last()]), ['email' => $reported])
        ->assertStatus(422);
    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), ['add' => [['name' => 'Back', 'email' => $reported]]])
        ->assertStatus(422)->assertJsonValidationErrors('add.0.email');

    ajaxPost(URL::signedRoute('organizerPanel.changeEmail', ['draw' => $draw, 'participant' => $participant]), ['email' => 'fixed@example.com'])
        ->assertSuccessful();
    assertNull($participant->fresh()->report);

    // From the link sent to the fixed address
    $report = $participant->fresh()->signedRoute('dearSanta.report');
    ajaxPost($report, ['reason' => 'not_participating'])->assertJson(['report' => 'not_participating']);
    ajaxPost($report, [])->assertJson(['report' => null]);
    assertNull($participant->fresh()->report);
});

test('a participant report is emailed to the organizer, once per reason', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $participant = $draw->participants->last();
    $report = fn (?string $reason) => ajaxPost(URL::signedRoute('dearSanta.report', ['participant' => $participant]), $reason ? ['reason' => $reason] : [])->assertSuccessful();

    $report('not_me');
    // The same again: nothing new to tell
    $report('not_me');
    Notification::assertSentToTimes($draw, ParticipantReported::class, 1);
    // The address to fix, and the panel to fix it
    Notification::assertSentTo($draw, ParticipantReported::class, function (ParticipantReported $notification) use ($draw, $participant): bool {
        $html = (string) $notification->toMail($draw)->render();

        return str_contains($html, e($participant->email)) && str_contains($html, '/org/'.$draw->hash);
    });

    // A cancellation tells nothing, another reason does
    $report(null);
    Notification::assertSentToTimes($draw, ParticipantReported::class, 1);
    $report('not_participating');
    Notification::assertSentToTimes($draw, ParticipantReported::class, 2);
});

test('the organizer taking part cannot report themselves', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    $draw->update(['organizer_email' => $organizer->email]);

    ajaxPost(URL::signedRoute('dearSanta.report', ['participant' => $organizer]), ['reason' => 'not_me'])
        ->assertForbidden();
    assertNull($organizer->fresh()->report);
});

test('opening the panel proves the organizer taking part received their target email', function (bool $takesPart): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    if ($takesPart) {
        $draw->update(['organizer_email' => $organizer->email]);
    }

    ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->assertSuccessful();

    expect($organizer->mail->fresh()->delivery_status === DeliveryStatus::Read)->toBe($takesPart);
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
    $response = ajaxPost($url, ['secret' => $secret], ['X-DRAW-SECRET' => base64_encode(random_bytes(16))]);
    expect($response->isSuccessful())->toBeFalse()
        ->and($draw->fresh()->targets_revealed_at)->toBeNull();

    DrawCrypt::setSecret(base64_decode($secret));
    ajaxPost($url, [], ['X-DRAW-SECRET' => $secret])->assertSuccessful();
    expect($draw->fresh()->targets_revealed_at)->not->toBeNull();
});

test('the organizer cannot go over the participants limit', function (): void {
    config(['app.max_participants' => 4]);
    $draw = Draw::factory()->hasParticipants(4)->create();
    Notification::fake();

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), [
        'add' => [['name' => 'N1', 'email' => 'n1@example.com']],
    ])->assertStatus(422)->assertJsonValidationErrors('participants');

    assertEquals(4, $draw->fresh()->participants->count());
    Notification::assertNothingSent();
});

test('the organizer changing far too many participants is refused without checking each one', function (array $change): void {
    config(['app.max_participants' => 4]);
    $draw = Draw::factory()->hasParticipants(3)->create();

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), $change)
        ->assertStatus(422)
        ->assertJsonPath('errors.participants.0', trans('validation.custom.randomform.participants.max', ['max' => 4, 'email' => config('app.email')]))
        ->assertJsonMissingValidationErrors(['add.0.email', 'remove.0']);
})->with([
    'added' => [['add' => array_fill(0, 5, ['name' => '', 'email' => 'not an email'])]],
    'removed' => [['remove' => array_fill(0, 5, 'unknown')]],
]);

test('a draw over the participants limit can still lose someone', function (): void {
    config(['app.max_participants' => 4]);
    $draw = Draw::factory()->hasParticipants(6)->create();
    Notification::fake();

    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), ['remove' => [$draw->participants->first()->hash]])
        ->assertSuccessful();

    assertEquals(5, $draw->fresh()->participants->count());
});

test('the administrator can raise the participants limit of an existing draw', function (): void {
    config(['app.max_participants' => 4]);
    $draw = Draw::factory()->hasParticipants(4)->create();
    Notification::fake();
    $url = URL::signedRoute('organizerPanel', ['draw' => $draw]).'#'.base64_encode(DrawCrypt::getSecret());

    // The panel greys "add" out at the limit
    expect(ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json('maxParticipants'))->toBe(4);

    $this->artisan('secretsanta:allow-draw-participants', ['url' => $url, 'max' => 3])->assertFailed();
    $this->artisan('secretsanta:allow-draw-participants', ['url' => $url, 'max' => 6])->assertSuccessful();

    expect($draw->fresh()->max_participants)->toBe(6)
        ->and(ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json('maxParticipants'))->toBe(6);
    ajaxPost(URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]), [
        'add' => [['name' => 'N1', 'email' => 'n1@example.com']],
    ])->assertSuccessful();
});

test('the organizer can rename a participant, only their santa is told', function (): void {
    $draw = Draw::factory()->hasParticipants(4)->create();
    Notification::fake();
    $participant = $draw->participants->get(1);
    $oldName = $participant->name;
    $url = URL::signedRoute('organizerPanel.changeName', ['draw' => $draw, 'participant' => $participant]);

    ajaxPost($url, ['name' => '  Bobby  '])->assertSuccessful()->assertJsonPath('participant.name', 'Bobby');

    expect($participant->fresh()->name)->toBe('Bobby');
    Notification::assertSentToTimes($participant->santa, TargetRenamed::class, 1);
    Notification::assertCount(1);
    Notification::assertSentTo($participant->santa, TargetRenamed::class, function (TargetRenamed $notification, array $channels, $santa) use ($oldName): bool {
        $html = $notification->toMail($santa)->render();

        return str_contains((string) $html, e($oldName)) && str_contains((string) $html, 'Bobby');
    });

    // Same name: nothing to tell; a name already taken: refused
    ajaxPost($url, ['name' => 'Bobby'])->assertSuccessful();
    ajaxPost($url, ['name' => $draw->participants->first()->name])->assertStatus(422)->assertJsonValidationErrors('name');
    Notification::assertCount(1);
});

test('renaming the participating organizer keeps the draw organizer name in sync', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    $draw->update(['organizer_name' => $organizer->name, 'organizer_email' => $organizer->email]);
    Notification::fake();

    ajaxPost(URL::signedRoute('organizerPanel.changeName', ['draw' => $draw, 'participant' => $organizer]), ['name' => 'Orga'])->assertSuccessful();

    expect($draw->fresh()->organizer_name)->toBe('Orga');
});

test('the organizer can force a removal that breaks an exclusion, a participant cannot', function (): void {
    $draw = Draw::factory()->hasParticipants(4)->create();
    Notification::fake();
    // A -> B -> C -> D -> A, and A excludes C and D: once B leaves, only an exclusion can be broken
    [$a, $b, $c, $d] = $draw->participants->all();
    foreach ([[$a, $b], [$b, $c], [$c, $d], [$d, $a]] as [$santa, $target]) {
        $target->santa()->associate($santa)->save();
    }

    $a->exclusions()->attach([$c->id, $d->id]);

    ajaxPost(URL::signedRoute('dearSanta.withdraw', ['participant' => $b]))
        ->assertStatus(422)->assertJsonValidationErrors('exclusions');

    $url = URL::signedRoute('organizerPanel.changeParticipants', ['draw' => $draw]);
    ajaxPost($url, ['remove' => [$b->hash]])->assertStatus(422)->assertJsonValidationErrors('exclusions');
    assertEquals(4, $draw->fresh()->participants->count());

    ajaxPost($url, ['remove' => [$b->hash], 'force' => 1])->assertSuccessful();
    expect($draw->fresh()->participants)->toHaveCount(3)
        ->and($a->fresh()->target->is($c))->toBeTrue();
});
