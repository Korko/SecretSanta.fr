<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Notifications\OrganizerRecap;
use App\Notifications\TargetDrawn;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('the draw form edits participants, imports a CSV and suggests email fixes', function (): void {
    $page = visit('/')
        ->assertCount('.participant', 3)
        ->click('#randomForm button[type=submit]')
        ->assertPresent('[dusk=participant2] .is-invalid')
        ->click('.participant-add')
        ->assertCount('.participant', 4)
        ->click('.participant-remove >> nth=-1')
        ->wait(1.5)
        ->assertCount('.participant', 3);

    // ISO-8859-15 file, the 2nd participant excludes the 1st
    $page->click('.participants-import')
        ->attach('#uploadCsv input[type=file]', __DIR__.'/latin15.csv')
        ->click('button:has-text("'.trans('form.csv.import').'") >> nth=-1')
        ->assertSeeIn('.ts[role=status]', trans('form.csv.importSuccess'))
        ->assertValue('[name="participants[0][name]"]', 'Zoé')
        ->assertValue('[name="participants[1][name]"]', 'Cœur')
        // An imported exclusion keeps the file's direction: one way
        ->assertSeeIn('[dusk=participant1] .exclusion-tag-oneway', 'Zoé')
        ->assertCount('[dusk=participant0] .exclusion-tag', 0);

    // A typed one applies both ways: shown and sent in the other row too
    $page->click('[dusk=participant2] .multiselect')
        ->click('[dusk=participant2] .multiselect__element >> nth=0')
        ->assertCount('[dusk=participant2] select option', 1)
        ->assertSeeIn('[dusk=participant0] .exclusion-tag-derived', 'Max')
        ->assertCount('[dusk=participant0] select option', 1);

    // One way only: the other row neither shows it nor sends it any more
    $page->click('[dusk=participant2] .exclusion-tag-direction')
        ->assertCount('[dusk=participant2] .exclusion-tag-oneway', 1)
        ->assertCount('[dusk=participant2] select option', 1)
        ->assertCount('[dusk=participant0] .exclusion-tag-derived', 0)
        ->assertCount('[dusk=participant0] select option', 0);

    // Then the other direction added in the other row: one way too, each row shows its own
    $page->click('[dusk=participant0] .multiselect')
        ->click('[dusk=participant0] .multiselect__element:has-text("Max")')
        ->assertCount('[dusk=participant0] .exclusion-tag-oneway', 1)
        ->assertCount('[dusk=participant2] .exclusion-tag-oneway', 1)
        ->assertCount('[dusk=participant0] select option', 1);

    $page->type('[name="participants[0][email]"]', 'zoe@gmial.com')
        ->click('.email-suggest a')
        ->assertValue('[name="participants[0][email]"]', 'zoe@gmail.com')
        ->assertNotPresent('.email-suggest')
        ->assertNoJavaScriptErrors();
});

test('a CSV with a single participant still leaves three rows to fill', function (): void {
    visit('/')
        ->click('.participants-import')
        ->attach('#uploadCsv input[type=file]', __DIR__.'/one-participant.csv')
        ->click('button:has-text("'.trans('form.csv.import').'") >> nth=-1')
        ->assertSeeIn('.ts[role=status]', trans('form.csv.importSuccess'))
        ->assertValue('[name="participants[0][name]"]', 'Ana')
        ->assertCount('.participant', 3)
        ->assertNoJavaScriptErrors();
});

test('the {SANTA} and {TARGET} chips insert the keyword in the message', function (): void {
    $page = visit('/');

    $page->type('#mailContent', 'Salut  !')
        // At the cursor, between the two spaces
        ->script("const t = document.querySelector('#mailContent'); t.focus(); t.setSelectionRange(6, 6);");
    $page->click('.chip--santa')
        ->assertValue('#mailContent', 'Salut {SANTA} !')
        ->click('.chip--target')
        ->assertNoJavaScriptErrors();
    expect($page->script("document.querySelector('#mailContent').value"))->toContain('{TARGET}');
});

