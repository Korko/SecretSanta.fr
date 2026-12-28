<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Notifications\GiftSuggestion;
use App\Notifications\TargetMessages;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

// What the participant page shows, and the links it uses. What each one does: see RequestDearSantaTest

it('gives the participant page what it shows of them, their target and the event', function (): void {
    Notification::fake();
    App::setLocale('fr');
    $this->travelTo('2026-12-01');
    [$participant, $target] = drawInCircle(3, [
        'mail_title' => 'Noël chez {target}, {SANTA}',
        'organizer_name' => 'Camille',
        'expires_at' => '2026-12-24',
        'location' => 'Chez Martin',
        'budget' => '15',
    ])->participants;

    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))
        ->assertSuccessful()
        ->assertJsonPath('participant', ['hash' => $participant->hash, 'name' => $participant->name])
        ->assertJsonPath('email', $participant->email)
        ->assertJsonPath('organizer', 'Camille')
        ->assertJsonPath('target', $target->name)
        ->assertJsonPath('title', "Noël chez {$target->name}, {$participant->name}")
        ->assertJsonPath('event', ['expires_at' => '2026-12-24', 'location' => 'Chez Martin', 'budget' => "15\u{A0}€"])
        // When the organizer gets to see every target: once the day is over, in France
        ->assertJsonPath('ends_at', '2026-12-24T23:00:00.000000Z');
});

it('shows what was written, and when, on opening the page and whenever there is news', function (string $route): void {
    Notification::fake();
    $this->travelTo('2026-12-01 18:30');
    [$participant, $target, $other] = drawInCircle(4)->participants;
    writeToSanta($target, 'What size are you?');
    giveIdea($other, $target, 'A board game');
    writeToSanta($participant, 'I love blue');
    giveIdea($participant, $other, 'A scarf');

    $message = $participant->dearSantas()->sole()->mail->id;
    $idea = $participant->sentSuggestions()->sole()->mail->id;
    ajaxGet(URL::signedRoute($route, ['participant' => $participant]))
        ->assertSuccessful()
        // Nothing about their delivery: that is for who wrote them to see
        ->assertJsonPath('targetMessages', [['id' => $target->dearSantas()->sole()->id, 'mail_body' => 'What size are you?', 'created_at' => '2026-12-01T17:30:00.000000Z']])
        ->assertJsonPath('receivedSuggestions', [['id' => $target->receivedSuggestions()->sole()->mail->id, 'mail_body' => 'A board game', 'created_at' => '2026-12-01T17:30:00.000000Z']])
        // Theirs, by the email the page follows
        ->assertJsonPath("emails.{$message}.mail_body", 'I love blue')
        ->assertJsonPath("suggestions.{$idea}.mail_body", 'A scarf')
        ->assertJsonPath("suggestions.{$idea}.recipient", $other->name);
})->with(['on opening it' => 'dearSanta.fetch', 'on news' => 'dearSanta.fetchState']);

// The page offers to send them the recap again once that is 5 minutes old
it('tells the page when their target last wrote', function (): void {
    Notification::fake();
    [$participant, $target] = drawInCircle(3)->participants;
    $last = fn (): ?string => ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->json()['targetDearSantaLastUpdate'];
    expect($last())->toBeNull();

    $this->travelTo('2026-12-01 18:30');
    writeToSanta($target, 'What size are you?');
    $this->travelTo('2026-12-02 09:05');
    writeToSanta($target, 'And your shoes?');

    expect($last())->toBe('2026-12-02T08:05:00.000000Z');
});

it('gives the page a working link for each thing it does', function (): void {
    Notification::fake();
    [$participant, $target, $other] = drawInCircle(4)->participants;
    writeToSanta($target, 'What size are you?');

    $links = $this->get(URL::signedRoute('dearSanta', ['participant' => $participant]))->assertSuccessful()->viewData('routes');

    // Each answer tells that the link did its own job
    $page = ajaxGet($links['fetchUrl'])->assertJsonPath('participant.hash', $participant->hash);
    ajaxGet($links['fetchStateUrl'])->assertJsonCount(1, 'targetMessages');
    ajaxPost($page->json('resendTargetEmailsUrl'))->assertExactJson(['message' => trans('message.sent')]);
    ajaxPost($links['contactUrl'], ['content' => 'I love blue'])->assertJsonPath('email.mail_body', 'I love blue');
    ajaxPost($links['suggestUrl'], ['recipient' => $other->hash, 'content' => 'A scarf'])->assertJsonPath('suggestion.recipient', $other->name);
    ajaxPost($links['reportUrl'], ['reason' => 'not_me'])->assertJsonPath('report', 'not_me');
    ajaxPost($links['requestEmailChangeUrl'], ['email' => 'new@example.com'])->assertJsonPath('pendingEmail', 'new@example.com');
    ajaxPost($links['changeEmailUrl'], ['code' => 'not it'])->assertJsonValidationErrors(['code' => trans('dearsanta.email.wrong_code')]);
    ajaxPost($links['broadcastAuthUrl'], ['socket_id' => 'not one'])->assertJsonValidationErrors('socket_id');
    ajaxPost($links['withdrawUrl'])->assertJsonPath('message', trans('dearsanta.withdraw.done', ['organizer' => $participant->draw->organizer_name]));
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

    // Nothing more than the idea itself in the recap, as on their page (see above)
    expect(array_keys(TargetMessages::viewData($santa)['giftSuggestions'][0]))->toBe(['date', 'content']);
});
