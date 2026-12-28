<?php

declare(strict_types=1);

use App\Enums\TrackingState;
use App\Events\DrawTrackingUpdated;
use App\Jobs\SolveDraw;
use App\Models\Draw;
use App\Models\DrawTracking;
use App\Models\Participant;
use App\Models\ParticipantLimit;
use App\Notifications\TargetDrawn;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

it('answers at once and solves the draw in a job', function (): void {
    Bus::fake();

    $response = ajaxPost('/', drawForm())
        ->assertStatus(202)
        ->assertJsonPath('tracking.state', 'pending')
        ->assertJsonStructure(['tracking' => ['id', 'token', 'secret', 'channel', 'authUrl']]);

    // Nothing saved before the job: the form is only in its (encrypted) payload
    expect(Draw::query()->count())->toBe(0)
        ->and(Participant::query()->count())->toBe(0)
        ->and(DrawTracking::query()->sole()->uuid)->toBe($response->json('tracking.id'))
        ->and(DrawTracking::query()->sole()->token_hash)->not->toBe($response->json('tracking.token'));

    Bus::assertDispatched(SolveDraw::class);
});

it('keeps the form out of the job payload in clear', function (): void {
    config(['queue.default' => 'database']);

    $participants = generateParticipants(3, false);
    $participants[0]['email'] = 'hidden.santa@example.com';
    ajaxPost('/', drawForm(['title' => 'Secret title', 'participants' => $participants]))->assertStatus(202);

    $payload = (string) DB::table('jobs')->value('payload');
    expect($payload)->toContain('SolveDraw')->not->toContain('Secret title')->not->toContain('hidden.santa');
});

it('gives the browser the secret of its draw, even made by a worker', function (): void {
    config(['queue.default' => 'database']);
    $tracking = ajaxPost('/', drawForm(['title' => 'Christmas at home']))->assertStatus(202)->assertJsonPath('tracking.state', 'pending')->json('tracking');

    // Until then it waits encrypted, like the form
    expect(DB::table('jobs')->value('payload'))->toContain('SolveDraw')->not->toContain($tracking['secret']);

    Artisan::call('queue:work', ['connection' => 'database', '--once' => true]);

    DrawCrypt::setSecret(base64_decode((string) $tracking['secret']));
    expect(Draw::query()->sole()->mail_title)->toBe('Christmas at home');
});

it('gives the participants in the form order once drawn', function (): void {
    Notification::fake();
    $participants = generateParticipants(4);

    $response = ajaxPost('/', drawForm(['participants' => $participants]))
        ->assertStatus(202)
        ->assertJsonPath('tracking.state', 'drawn');

    $names = Participant::all()->pluck('name', 'hash');
    expect(array_map(fn (string $hash): string => $names[$hash], $response->json('tracking.participants')))->toBe(array_column($participants, 'name'))
        ->and(DrawTracking::query()->sole()->draw_id)->toBe(Draw::query()->sole()->id);
});

it('keeps nothing but the failed tracking without a solution', function (array $participants): void {
    Notification::fake();

    ajaxPost('/', drawForm(['participants' => $participants]))
        ->assertStatus(202)
        ->assertJsonPath('tracking.state', 'failed')
        ->assertJsonPath('tracking.reason', 'no_solution');

    expect(Draw::query()->count())->toBe(0)
        ->and(Participant::query()->count())->toBe(0)
        ->and(DB::table('exclusions')->count())->toBe(0)
        ->and(DrawTracking::query()->sole()->state)->toBe(TrackingState::Failed);

    Notification::assertNothingSent();
})->with('invalid participants list');

it('does not make a second draw when the job runs again', function (): void {
    Notification::fake();
    Bus::fake();

    ajaxPost('/', drawForm())->assertStatus(202);
    $job = Bus::dispatched(SolveDraw::class)->first();

    $job->handle();
    $job->handle();

    expect(Draw::query()->count())->toBe(1);
    Notification::assertSentTimes(TargetDrawn::class, 3);
});

it('fails the tracking once the job is out of tries', function (): void {
    Bus::fake();

    ajaxPost('/', drawForm())->assertStatus(202);
    Bus::dispatched(SolveDraw::class)->first()->failed(new RuntimeException('Database down'));

    expect(DrawTracking::query()->sole())
        ->state->toBe(TrackingState::Failed)
        ->failure_reason->toBe(DrawTracking::REASON_ERROR);
});

it('keeps a draw already made when its job fails afterwards', function (): void {
    Notification::fake();
    Bus::fake();

    ajaxPost('/', drawForm())->assertStatus(202);
    $job = Bus::dispatched(SolveDraw::class)->first();

    $job->handle();
    $job->failed(new RuntimeException('Killed before its end'));

    expect(DrawTracking::query()->sole())
        ->state->toBe(TrackingState::Drawn)
        ->failure_reason->toBeNull();
});