test('the event name of the top of the page fills the form', function (): void {
    visit('/')
        ->type('#hero-title', 'Noël chez Martin')
        ->assertValue('[name=title]', 'Noël chez Martin')
        ->assertNoJavaScriptErrors();
});

test('the mail content textarea autosizes and the organizer toggle shows their fields', function (): void {
    $page = visit('/');
    $before = $page->script("document.querySelector('#mailContent').offsetHeight");
    $page->type('#mailContent', str_repeat("a\n", 15));
    expect($page->script("document.querySelector('#mailContent').offsetHeight"))->toBeGreaterThan($before);

    $page->assertNotPresent('[name="organizer[name]"]')
        ->click('.organizer-participates');
    $page->assertPresent('[name="organizer[name]"]')->assertNoJavaScriptErrors();
});

function submitDraw($page, array $names, string $title = 'Noel'): void
{
    foreach ($names as $i => $name) {
        $page->type("[name=\"participants[$i][name]\"]", ucfirst($name))
            ->type("[name=\"participants[$i][email]\"]", "$name@example.com");
    }

    $page->type('[name=title]', $title)
        ->type('#mailContent', 'Salut {SANTA}, offre a {TARGET}')
        ->type('[name=data-expiration]', now()->addDays(5)->format('Y-m-d'))
        ->click('#randomForm button[type=submit]')
        ->assertVisible('#success-wrapper');
}

test('a non participating organizer gets a separate recap', function (): void {
    Notification::fake();
    $page = visit('/');
    $page->click('.organizer-participates');
    $page->type('[name="organizer[name]"]', 'Orga')->type('[name="organizer[email]"]', 'orga@example.com');
    submitDraw($page, ['gus', 'hugo', 'ines']);

    Notification::assertSentTimes(OrganizerRecap::class, 1);
    Notification::assertCount(4);
});

test('an organizer who mistyped their address corrects it from the browser that made the draw, until they open their panel', function (): void {
    Notification::fake();
    $page = visit('/');
    $page->click('.organizer-participates');
    $page->type('[name="organizer[name]"]', 'Orga')->type('[name="organizer[email]"]', 'someone.else@example.net');
    submitDraw($page, ['gus', 'hugo', 'ines']);
    $draw = Draw::query()->sole();
    $wrong = $draw->panelUrl();

    // The address shows once the form is sent. The link of a participant isn't asked for in this browser
    $page->assertSeeIn('.organizer-address', 'someone.else@example.net')
        ->click('.organizer-address a')
        ->assertPathIs('/fix')
        ->assertNotPresent('#url')
        ->click('button[type=submit]')
        ->assertSeeIn('.invalid-tooltip', trans('validation.custom.fixOrganizer.email.required'))
        ->type('#email', 'orga@example.com')
        ->click('button[type=submit]')
        ->assertSeeIn('[role=dialog]', trans('common.notify.fixed_organizer'))
        ->click('.k-dlg-ok')
        ->assertNotPresent('[role=dialog]');
    expect($draw->fresh()->organizer_email)->toBe('orga@example.com');

    // For another draw, the usual form, link included. This one is still known after a reload
    $page->click('.other-draw')
        ->assertPresent('#url')
        ->refresh()
        ->assertNotPresent('#url');

    // The link sent to the wrong address leads nowhere, and leaves this browser its way to correct
    $page->navigate($wrong)->assertSee(trans('404.replaced.title'))
        ->navigate('/fix')->assertNotPresent('#url');

    // With their panel, the organizer changes it there: the browser has nothing left to keep
    $kept = 'Object.values(localStorage).join().includes("'.base64_encode(DrawCrypt::getSecret()).'")';
    expect($page->script($kept))->toBeTrue();
    $page->navigate($draw->fresh()->panelUrl())->assertSee('Gus');
    expect($page->script($kept))->toBeFalse();
    $page->navigate('/fix')->assertPresent('#url')->assertNoJavaScriptErrors();
});

