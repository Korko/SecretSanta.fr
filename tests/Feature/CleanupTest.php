<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Models\ParticipantLimit;
use App\Services\ParticipantsEditor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

it('deletes everything about a draw', function (): void {
    Notification::fake();
    [, $code] = ParticipantLimit::generate(80);
    ajaxPost('/', drawForm(['limit' => $code, 'participants' => generateParticipants(4)]))->assertSuccessful();
    $draw = Draw::query()->sole();
    [$writer, $recipient, , $leaving] = $draw->participants;
    writeToSanta($writer, 'What size are you?');
    giveIdea($writer, $recipient, 'A scarf');
    // Their exclusions leave a single target to each one
    new ParticipantsEditor($draw, ignoreExclusions: true)->withdraw($leaving);

    $rows = fn (): array => collect(['draws', 'participants', 'exclusions', 'dear_santas', 'gift_suggestions', 'mails', 'draw_trackings', 'participant_limits'])
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])->all();
    expect($rows())->each->toBeGreaterThan(0);

    $this->travelTo($draw->expires_at->addMonths(2));
    $this->artisan('model:prune')->assertSuccessful();

    expect($rows())->each->toBe(0);
});

it('keeps the data one month after the event, until the announced day', function (string $event, string $deletion): void {
    $this->travelTo($event.' 10:00:00');
    $draw = Draw::factory()->create(['expires_at' => $event]);

    // What the organizer reads
    expect($draw->deleted_at->toDateString())->toBe($deletion);

    $this->travelTo(CarbonImmutable::parse($deletion)->subSecond());
    $this->artisan('model:prune')->assertSuccessful();
    expect($draw->fresh())->not->toBeNull();

    $this->travelTo($deletion);
    $this->artisan('model:prune')->assertSuccessful();
    expect($draw->fresh())->toBeNull();
})->with([
    ['2026-12-24', '2027-01-24'],
    ['2027-02-28', '2027-03-28'],
    // The next month is shorter: its last day, not the first ones of the one after
    ['2027-01-31', '2027-02-28'],
    ['2027-01-29', '2027-02-28'],
    ['2026-10-31', '2026-11-30'],
]);

it('forgets an administrator link after a year', function (): void {
    ParticipantLimit::generate(80);

    $this->travelTo(now()->addYear());
    $this->artisan('model:prune')->assertSuccessful();
    expect(ParticipantLimit::query()->count())->toBe(1);

    $this->travel(1)->seconds();
    $this->artisan('model:prune')->assertSuccessful();
    expect(ParticipantLimit::query()->count())->toBe(0);
});
