<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Notifications\TargetDrawn;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

// "Le jour J": the place and the budget per gift, both optional, encrypted like the rest of the draw (see RequestTest)

it('keeps the location and the budget given with the draw', function (): void {
    Notification::fake();

    ajaxPost('/', drawForm(['data-location' => '  Chez Mamie  ', 'data-budget' => '20']))->assertSuccessful();

    expect(Draw::query()->sole()->only(['location', 'budget']))->toBe(['location' => 'Chez Mamie', 'budget' => '20']);
});

it('accepts a draw without location nor budget', function (): void {
    Notification::fake();

    ajaxPost('/', drawForm(['data-location' => '', 'data-budget' => '']))->assertSuccessful();

    expect(Draw::query()->sole()->only(['location', 'budget']))->toBe(['location' => null, 'budget' => null]);
});

it('shows the date, the location and the budget in the draw email', function (): void {
    Notification::fake();
    App::setLocale('fr');
    $participant = Draw::factory()->hasParticipants(3)->create(['expires_at' => '2026-12-24', 'location' => "Chez l'oncle", 'budget' => '20'])->participants->first();

    foreach (mailParts(new TargetDrawn()->toMail($participant)) as $part) {
        expect($part)->toContain('jeudi 24 décembre 2026')
            ->toContain(trans('emails.event.location'))->toContain("Chez l'oncle")
            ->toContain(trans('emails.event.budget'))->toContain("20\u{A0}€");
    }
});

it('leaves the location and the budget out of the draw email when not given', function (): void {
    Notification::fake();
    App::setLocale('fr');
    $participant = Draw::factory()->hasParticipants(3)->create(['location' => null, 'budget' => null])->participants->first();

    foreach (mailParts(new TargetDrawn()->toMail($participant)) as $part) {
        expect($part)->toContain(trans('emails.event.heading'))
            ->not->toContain(trans('emails.event.location'))
            ->not->toContain(trans('emails.event.budget'));
    }
});

it('writes the budget in euros, the cents only when there are some', function (string $budget, string $locale, string $expected): void {
    Notification::fake();
    App::setLocale($locale);
    $participant = Draw::factory()->hasParticipants(3)->create(['budget' => $budget])->participants->first();

    expect(ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->json('event.budget'))->toBe($expected);
})->with([
    ['15', 'fr', "15\u{A0}€"],
    ['15.5', 'fr', "15,50\u{A0}€"],
    ['0', 'fr', "0\u{A0}€"],
    ['15.5', 'en', '€15.50'],
]);

test('the organizer can change the location or the budget, an empty one goes', function (): void {
    $draw = Draw::factory()->create(['location' => 'Chez Mamie', 'budget' => '20']);
    $change = fn (array $fields) => ajaxPost(URL::signedRoute('organizerPanel.changeEventDetails', ['draw' => $draw]), $fields)->assertSuccessful();

    // Only the field sent changes
    $change(['location' => '  Au bureau  '])->assertExactJson(['location' => 'Au bureau', 'budget' => '20']);
    $change(['budget' => '15.50'])->assertExactJson(['location' => 'Au bureau', 'budget' => '15.50']);
    $change(['location' => ''])->assertExactJson(['location' => null, 'budget' => '15.50']);
    expect($draw->fresh()->only(['location', 'budget']))->toBe(['location' => null, 'budget' => '15.50']);

    $change(['budget' => ''])->assertExactJson(['location' => null, 'budget' => null]);
});

test('the organizer cannot set such a location or budget', function (array $change, string $error): void {
    $draw = Draw::factory()->create(['location' => 'Chez Mamie', 'budget' => '20']);

    ajaxPost(URL::signedRoute('organizerPanel.changeEventDetails', ['draw' => $draw]), $change)
        ->assertStatus(422)->assertJsonValidationErrors([array_key_first($change) => trans('validation.custom.randomform.'.$error)]);

    expect($draw->fresh()->only(['location', 'budget']))->toBe(['location' => 'Chez Mamie', 'budget' => '20']);
})->with([
    'a location over 255 characters' => [['location' => str_repeat('a', 256)], 'location.max'],
    'a budget in words' => [['budget' => 'beaucoup'], 'budget.format'],
    'a negative budget' => [['budget' => '-1'], 'budget.format'],
    'a budget over 100 000 euros' => [['budget' => '100000.01'], 'budget.max'],
]);