test('from another browser, the organizer corrects their address with the link of a participant, for later', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    // The form only takes the link of a site, not the one of the local server
    URL::useOrigin('https://secretsanta.fr');
    $link = participantLink($draw);
    URL::useOrigin(null);

    visit('/fix')->type('#url', $link)
        ->type('#email', $corrected = $draw->organizer_email.'x')
        ->click('button[type=submit]')
        ->assertSeeIn('[role=dialog]', trans('common.notify.fix_requested'))
        ->assertSeeIn('[role=dialog]', strtr(trans('message.fixOrganizerLater', ['email' => $corrected, 'minutes' => 30]), ['**' => '']))
        ->assertNoJavaScriptErrors();
    expect($draw->fresh()->pending_organizer_email)->toBe($corrected);
});

test('the browser only keeps a draw that was made, until its event', function (): void {
    Notification::fake();
    $keeps = 'Object.keys(localStorage).includes("madeDraw")';

    // Nobody can draw anyone: the form is shown again, nothing was made
    $page = visit('/')
        ->click('.participants-import')
        ->attach('#uploadCsv input[type=file]', __DIR__.'/no-solution.csv')
        ->click('button:has-text("'.trans('form.csv.import').'") >> nth=-1')
        ->type('[name=title]', 'Noel')
        ->type('#mailContent', 'Salut {SANTA}, offre a {TARGET}')
        ->type('[name=data-expiration]', now()->addDays(5)->format('Y-m-d'))
        ->click('#randomForm button[type=submit]')
        ->assertSeeIn('[role=dialog]', trans('form.k.failed.no_solution'))
        ->assertNotPresent('.organizer-address');
    expect($page->script($keeps))->toBeFalse();

    $made = fn (string $until): string => "localStorage.setItem('madeDraw', JSON.stringify({ id: '1', token: '2', secret: '3', at: Date.now(), until: '{$until}' }))";
    // Whatever the time zone of the browser
    $page->script($made(today()->addDay()->toDateString()));
    $page->navigate('/fix')->assertNotPresent('#url');
    $page->script($made(today()->subDays(2)->toDateString()));
    $page->refresh()->assertPresent('#url')->assertNoJavaScriptErrors();
    expect($page->script($keeps))->toBeFalse();
});

