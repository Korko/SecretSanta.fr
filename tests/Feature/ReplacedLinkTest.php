<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Models\Participant;
use App\Notifications\TargetDrawn;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

// The organizer corrects a participant's address: the links sent before stop working, whoever got them, and say to
// open the latest email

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
