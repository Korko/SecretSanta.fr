<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Events\MailStatusUpdated;
use App\Events\ParticipantUpdated;
use App\Models\Draw;
use App\Models\DrawTracking;
use App\Models\Mail;
use App\Services\ParticipantsEditor;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

// Where the news of a mail goes out: nowhere when there is nobody to tell
function mailChannels(Mail $mail): array
{
    Queue::fake([BroadcastEvent::class]);
    event(new MailStatusUpdated($mail));

    return Queue::pushed(BroadcastEvent::class)->map(fn (BroadcastEvent $job): string => $job->event->broadcastOn()[0]->name)->all();
}

// The participant pages told to refresh, and what the socket carried: they fetch the news through their own link
function refreshedPages(): array
{
    return Event::dispatched(ParticipantUpdated::class)
        ->mapWithKeys(fn (array $arguments): array => [$arguments[0]->broadcastOn()[0]->name => $arguments[0]->broadcastWith()])->all();
}

test('each draw, each participant and each form sent has a channel of its own', function (): void {
    Notification::fake();
    $draws = Draw::factory()->count(2)->hasParticipants(3)->create();
    $trackings = [DrawTracking::start()[0], DrawTracking::start()[0]];

    $channels = $draws->concat($draws->flatMap->participants)->concat($trackings)->map->broadcastChannel();

    expect($channels)->toHaveCount(10)
        ->and($channels->unique())->toHaveCount(10);
});

test('the organizer panel follows the target emails and the recap, on a channel its URL does not give away', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();

    $channel = ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json('channel');

    expect($channel)->not->toContain($draw->hash)
        ->and(mailChannels($draw->participants->first()->mail))->toBe(['private-'.$channel])
        ->and(mailChannels($draw->mail))->toBe(['private-'.$channel]);
});

test('a participant follows their messages and gift ideas, on a channel their URL does not give away', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    writeToSanta($participant, 'Hello');
    giveIdea($participant, $participant->santa, 'A scarf');

    $page = ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->assertJsonMissingPath('draw');
    $channel = $page->json('channel');

    expect($channel)->not->toContain($participant->hash)
        // Neither the santa's, who would learn who writes to them, nor the organizer's
        ->not->toBe($participant->santa->broadcastChannel())
        ->not->toBe($participant->draw->broadcastChannel())
        ->and(mailChannels($participant->dearSantas->sole()->mail))->toBe(['private-'.$channel])
        ->and(mailChannels($participant->sentSuggestions->sole()->mail))->toBe(['private-'.$channel]);
});

test('the sender of a message or of a gift idea only learns that it left', function (DeliveryStatus $status, bool $told): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    writeToSanta($participant, 'Hello');
    giveIdea($participant, $participant->santa, 'A scarf');

    foreach ([$participant->dearSantas->sole()->mail, $participant->sentSuggestions->sole()->mail] as $mail) {
        $mail->delivery_status = $status;
        expect(mailChannels($mail) !== [])->toBe($told);
    }
})->with([
    [DeliveryStatus::Created, true],
    [DeliveryStatus::Sending, true],
    [DeliveryStatus::Sent, true],
    // Whose email arrived, was read or failed would be their santa
    [DeliveryStatus::Received, false],
    [DeliveryStatus::Read, false],
    [DeliveryStatus::Error, false],
    [DeliveryStatus::Delayed, false],
]);

// The news waits in the queue, then reads the mail as it is by then
test('the sender of a message or of a gift idea is not told what happened while the news waited', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    writeToSanta($participant, 'Hello');
    giveIdea($participant, $participant->santa, 'A scarf');

    foreach ([$participant->dearSantas->sole()->mail, $participant->sentSuggestions->sole()->mail] as $mail) {
        $mail->markAsSending();
        $mail->markAsSent();
        $news = new MailStatusUpdated($mail);
        $this->travel(1)->minutes();
        $mail->markAsError('5.1.1');

        expect(unserialize(serialize($news))->broadcastWith())->toBe(['id' => $mail->id, 'delivery_status' => DeliveryStatus::Sent]);
    }
});

test('nobody is told about a gift idea once its sender left the draw', function (): void {
    Notification::fake();
    $sender = Draw::factory()->hasParticipants(4)->create()->participants->first();
    giveIdea($sender, $sender->santa, 'A scarf');
    $mail = $sender->sentSuggestions->sole()->mail;

    $sender->delete();

    expect(mailChannels($mail->fresh()))->toBe([]);
});