test('the full flow: draw, dearSanta report, organizer panel with their participant part', function (): void {
    Notification::fake();
    submitDraw(visit('/'), ['alice', 'bob', 'chloe']);

    // A participating organizer only gets their target email (with the organizer block)
    Notification::assertSentTimes(OrganizerRecap::class, 0);
    Notification::assertSentTimes(TargetDrawn::class, 3);

    $draw = Draw::query()->latest('id')->firstOrFail();
    [$alice, $bob] = $draw->participants;
    $secret = '#'.base64_encode(DrawCrypt::getSecret());
    $dearSanta = URL::signedRoute('dearSanta', ['participant' => $bob->hash]).$secret;
    $aliceDearSanta = URL::signedRoute('dearSanta', ['participant' => $alice->hash]).$secret;

    $santa = visit($dearSanta)
        ->assertSeeIn('.targets-revealed', trans('pages.participant.secret.secret'))
        ->click('.santa-compose button[type=submit]')
        ->assertPresent('textarea.is-invalid')
        ->assertPresent('.no-email')
        ->type('#mailContent', 'Une écharpe ?')
        ->click('.santa-compose button[type=submit]')
        ->assertSeeIn('.email', 'Une écharpe ?')
        ->assertMissing('.no-email')
        // A wrong recipient reports (withdrawing asks for their own name, see below)
        ->click('.report-open')
        ->click('.report-not-me')
        ->assertPresent('.report-sent')
        ->assertNoJavaScriptErrors();
    $santa->refresh()->assertPresent('.report-sent');

    // Bob's address is now refused: only the other failed one can be sent again. Both bounced as unknown
    $draw->participants->take(-2)->each(fn ($p) => $p->mail->forceFill(['delivery_status' => 'error', 'error_code' => '5.1.1'])->save());

    // Alice organizes and takes part: a single page, her panel, holds her participant part too (her
    // participant link from earlier emails leads there), in its own tab. Nothing there she can't use as the organizer
    $org = visit($aliceDearSanta)
        ->assertPathBeginsWith('/org/')
        ->click('.organizer-participation-tab')
        ->assertPresent('#panel-participation #mailContent')
        ->assertNotPresent('#panel-participation .targets-revealed')
        ->assertNotPresent('#panel-participation .email-change')
        ->assertNotPresent('#panel-participation .report')
        ->type('#mailContent', 'Des chaussettes ?')
        ->click('#panel-participation .santa-compose button[type=submit]')
        ->assertSeeIn('#panel-participation .email', 'Des chaussettes ?')
        ->click('#tab-organization')
        ->assertSee('Alice')
        // To deal with: the report, the bounce with its reason
        ->assertCount('.pg-table .pg-status--warn', 1)
        ->assertSeeIn('.pg-table .pg-status--warn', trans('organizer.report.not_me'))
        // Bob's report comes before his bounce: only Chloe shows the failure
        ->assertCount('.pg-table .pg-status--err', 1)
        ->assertSeeIn('.todo-error', trans('common.email.bounce.address'));
    $org->click('.pg-table tr.participant-row >> nth=2 >> .participant-actions')
        ->click('.pg-table tr.participant-row >> nth=2 >> .participant-resend')
        // Sent again: no more failure for the one retried
        ->assertCount('.pg-table .pg-status--err', 0);
    Notification::assertSentTimes(TargetDrawn::class, 4);

    // Email fix: an invalid address isn't sent, a valid one is
    $org->click('.pg-table tr.participant-row >> nth=0 >> .participant-actions')
        ->click('.pg-table tr.participant-row >> nth=0 >> .participant-fix')
        ->type('[role=dialog] input', 'pas-un-email')
        ->click('.k-dlg-ok')
        ->assertPresent('[role=dialog]')
        ->type('[role=dialog] input', 'alice2@example.com')
        ->click('.k-dlg-ok')
        ->assertNotPresent('[role=dialog]')
        ->assertSee('alice2@example.com');

    // Event date, location, budget: saved together
    $date = now()->addDays(40)->format('Y-m-d');
    $org->type('#expires_at', $date)
        ->type('#event_location', 'Chez Alice')
        ->click('.day-save')
        ->assertSeeIn('.pg-meta', 'Chez Alice');
    expect($draw->fresh())->expires_at->format('Y-m-d')->toBe($date)->location->toBe('Chez Alice');

    // Add one, then two added and one removed at once
    $org->click('button.participant-add')
        // How long ago the targets were drawn, in the browser's own words
        ->assertSeeIn('[role=dialog]', 'aujourd')
        ->type('[role=dialog] input >> nth=0', 'Dan')
        ->type('[role=dialog] input >> nth=1', 'dan@example.com')
        ->click('.k-dlg-ok')
        ->assertSee('Dan')
        ->click('.pq .k-dlg-ok')
        ->assertSeeIn('.received-count', '/ 4');
    $org->click('.multi-toggle');
    foreach (['eve', 'fred'] as $name) {
        $org->click('button.participant-add')
            ->type('[role=dialog] input >> nth=0', ucfirst($name))
            ->type('[role=dialog] input >> nth=1', "$name@example.com")
            ->click('.k-dlg-ok');
    }

    $org->click('.pg-table tr:has(.participant-name:text-is("Dan")) .participant-actions')
        ->click('.pg-table tr:has(.participant-name:text-is("Dan")) .participant-remove')
        ->assertCount('.pg-table tr.pending-add', 2)
        ->assertCount('.pg-table tr.pending-remove', 1)
        ->click('.multi-validate')
        ->click('.k-dlg-ok')
        ->assertSee('Fred')
        ->click('.pq .k-dlg-ok')
        ->assertCount('.pg-table tr.participant-row', 5)
        ->assertDontSee('Dan');

    // Reveal, final CSV, participants see it
    $org->assertNotPresent('.pg-table td.target:not(:has(.pg-secret))')
        ->click('.reveal-open')
        // Permanent: needs the confirmation word
        ->assertButtonDisabled('.k-dlg-ok')
        ->type('.k-dlg-word', 'oui')
        ->assertButtonDisabled('.k-dlg-ok')
        ->type('.k-dlg-word', trans('pages.reveal.word'))
        ->click('.k-dlg-ok')
        ->assertCount('.pg-table td.target:not(:has(.pg-secret))', 5)
        ->assertButtonEnabled('.csv-final');
    visit($dearSanta)->assertSeeIn('.targets-revealed', trans('pages.participant.secret.revealed'));

    // Purge needs the confirmation word
    $org->click('.purge-open')
        ->type('.k-dlg-word', 'nope')
        ->assertButtonDisabled('.k-dlg-ok')
        ->type('.k-dlg-word', trans('pages.purge.word'))
        ->click('.k-dlg-ok')
        ->assertPresent('.pq--success[role=dialog]')
        ->assertNoJavaScriptErrors();
});

