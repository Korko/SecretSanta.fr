<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Notifications\GiftSuggestion;
use App\Notifications\TargetMessages;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

// What the participant page shows besides the messages: their target, the event and the gift ideas

it('gives the participant page their target and the event', function (): void {
    Notification::fake();
    App::setLocale('fr');
    [$participant, $target] = drawInCircle(3, [
        'mail_title' => 'Noël chez {target}, {SANTA}',
        'expires_at' => now()->addDays(10)->startOfDay(),
        'location' => 'Chez Martin',
        'budget' => '15',
    ])->participants;

    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))
        ->assertSuccessful()
        ->assertJsonPath('target', $target->name)
        ->assertJsonPath('title', "Noël chez {$target->name}, {$participant->name}")
        ->assertJsonPath('event', ['expires_at' => now()->addDays(10)->toDateString(), 'location' => 'Chez Martin', 'budget' => "15\u{A0}€"]);
});

it('leaves the location and the budget out when not given', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create(['location' => null, 'budget' => null]);

    expect(ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $draw->participants->first()]))->json('event'))
        ->toMatchArray(['location' => null, 'budget' => null]);
});

it('names the event without the participant keywords for the organizer', function (string $title, string $expected): void {
    expect(Draw::factory()->make(['mail_title' => $title])->title())->toBe($expected);
})->with([
    'at the end, with what separated them' => ['Noël chez Martin, {SANTA} - {TARGET}', 'Noël chez Martin'],
    'at the start' => ['{SANTA} : Noël chez Martin', 'Noël chez Martin'],
    'in the middle, without a double space' => ['Noël {TARGET} chez Martin', 'Noël chez Martin'],
    'whatever their case' => ['Noël chez Martin {santa}{Target}', 'Noël chez Martin'],
    'none' => ['Noël chez Martin !', 'Noël chez Martin !'],
]);

it('gives the organizer panel that name', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create(['mail_title' => 'Noël chez Martin, {SANTA}']);

    expect(ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json('title'))->toBe('Noël chez Martin');
});

it('never tells the santa who gave a gift idea', function (): void {
    Notification::fake();
    [$sender, , $santa, $recipient] = drawInCircle(4)->participants;

    giveIdea($sender, $recipient, 'A board game');

    foreach (mailParts(Notification::sent($santa, GiftSuggestion::class)->sole()->toMail($santa)) as $part) {
        expect($part)->toContain('A board game')
            ->not->toContain($sender->name)
            ->not->toContain($sender->email);
    }

    // Nothing more than the idea itself, on the page and in the recap
    expect(array_keys(ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $santa]))->json('receivedSuggestions.0')))->toBe(['id', 'mail_body', 'created_at'])
        ->and(array_keys(TargetMessages::viewData($santa)['giftSuggestions'][0]))->toBe(['date', 'content']);
});
