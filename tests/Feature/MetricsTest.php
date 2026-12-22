<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Models\Participant;
use App\Services\ParticipantsEditor;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use STS\Metrics\Facades\Metrics;

// The statistics of the site, kept in InfluxDB: what it is used for, never by whom nor what they wrote

// The only count of a test: its name, then all it says, the pseudonyms (8 hexadecimal digits) as a #
function counted(): array
{
    $metric = collect(Metrics::getMetrics())->sole();

    return [$metric->getName(), ...preg_replace('/^[0-9a-f]{8}$/', '#', array_map(strval(...), [...$metric->getTags(), ...$metric->getExtra()]))];
}

it('counts a new draw and how many take part', function (): void {
    Notification::fake();

    ajaxPost('/', drawForm(['participants' => generateParticipants(4)]))->assertSuccessful();

    expect(counted())->toBe(['new_draw', 'draw' => '#', 'participants' => '4']);
});

it('counts a draw without a solution', function (): void {
    $participants = generateParticipants(3, false);
    $participants[0]['exclusions'] = ['1', '2'];

    ajaxPost('/', drawForm(['participants' => $participants]))->assertSuccessful();

    expect(counted())->toBe(['solver_failed', 'participants' => '3']);
});

it('counts what a participant does', function (string $route, ?Closure $fields, array $expected): void {
    Notification::fake();
    $participant = drawInCircle(4)->participants->first();

    ajaxPost(URL::signedRoute('dearSanta.'.$route, ['participant' => $participant]), $fields instanceof Closure ? $fields($participant) : [])->assertSuccessful();

    expect(counted())->toBe($expected);
})->with([
    'a message to their santa' => ['contact', fn (): array => ['content' => 'What size are you?'], ['dearSanta', 'draw' => '#', 'participant' => '#']],
    'a gift idea' => [
        'suggest', fn (Participant $participant): array => ['recipient' => $participant->draw->participants->last()->hash, 'content' => 'A board game'],
        ['gift_suggestion', 'draw' => '#', 'participant' => '#'],
    ],
    'what their target wrote, sent again' => ['resend_target', null, ['resend_target_messages', 'draw' => '#', 'participant' => '#']],
    'the code asked for another address' => ['request_email_change', fn (): array => ['email' => 'new@example.com'], ['email_change_requested', 'draw' => '#', 'participant' => '#']],
    'their address changed' => [
        'change_email', fn (Participant $participant): array => ['code' => $participant->requestEmailChange('new@example.com')],
        ['change_email', 'draw' => '#', 'participant' => '#', 'by' => 'participant'],
    ],
    'a report' => ['report', fn (): array => ['reason' => 'not_me'], ['report_not_me', 'draw' => '#', 'participant' => '#']],
    'a report taken back' => ['report', null, ['report_cancelled', 'draw' => '#', 'participant' => '#']],
    'their withdrawal' => ['withdraw', null, ['withdraw', 'draw' => '#', 'participant' => '#', 'by' => 'participant']],
]);

it('counts what the organizer does', function (string $route, ?Closure $fields, array $expected): void {
    Notification::fake();
    $draw = drawInCircle(5);
    [$participant, $gone] = $draw->participants;
    new ParticipantsEditor($draw)->withdraw($gone);

    ajaxPost(URL::signedRoute('organizerPanel.'.$route, ['draw' => $draw, 'participant' => $participant]), $fields instanceof Closure ? $fields($participant, $gone) : [])->assertSuccessful();

    expect(counted())->toBe($expected);
})->with([
    'an email sent again' => ['changeEmail', fn (Participant $participant): array => ['email' => $participant->email], ['resend_email', 'draw' => '#', 'participant' => '#', 'by' => 'organizer']],
    'an address changed' => ['changeEmail', fn (): array => ['email' => 'new@example.com'], ['change_email', 'draw' => '#', 'participant' => '#']],
    'a name changed' => ['changeName', fn (): array => ['name' => 'Zoé'], ['change_name', 'draw' => '#', 'participant' => '#']],
    'participants added and removed' => [
        'changeParticipants',
        fn (Participant $participant): array => ['remove' => [$participant->hash], 'add' => [['name' => 'Zoé', 'email' => 'zoe@example.com'], ['name' => 'Yann', 'email' => 'yann@example.com']]],
        ['participants_changed', 'draw' => '#', 'added' => '2', 'removed' => '1'],
    ],
    'someone brought back' => [
        'restore', fn (Participant $participant, Participant $gone): array => ['participant' => $gone->hash, 'email' => $gone->email],
        ['restore', 'draw' => '#', 'participant' => '#'],
    ],
    'the targets revealed' => ['revealTargets', null, ['targets_revealed', 'draw' => '#']],
]);

it('counts what the organizer takes with them, or deletes', function (Closure $call, string $name): void {
    Notification::fake();

    $call(drawInCircle(4, ['targets_revealed_at' => now()]))->assertSuccessful();

    expect(counted())->toBe([$name, 'draw' => '#']);
})->with([
    'the participants' => [fn (Draw $draw): TestResponse => ajaxGet(URL::signedRoute('organizerPanel.csvInit', ['draw' => $draw])), 'csv_initial_download'],
    'the participants with their targets' => [fn (Draw $draw): TestResponse => ajaxGet(URL::signedRoute('organizerPanel.csvFinal', ['draw' => $draw])), 'csv_final_download'],
    'the draw' => [fn (Draw $draw): TestResponse => ajaxDelete(URL::temporarySignedRoute('organizerPanel.delete', 3600, ['draw' => $draw])), 'delete'],
]);