test('a message or a gift idea refreshes the pages of its sender and of the santa it is for', function (): void {
    Notification::fake();
    [$sender, , $santa, $recipient] = drawInCircle(4)->participants;

    Event::fake([ParticipantUpdated::class]);
    writeToSanta($sender, 'Hello');
    expect(refreshedPages())->toEqual(['private-'.$sender->broadcastChannel() => [], 'private-'.$recipient->broadcastChannel() => []]);

    // For the fourth one, whom the third one gives to
    Event::fake([ParticipantUpdated::class]);
    giveIdea($sender, $recipient, 'A scarf');
    expect(refreshedPages())->toEqual(['private-'.$sender->broadcastChannel() => [], 'private-'.$santa->broadcastChannel() => []])
        ->and(ajaxGet(URL::signedRoute('dearSanta.fetchState', ['participant' => $santa]))->json('receivedSuggestions.0.mail_body'))->toBe('A scarf')
        ->and(ajaxGet(URL::signedRoute('dearSanta.fetchState', ['participant' => $sender]))->json('suggestions'))->toHaveCount(1);
});

test('the page of a santa is refreshed when their target leaves or is replaced', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$santa, $participant, $target] = $draw->participants;

    Event::fake([ParticipantUpdated::class]);
    new ParticipantsEditor($draw)->apply([$participant], []);
    expect(refreshedPages())->toBe(['private-'.$santa->broadcastChannel() => []]);

    Event::fake([ParticipantUpdated::class]);
    new ParticipantsEditor($draw)->replace($target, 'Someone else', 'else@example.com');
    expect(refreshedPages())->toBe(['private-'.$santa->broadcastChannel() => []]);
});

test('channels are private, authorized only through the signed links and only for their own channel', function (): void {
    Notification::fake();
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'key',
        'broadcasting.connections.reverb.secret' => 'secret',
        'broadcasting.connections.reverb.app_id' => 'app',
    ]);
    Broadcast::purge('reverb');

    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();

    $sign = fn (string $channel): string => 'key:'.hash_hmac('sha256', '1234.5678:private-'.$channel, 'secret');

    // Whatever channel is asked for, the link only signs its own
    ajaxPost(URL::signedRoute('organizerPanel.broadcastAuth', ['draw' => $draw]), ['socket_id' => '1234.5678', 'channel_name' => 'private-'.$participant->broadcastChannel()])
        ->assertOk()->assertJsonPath('auth', $sign($draw->broadcastChannel()));
    ajaxPost(URL::signedRoute('dearSanta.broadcastAuth', ['participant' => $participant]), ['socket_id' => '1234.5678'])
        ->assertOk()->assertJsonPath('auth', $sign($participant->broadcastChannel()));

    // Nor another one slipped into what gets signed
    ajaxPost(URL::signedRoute('dearSanta.broadcastAuth', ['participant' => $participant]), ['socket_id' => '1234.5678:private-'.$draw->broadcastChannel()])
        ->assertStatus(422);

    // No signature, no channel; nor through Laravel's default endpoint
    ajaxPost(route('dearSanta.broadcastAuth', ['participant' => $participant]), ['socket_id' => '1234.5678'])->assertForbidden();
    ajaxPost(route('organizerPanel.broadcastAuth', ['draw' => $draw]), ['socket_id' => '1234.5678'])->assertForbidden();
    ajaxPost('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-'.$participant->broadcastChannel()])->assertForbidden();
});

// Reverb compares the host of the page (its Origin header) with these patterns
it('only lets the pages of the site open a websocket', function (string $host, bool $allowed): void {
    $server = $_SERVER;
    $_SERVER = [...$server, 'APP_URL' => 'https://example.fr', 'APP_DOMAIN_FR' => 'example.fr', 'APP_DOMAIN_EN' => 'example.com'];
    try {
        $config = require config_path('reverb.php');
    } finally {
        $_SERVER = $server;
    }

    expect(Str::is($config['apps']['apps'][0]['allowed_origins'], $host))->toBe($allowed);
})->with([
    'the site' => ['example.fr', true],
    'a subdomain' => ['www.example.fr', true],
    'the domain of another language' => ['example.com', true],
    'another site' => ['example.org', false],
    'a name that ends the same' => ['not-example.fr', false],
    'no page' => ['', false],
]);
