<?php

declare(strict_types=1);

use App\Facades\DrawCrypt;
use App\Models\Draw;
use App\Models\GiftSuggestion as GiftSuggestionModel;
use App\Notifications\GiftSuggestion;
use App\Notifications\TargetDrawn;
use App\Services\DrawFormHandler;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function organizerPanelUrl(Draw $draw): string
{
    return URL::signedRoute('organizerPanel', ['draw' => $draw->hash]);
}

// The links given to the panel by its page, which are not in what it fetches
function panelLinks(Draw $draw): array
{
    $page = test()->get(organizerPanelUrl($draw))->assertSuccessful()->getContent();
    expect(preg_match("/\['routes'\] = ({.*?});/", $page, $routes))->toBe(1);

    return json_decode($routes[1], true, flags: JSON_THROW_ON_ERROR);
}

// What the panel shows, and the links it uses. What each one does: see RequestOrganizerTest

test('the panel shows the draw, who takes part and who left', function (): void {
    Notification::fake();
    config(['app.email' => 'admin@example.com', 'app.max_participants' => 30]);
    $this->travelTo('2026-12-01 18:30');
    $draw = drawInCircle(4, ['expires_at' => '2026-12-24', 'location' => 'Chez Martin', 'budget' => '15']);
    [$participant, $gone] = $draw->participants;
    withdraw($gone);

    ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))
        ->assertSuccessful()
        ->assertJsonPath('drawn_at', '2026-12-01T17:30:00.000000Z')
        ->assertJsonPath('expires_at', '2026-12-24')
        ->assertJsonPath('ends_at', '2026-12-24T23:00:00.000000Z')
        ->assertJsonPath('deleted_at', '2027-01-24')
        ->assertJsonPath('location', 'Chez Martin')
        ->assertJsonPath('budget', '15')
        ->assertJsonPath('maxParticipants', 30)
        ->assertJsonPath('contact', 'admin@example.com')
        ->assertJsonPath('finalCsvAvailable', true)
        ->assertJsonCount(3, 'participants')
        ->assertJson(['participants' => [$participant->hash => ['hash' => $participant->hash, 'name' => $participant->name, 'email' => $participant->email]]])
        ->assertJsonPath('withdrawn', [['hash' => $gone->hash, 'name' => $gone->name, 'email' => $gone->email, 'withdrawn_at' => '2026-12-01T17:30:00.000000Z']]);
});

test('the panel has a working link for each thing it does', function (): void {
    Notification::fake();
    $draw = drawInCircle(5);
    [$participant, $gone, $removed] = $draw->participants;
    withdraw($gone);

    $links = panelLinks($draw);
    $panel = ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json();
    $nextMonth = now()->addMonth()->toDateString();

    // Each answer tells that the link did its own job
    ajaxGet($links['fetchStateUrl'])->assertJsonPath("participants.{$participant->hash}.mail.delivery_status", 'created');
    ajaxPost($panel['changeNameUrls'][$participant->hash], ['name' => 'Zoé'])->assertJsonPath('participant.name', 'Zoé');
    ajaxPost($panel['changeEmailUrls'][$participant->hash], ['email' => 'zoe@example.com'])->assertJsonPath('message', trans('organizer.up_and_sent'));
    ajaxPost($links['changeDateUrl'], ['expires_at' => $nextMonth])->assertJsonPath('expires_at', $nextMonth);
    ajaxPost($links['changeEventDetailsUrl'], ['location' => 'Chez Martin'])->assertJsonPath('location', 'Chez Martin');
    ajaxPost($links['restoreUrl'], ['participant' => $gone->hash, 'email' => $gone->email])->assertJsonCount(5, 'participants');
    ajaxPost($links['changeParticipantsUrl'], ['remove' => [$removed->hash]])->assertJsonCount(4, 'participants');
    ajaxPost($panel['channelAuthUrl'], ['socket_id' => 'not one'])->assertJsonValidationErrors('socket_id');
    // Nobody has exclusions: the second list only has the targets there
    expect(array_column(csvRows(ajaxGet($links['csvInitUrl'])->getContent()), 2))->toBe(['', '', '', '']);
    ajaxPost($links['revealTargetsUrl'])->assertJsonCount(4, 'targets');
    expect(array_column(csvRows(ajaxGet($links['csvFinalUrl'])->getContent()), 2))->toHaveCount(4)->not->toContain('');
    ajaxDelete($links['deleteUrl'])->assertJsonPath('message', trans('organizer.deleted'));
});

test('the link to delete the draw stops working after an hour', function (): void {
    $this->freezeSecond();
    $draw = Draw::factory()->create();
    $link = panelLinks($draw)['deleteUrl'];

    $this->travel(3601)->seconds();
    ajaxDelete($link)->assertForbidden()->assertJsonPath('message', trans('error.signature'));
    expect($draw->fresh())->not->toBeNull();

    $this->travel(-2)->seconds();
    ajaxDelete($link)->assertSuccessful();
    expect($draw->fresh())->toBeNull();
});