test('a panel left open for more than an hour says that nothing was deleted', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $page = visit(URL::signedRoute('organizerPanel', ['draw' => $draw->hash]).'#'.base64_encode(DrawCrypt::getSecret()))
        ->click('.purge-open')
        ->type('.k-dlg-word', trans('pages.purge.word'));

    // The link it deletes with has expired
    $this->travel(61)->minutes();
    $page->click('.k-dlg-ok')
        ->assertSeeIn('.pq--error[role=dialog]', trans('error.signature'));
    expect($draw->fresh())->not->toBeNull();
});

test('withdrawing takes typing your own name, and the organizer can bring them back', function (): void {
    Notification::fake();
    // No exclusions: nothing keeps them from leaving
    $draw = createServiceDraw(generateParticipants(4, withExclusions: false));
    $participant = $draw->participants->last();
    $secret = '#'.base64_encode(DrawCrypt::getSecret());

    $page = visit(URL::signedRoute('dearSanta', ['participant' => $participant->hash]).$secret)
        ->click('.report-open')
        ->click('.withdraw')
        ->assertSeeIn('[role=dialog]', $participant->name);

    // Another word doesn't do
    $page->type('.k-dlg-word', trans('pages.withdraw.ok'))
        ->assertButtonDisabled('.k-dlg-ok');
    expect($participant->fresh()->withdrawn_at)->toBeNull();

    $page->type('.k-dlg-word', $participant->name)
        ->click('.k-dlg-ok')
        ->assertPresent('.pq--success[role=dialog]')
        ->assertNoJavaScriptErrors();
    expect($participant->fresh()->withdrawn_at)->not->toBeNull();

    // Someone else had got the email: the organizer brings them back, at the right address
    visit(URL::signedRoute('organizerPanel', ['draw' => $draw->hash]).$secret)
        ->assertCount('.pg-table tr.participant-row', 3)
        ->assertSeeIn('.withdrawn-participant', $participant->name)
        ->click('.withdrawn-participant .participant-restore')
        ->type('[role=dialog] input', 'right@example.com')
        ->click('.k-dlg-ok')
        ->assertNotPresent('.withdrawn-participant')
        ->assertCount('.pg-table tr.participant-row', 4)
        ->assertNoJavaScriptErrors();
    expect($participant->fresh())->withdrawn_at->toBeNull()->email->toBe('right@example.com');
});

