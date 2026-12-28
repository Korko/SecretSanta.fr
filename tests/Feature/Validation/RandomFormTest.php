<?php

declare(strict_types=1);

use App\Models\Draw;
use Illuminate\Support\Facades\Notification;

// The rules of the home form, one at a time: the rest of the form is valid (drawForm)

// Three participants, the first one changed
function firstParticipant(array $changes): array
{
    return ['participants' => [
        [...['name' => 'Alice', 'email' => 'alice@example.com'], ...$changes],
        ['name' => 'Bob', 'email' => 'bob@example.com'],
        ['name' => 'Carol', 'email' => 'carol@example.com'],
    ]];
}

it('says everything an empty form lacks', function (): void {
    ajaxPost('/')->assertStatus(422)->assertJsonPath('errors', [
        'organizer.name' => [trans('validation.custom.randomform.organizer.name.required')],
        'organizer.email' => [trans('validation.custom.randomform.participant.email.required')],
        'participants' => [trans('validation.required', ['attribute' => 'participants'])],
        'title' => [trans('validation.custom.randomform.title.required')],
        'content-email' => [trans('validation.custom.randomform.content.required')],
        'data-expiration' => [trans('validation.custom.randomform.expiration.required')],
    ]);
});

it('refuses the form, only for what is wrong and says why', function (array $changes, array $errors): void {
    Notification::fake();
    $this->travelTo('2026-12-01 18:30');

    $response = ajaxPost('/', drawForm(['data-expiration' => '2026-12-24', ...$changes]))->assertStatus(422);

    // The page shows the first reason of each field
    expect(array_map(fn (array $reasons): string => $reasons[0], $response->json('errors')))
        ->toBe(array_map(fn (string $error): string => trans('validation.custom.randomform.'.$error), $errors))
        ->and(Draw::query()->count())->toBe(0);
    Notification::assertNothingSent();
})->with([
    'two participants' => [
        ['participants' => array_slice(firstParticipant([])['participants'], 0, 2)],
        ['participants' => 'participants.length'],
    ],
    'a participant without a name' => [firstParticipant(['name' => ' ']), ['participants.0.name' => 'participant.name.required']],
    'a participant without an address' => [firstParticipant(['email' => '']), ['participants.0.email' => 'participant.email.required']],
    'a malformed address' => [firstParticipant(['email' => 'alice@gmail,com']), ['participants.0.email' => 'participant.email.format']],
    // Both are pointed out
    'two participants of the same name' => [
        firstParticipant(['name' => 'Carol ']),
        ['participants.0.name' => 'participant.name.distinct', 'participants.2.name' => 'participant.name.distinct'],
    ],
    'an organizer without a name' => [
        ['participant-organizer' => null, 'organizer' => ['name' => '', 'email' => 'orga@example.com']],
        ['organizer.name' => 'organizer.name.required'],
    ],
    'an organizer without an address' => [
        ['participant-organizer' => null, 'organizer' => ['name' => 'Orga', 'email' => '']],
        ['organizer.email' => 'participant.email.required'],
    ],
    'a malformed address of the organizer' => [
        ['participant-organizer' => null, 'organizer' => ['name' => 'Orga', 'email' => 'orga']],
        ['organizer.email' => 'participant.email.format'],
    ],
    'no title' => [['title' => ' '], ['title' => 'title.required']],
    'no message' => [['content-email' => ''], ['content-email' => 'content.required']],
    'a message that does not name the target' => [['content-email' => 'Hello {SANTA}'], ['content-email' => 'content.contains_text']],
    'no date' => [['data-expiration' => ''], ['data-expiration' => 'expiration.required']],
    'a date written another way' => [['data-expiration' => '24/12/2026'], ['data-expiration' => 'expiration.format']],
    'today' => [['data-expiration' => '2026-12-01'], ['data-expiration' => 'expiration.min']],
    'in more than a year' => [['data-expiration' => '2027-12-02'], ['data-expiration' => 'expiration.max']],
    'a place over 255 characters' => [['data-location' => str_repeat('é', 256)], ['data-location' => 'location.max']],
    'a budget in words' => [['data-budget' => 'vingt'], ['data-budget' => 'budget.format']],
    'a negative budget' => [['data-budget' => '-1'], ['data-budget' => 'budget.format']],
    'a budget over 100 000 euros' => [['data-budget' => '100000.01'], ['data-budget' => 'budget.max']],
]);

it('accepts the form up to its limits', function (array $changes): void {
    Notification::fake();
    $this->travelTo('2026-12-01 18:30');

    ajaxPost('/', drawForm(['data-expiration' => '2026-12-24', ...$changes]))->assertSuccessful();

    expect(Draw::query()->count())->toBe(1);
})->with([
    'tomorrow' => [['data-expiration' => '2026-12-02']],
    'in a year' => [['data-expiration' => '2027-12-01']],
    'the longest texts' => [[
        'title' => str_repeat('é', 255),
        'content-email' => '{TARGET}'.str_repeat('é', 9992),
        'data-location' => str_repeat('é', 255),
        ...firstParticipant(['name' => str_repeat('é', 255)]),
    ]],
    'the highest budget' => [['data-budget' => '100000']],
    'no budget to spend' => [['data-budget' => '0']],
    // Hidden, but still there: left empty when the organizer takes part
    'the organizer taking part, their own fields empty' => [['organizer' => ['name' => '', 'email' => '']]],
    'participants sharing an address' => [firstParticipant(['email' => 'bob@example.com'])],
]);

// Too long a text, or someone who is not listed: it has no words of its own for them, so only the field is checked
it('refuses what the page does not check itself', function (array $changes, string $field): void {
    $response = ajaxPost('/', drawForm($changes))->assertStatus(422);

    expect(array_keys($response->json('errors')))->toBe([$field])
        ->and(Draw::query()->count())->toBe(0);
})->with([
    'a name over 255 characters' => [firstParticipant(['name' => str_repeat('é', 256)]), 'participants.0.name'],
    "an organizer's name over 255 characters" => [['participant-organizer' => null, 'organizer' => ['name' => str_repeat('é', 256), 'email' => 'orga@example.com']], 'organizer.name'],
    'a title over 255 characters' => [['title' => str_repeat('é', 256)], 'title'],
    'a message over 10 000 characters' => [['content-email' => '{TARGET}'.str_repeat('é', 9993)], 'content-email'],
    'the exclusion of someone unknown' => [firstParticipant(['exclusions' => ['1', '3']]), 'participants.0.exclusions.1'],
    'an exclusion by name' => [firstParticipant(['exclusions' => ['Bob']]), 'participants.0.exclusions.0'],
    'something else than participants' => [['participants' => 'Alice, Bob, Carol'], 'participants'],
]);