// The panel is read at the same address, by a link which never expires, and a signature doesn't cover the method
test('only a link with a deadline, as the site signed it, deletes the draw', function (Closure $link, array $data = []): void {
    $draw = Draw::factory()->create();

    prepareAjax()->json('DELETE', $link($draw), $data)->assertForbidden();
    expect($draw->fresh())->not->toBeNull();
})->with([
    'not the one which reads the panel' => [fn (Draw $draw): string => URL::signedRoute('organizerPanel.fetch', ['draw' => $draw])],
    'nor with a deadline added to it' => [fn (Draw $draw): string => URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]).'&expires='.now()->addHour()->timestamp],
    'nor with a deadline sent along' => [fn (Draw $draw): string => URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]), ['expires' => now()->addHour()->timestamp]],
    'nor the one which deletes, its deadline put off' => [fn (Draw $draw): string => preg_replace('/expires=\d+/', 'expires='.now()->addDay()->timestamp, panelLinks($draw)['deleteUrl'])],
]);

// Taking part, the organizer has a single page: their panel, with their participant part in it

test("the organizer's participant link leads to their panel, the other participants stay on their page", function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    [$organizer, $other] = $draw->participants;

    // Their earlier emails have this link: the browser keeps the #secret through the redirect
    $this->get(URL::signedRoute('dearSanta', ['participant' => $organizer->hash]))->assertRedirect(organizerPanelUrl($draw));
    $this->get(URL::signedRoute('dearSanta', ['participant' => $other->hash]))->assertOk()->assertViewIs('dearSanta');
});

test('the panel of a participating organizer holds their participant page', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $organizer = $draw->organizer;

    $routes = $this->get(organizerPanelUrl($draw))->assertOk()->viewData('participantRoutes');
    expect($routes['hash'])->toBe($organizer->hash);

    // With its own signed routes: the participant part loads and works from the panel
    ajaxGet($routes['fetchUrl'])->assertSuccessful()
        ->assertJsonPath('participant.hash', $organizer->hash)
        ->assertJsonPath('isOrganizer', true);
    ajaxPost($routes['contactUrl'], ['content' => 'Un pull ?'])->assertSuccessful();
    expect($organizer->dearSantas()->count())->toBe(1);
});

test('the panel holds no participant page for an organizer who does not take part, nor once the event is over', function (): void {
    Notification::fake();
    $notTakingPart = (new DrawFormHandler)
        ->withOrganizer(['name' => 'Orga', 'email' => 'orga@example.com'])
        ->withParticipants(generateParticipants(3))
        ->withExpiration(date('Y-m-d', strtotime('+2 days')))
        ->withTitle('test mail {SANTA} => {TARGET} title')
        ->withBody('test mail {SANTA} => {TARGET} body')
        ->save();
    expect($this->get(organizerPanelUrl($notTakingPart))->assertOk()->viewData('participantRoutes'))->toBeNull();

    // Like the participant pages, which stop working then
    $ended = createServiceDraw(generateParticipants(3));
    $this->travelTo($ended->ends_at);
    expect($this->get(organizerPanelUrl($ended))->assertOk()->viewData('participantRoutes'))->toBeNull();
});

test('the emails give the organizer a single link, to their panel', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    [$organizer, $other] = $draw->participants;
    $panel = organizerPanelUrl($draw).'#'.base64_encode(DrawCrypt::getSecret());

    // Their target email: the link to write to their santa is the panel, the organizer block doesn't repeat it
    $mail = new TargetDrawn()->toMail($organizer);
    $text = view($mail->view[1], $mail->data())->render();
    expect(mb_substr_count($text, $panel))->toBe(1)
        ->and($text)->not->toContain('/dearSanta/')
        ->toContain(trans('emails.organizer.panel_same_page'))
        ->and((string) $mail->render())->not->toContain('/dearSanta/');

    // The other participants keep their own page
    expect(new TargetDrawn()->toMail($other)->data()['dearSantaLink'])->toContain('/dearSanta/'.$other->hash);

    // A gift idea for the organizer's target
    $suggestion = new GiftSuggestionModel(['mail_body' => 'Un livre']);
    $suggestion->sender()->associate($other);
    $suggestion->recipient()->associate($organizer->target);
    $suggestion->save();
    expect(new GiftSuggestion($suggestion)->toMail($organizer)->data()['dearSantaLink'])->toBe($panel);
});

test('the link in the emails of the organizer opens their panel', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));

    expect($draw->organizer->pageUrl())->toBe($draw->panelUrl());
    openLink($draw->panelUrl())->assertSuccessful()->assertJsonPath('draw', $draw->hash)->assertJsonPath('participants.'.$draw->organizer->hash.'.name', $draw->organizer->name);
});