test('static pages and the fix form', function (): void {
    visit(['/faq', '/legal'])->assertNoJavaScriptErrors();

    // Nothing covers the footer: its links get the clicks
    foreach (['/', '/faq'] as $url) {
        expect(visit($url)->script("(() => { const a = document.querySelector('footer a'); a.scrollIntoView({ behavior: 'instant' }); const r = a.getBoundingClientRect(); return a.contains(document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2)); })()"))->toBeTrue();
    }

    visit('/faq')->click('#question0')->assertVisible('#answer0')->assertNoJavaScriptErrors();
    visit('/nope')->assertPresent('h1.e404__titre')->assertPresent('.polaroid img')->assertNoJavaScriptErrors();
    visit('/fix')->click('button[type=submit]')->assertPresent('.is-invalid')->assertNoJavaScriptErrors();
    // The link of an address corrected once: the form lets it through, up to the server
    visit('/fix')->type('#url', 'https://secretsanta.fr/dearSanta/abcde?v=1&signature=0123456789abcdef#c2VjcmV0c2VjcmV0c2VjcmU=')
        ->type('#email', 'orga@example.com')
        ->click('button[type=submit]')
        ->assertSee(trans('error.fixOrganizer.drawNotFoundOrExpired'));
});

test('a participant whose address was corrected is told to use their latest link, on a page already open too', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    $participant = $draw->participants->last();
    // Long enough ago for their page to offer sending it again
    $this->travelTo(now()->subHour(), fn () => $participant->target->dearSantas()->create(['mail_body' => 'Un pull ?']));
    $replaced = $participant->pageUrl();
    $open = visit($replaced)->assertPresent('#mailContent');

    // The organizer knows before correcting. Their own link is their panel, which stays
    $panel = visit($draw->panelUrl())
        ->click('.pg-table tr.participant-row >> nth=0 >> .participant-actions')
        ->click('.pg-table tr.participant-row >> nth=0 >> .participant-fix')
        ->assertDontSeeIn('[role=dialog]', trans('pages.fix.link'))
        ->click('.k-dlg-cancel');
    $panel->click('.pg-table tr.participant-row >> nth=2 >> .participant-actions')
        ->click('.pg-table tr.participant-row >> nth=2 >> .participant-fix')
        ->assertSeeIn('[role=dialog]', trans('pages.fix.link'))
        ->type('[role=dialog] input', 'right@example.com')
        ->click('.k-dlg-ok')
        ->assertNotPresent('[role=dialog]')
        ->assertSee('right@example.com')
        ->assertNoJavaScriptErrors();

    $open->type('#mailContent', 'Une écharpe ?')
        ->click('.santa-compose button[type=submit]')
        ->assertSeeIn('[role=dialog]', trans('404.replaced.body'))
        ->click('.k-dlg-ok')
        ->assertNotPresent('[role=dialog]')
        ->click('.resend-target')
        ->assertSeeIn('[role=dialog]', trans('404.replaced.body'));
    visit($replaced)->assertSee(trans('404.replaced.title'))->assertSee(trans('404.replaced.body'));
    visit($participant->fresh()->pageUrl())->assertPresent('#mailContent')->assertNoJavaScriptErrors();
});

test('removing a row keeps the other rows validation state', function (): void {
    $page = visit('/')->click('.participant-add');
    $page->type('[name="participants[0][name]"]', 'Alice')->type('[name="participants[0][email]"]', 'alice@example.com')
        ->type('[name="participants[1][name]"]', 'Bruno')->type('[name="participants[1][email]"]', 'pas-un-email')
        ->script('document.activeElement.blur()');
    $page->type('[name="participants[2][name]"]', 'Chloe')
        ->assertPresent('[name="participants[1][email]"].is-invalid');

    // Chloe moves up a row: she must not inherit Bruno's invalid email
    $page->click('[dusk=participant1] .participant-remove:visible')
        ->wait(1.5)
        ->assertValue('[name="participants[1][name]"]', 'Chloe')
        ->assertNotPresent('[name="participants[1][email]"].is-invalid')
        ->assertNoJavaScriptErrors();
});
