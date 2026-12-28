<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Models\Participant;
use App\Notifications\TargetDrawn;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

// An address was corrected: the links sent there before stop working, whoever got them, and say to open the latest email

beforeEach(fn () => Notification::fake());

// The link to their page in the latest target email this participant got
function receivedLink(Participant $participant): string
{
    $mail = new TargetDrawn()->toMail($participant->fresh());
    $link = $mail->data()['dearSantaLink'];
    // As it is in the text part: with "&amp;" it wouldn't open (the test client would not tell, it decodes it)
    expect(view($mail->view[1], $mail->data())->render())->toContain($link);

    return $link;
}

function correctAddress(Participant $participant, string $email): void
{
    ajaxPost(URL::signedRoute('organizerPanel.changeEmail', ['draw' => $participant->draw, 'participant' => $participant]), ['email' => $email])
        ->assertSuccessful();
}

test('a link the organizer passed on says to open the new one, once the participant gets their own', function (): void {
    $participant = Draw::factory()->hasParticipants(3)->create()->participants()->firstOrFail();
    $first = receivedLink($participant);

    // Nothing reaches the participant: the organizer puts their own address, and passes on the link they get
    correctAddress($participant, 'organizer@example.com');
    $passedOn = receivedLink($participant);
    $this->flushHeaders()->get($passedOn)->assertSuccessful();

    correctAddress($participant, 'participant@example.org');
    foreach ([$first, $passedOn] as $link) {
        $this->flushHeaders()->get($link)->assertGone()
            ->assertSee('<title>'.e(trans('404.replaced.title')).'</title>', false)
            ->assertSee(trans('404.replaced.body'), false);
    }

    $this->get(receivedLink($participant))->assertSuccessful();
});

test('a page opened with a replaced link can do nothing anymore, and says why', function (): void {
    $participant = Draw::factory()->hasParticipants(3)->create()->participants()->firstOrFail();
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn (RoutingRoute $route): bool => $route->parameterNames() === ['participant']);
    expect($routes->map->getName())->toContain('dearSanta.fetch', 'dearSanta.contact', 'dearSanta.broadcastAuth');

    correctAddress($participant, 'fixed@example.com');

    foreach ($routes as $route) {
        // Only the link tells its version: the current one sent along with the request changes nothing
        prepareAjax()->json($route->methods()[0], URL::signedRoute($route->getName(), ['participant' => $participant]), ['v' => $participant->fresh()->link_version])
            ->assertGone()
            ->assertJsonPath('message', trans('404.replaced.body'));
    }
});

test('the email sent again to the same address keeps the link', function (): void {
    $participant = Draw::factory()->hasParticipants(3)->create()->participants()->firstOrFail();
    $link = receivedLink($participant);

    correctAddress($participant, $participant->email);

    expect(receivedLink($participant))->toBe($link);
    $this->get($link)->assertSuccessful();
});

test('an address change waiting for its code goes with the replaced link', function (): void {
    $participant = Draw::factory()->hasParticipants(3)->create()->participants()->firstOrFail();
    ajaxPost(URL::signedRoute('dearSanta.request_email_change', ['participant' => $participant]), ['email' => 'elsewhere@example.com'])->assertSuccessful();

    correctAddress($participant, 'fixed@example.com');

    expect($participant->fresh()->pending_email)->toBeNull();
});

// Their links are those of their panel, which is where they correct it from
test('the organizer correcting their own address keeps their panel and their participant part', function (bool $recorded): void {
    $draw = createServiceDraw(generateParticipants(3));
    if (! $recorded) {
        $draw->forceFill(['organizer_participant_id' => null, 'organizer_participates' => null])->save();
    }

    $panel = receivedLink($draw->organizer);
    $participation = $this->get($panel)->assertSuccessful()->viewData('participantRoutes');

    correctAddress($draw->organizer, 'orga@example.com');

    expect(receivedLink($draw->fresh()->organizer))->toBe($panel);
    ajaxGet($participation['fetchUrl'])->assertSuccessful()->assertJsonPath('email', 'orga@example.com');
})->with(['recorded with the draw' => true, 'a draw from before it was' => false]);

// The organizer's own address was the wrong one: whoever got the link of their panel could do everything they can

function correctOrganizer(Draw $draw, string $email): Draw
{
    test()->artisan('secretsanta:fix-organizer', ['url' => participantLink($draw), 'email' => $email, '--force' => true])->assertSuccessful();

    return $draw->fresh();
}