it('undoes the draw, emails included, when its administrator link is gone in the meantime', function (Closure $meanwhile): void {
    Bus::fake([SolveDraw::class]);
    [$id, $code] = ParticipantLimit::generate(6);
    ajaxPost('/', drawForm(['limit' => $code]))->assertStatus(202);

    $meanwhile(ParticipantLimit::query()->findOrFail($id));
    Bus::dispatched(SolveDraw::class)->sole()->handle();

    expect(DrawTracking::query()->sole())
        ->state->toBe(TrackingState::Failed)
        ->failure_reason->toBe(DrawTracking::REASON_LIMIT)
        ->and(Participant::query()->count())->toBe(0)
        ->and(resolve(Mailer::class)->getSymfonyTransport()->messages())->toBeEmpty();
})->with([
    'used by another draw' => fn (ParticipantLimit $limit): bool => $limit->consume(Draw::factory()->create()),
    'revoked' => fn (ParticipantLimit $limit): ?bool => $limit->delete(),
]);

it('makes no draw once its tracking is gone: nobody waits for it anymore', function (): void {
    Bus::fake();
    ajaxPost('/', drawForm())->assertStatus(202);
    $job = Bus::dispatched(SolveDraw::class)->sole();

    // Pruned, the queue having been stopped for a day
    DrawTracking::query()->delete();
    $job->handle();
    $job->failed();

    expect(Draw::query()->count())->toBe(0);
});

it('only tells whether the draw went through without the token', function (): void {
    Notification::fake();

    $tracking = ajaxPost('/', drawForm())->json('tracking');

    ajaxGet('/tracking/'.$tracking['id'])->assertExactJson(['state' => 'drawn']);
    ajaxGet('/tracking/'.$tracking['id'], ['X-TRACKING-TOKEN' => 'wrong'])->assertExactJson(['state' => 'drawn']);
    ajaxGet('/tracking/'.$tracking['id'], ['X-TRACKING-TOKEN' => $tracking['token']])
        ->assertJsonPath('state', 'drawn')
        ->assertJsonPath('participants', $tracking['participants']);

    // Not by its id
    ajaxGet('/tracking/'.DrawTracking::query()->sole()->id)->assertNotFound();
});

it('broadcasts the end of the draw, made or not, on a private channel its UUID does not give away', function (array $exclusions, array $details): void {
    Notification::fake();
    Event::fake([DrawTrackingUpdated::class]);
    $participants = generateParticipants(3, false);
    $participants[0]['exclusions'] = $exclusions;

    $tracking = ajaxPost('/', drawForm(['participants' => $participants]))->assertStatus(202)->json('tracking');

    $event = Event::dispatched(DrawTrackingUpdated::class)->sole()[0];
    expect($event->broadcastOn()[0]->name)->toBe('private-'.$tracking['channel'])->not->toContain($tracking['id'])
        ->and($event->broadcastWith())->toMatchArray($details);
})->with([
    'made' => [[], ['state' => 'drawn']],
    'without a solution' => [[1, 2], ['state' => 'failed', 'reason' => 'no_solution']],
]);

it('authorizes the private channel with the token only', function (): void {
    Notification::fake();
    Bus::fake();
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'key', 'broadcasting.connections.reverb.secret' => 'secret', 'broadcasting.connections.reverb.app_id' => 'app']);

    $tracking = ajaxPost('/', drawForm())->json('tracking');

    ajaxPost($tracking['authUrl'], ['socket_id' => '1.2'])->assertForbidden();
    ajaxPost($tracking['authUrl'], ['socket_id' => '1.2'], ['X-TRACKING-TOKEN' => 'wrong'])->assertForbidden();

    // Whatever channel is asked for, the token only signs its own
    ajaxPost($tracking['authUrl'], ['socket_id' => '1.2', 'channel_name' => 'private-tracking.other'], ['X-TRACKING-TOKEN' => $tracking['token']])
        ->assertSuccessful()
        ->assertJsonPath('auth', 'key:'.hash_hmac('sha256', '1.2:private-'.$tracking['channel'], 'secret'));
});

it('prunes the trackings left without a draw after a day', function (): void {
    [$old] = DrawTracking::start();
    [$drawn] = DrawTracking::start();
    $drawn->draw()->associate(createServiceDraw(generateParticipants(3)));
    $drawn->save();

    $this->travel(23)->hours();
    [$recent] = DrawTracking::start();
    $this->artisan('model:prune', ['--model' => DrawTracking::class])->assertSuccessful();
    expect(DrawTracking::query()->orderBy('id')->pluck('id')->all())->toBe([$old->id, $drawn->id, $recent->id]);

    $this->travel(2)->hours();
    $this->artisan('model:prune', ['--model' => DrawTracking::class])->assertSuccessful();
    expect(DrawTracking::query()->orderBy('id')->pluck('id')->all())->toBe([$drawn->id, $recent->id]);
});