test('the link of a panel sent to a wrong address says to open the new one', function (bool $takesPart, bool $recorded): void {
    $draw = $takesPart ? createServiceDraw(generateParticipants(3)) : drawInCircle(3, ['organizer_participates' => false]);
    if (! $recorded) {
        $draw->update(['organizer_participant_id' => null]);
        $draw->organizer_participates = null;
        $draw->save();
    }

    $first = $draw->panelUrl();
    openLink($first)->assertSuccessful();

    $second = correctOrganizer($draw, 'wrong.again@example.com')->panelUrl();
    $third = ($draw = correctOrganizer($draw, 'orga@example.com'))->panelUrl();

    foreach ([$first, $second] as $link) {
        $this->flushHeaders()->get($link)->assertGone()->assertSee(trans('404.replaced.body'), false);
    }

    openLink($third)->assertSuccessful()->assertJsonPath('organizerName', $draw->organizer_name);

    // Taking part, a link to their participant page leads there too
    expect($draw->organizer instanceof Participant)->toBe($takesPart);
    if ($takesPart) {
        $this->get($draw->organizer->signedRoute('dearSanta'))->assertRedirect(explode('#', $third)[0]);
    }
})->with([
    'taking part' => [true, true],
    'taking part, in a draw from before the organizer was recorded' => [true, false],
    'not taking part' => [false, true],
]);

test('a panel opened with a replaced link can do nothing anymore, nor can the participant part it holds', function (): void {
    $draw = createServiceDraw(generateParticipants(3));
    $parameters = ['draw' => $draw, 'participant' => $draw->organizer];
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route): bool => array_intersect(['draw', 'participant'], $route->parameterNames()) !== [])
        ->keyBy(fn (RoutingRoute $route): string => $route->getName());
    expect($routes)->toHaveKeys(['organizerPanel.fetch', 'organizerPanel.delete', 'organizerPanel.changeEmail', 'organizerPanel.broadcastAuth', 'dearSanta', 'dearSanta.fetch']);
    // The deletion needs a deadline, the others don't mind
    $links = $routes->map(fn (RoutingRoute $route, string $name): string => URL::temporarySignedRoute($name, 3600, array_intersect_key($parameters, array_flip($route->parameterNames()))));

    correctOrganizer($draw, 'orga@example.com');

    foreach ($links as $name => $link) {
        prepareAjax()->json($routes[$name]->methods()[0], $link)->assertGone()->assertJsonPath('message', trans('404.replaced.body'));
    }
});

test('every link of the new panel works', function (): void {
    $draw = correctOrganizer(createServiceDraw(generateParticipants(3)), 'orga@example.com');

    $page = html_entity_decode($this->get($draw->panelUrl())->assertSuccessful()->getContent()).openLink($draw->panelUrl())->getContent();
    preg_match_all('~https?://[^"]+signature=\w+~', str_replace('\/', '/', $page), $links);

    // Called with each method they take, whatever they answer to an empty request. The one that deletes comes last
    $called = [];
    foreach (collect($links[0])->unique()->sortBy(fn (string $link): bool => str_contains($link, 'expires=')) as $link) {
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if ($route->matches(Request::create($link), includingMethod: false)) {
                $called[] = $route->getName();
                expect(prepareAjax()->json($route->methods()[0], $link)->status())->not->toBeIn([404, 410], $route->getName());
            }
        }
    }

    expect($called)->toContain('organizerPanel.fetch', 'organizerPanel.delete', 'organizerPanel.changeEmail', 'organizerPanel.broadcastAuth', 'dearSanta.fetch')
        ->and($draw->fresh())->toBeNull();
});

test('whoever opened the panel from a wrong address proves nothing about the new one', function (bool $takesPart): void {
    $draw = $takesPart ? createServiceDraw(generateParticipants(3)) : drawInCircle(3, ['organizer_participates' => false]);
    openLink($draw->panelUrl())->assertSuccessful();
    expect($draw->fresh()->organizerReceived())->toBeTrue();

    $draw = correctOrganizer($draw, 'orga@example.com');
    expect($draw->organizerReceived())->toBeFalse();

    openLink($draw->panelUrl())->assertSuccessful();
    expect($draw->fresh()->organizerReceived())->toBeTrue();
})->with(['taking part' => true, 'not taking part' => false]);

test('the email sent again to the organizer at the same address keeps the link of their panel', function (): void {
    $draw = createServiceDraw(generateParticipants(3));
    $link = $draw->panelUrl();

    expect(correctOrganizer($draw, $draw->organizer_email)->panelUrl())->toBe($link);
    openLink($link)->assertSuccessful();
});
