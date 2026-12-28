<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Enums\ReportReason;
use App\Models\Draw;
use App\Models\Participant;
use App\Models\ParticipantLimit;
use App\Notifications\OrganizerRecap;
use App\Notifications\TargetDrawn;
use App\Notifications\TargetWithdrawn;
use App\Services\EmailClient;
use Illuminate\Mail\Mailer;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\SentMessage;
use Webklex\PHPIMAP\Message;
use Webklex\PHPIMAP\Support\MessageCollection;

// The bounce of the email a participant got: the report of their server, with that email attached
function bounceOf(Participant $participant): Message
{
    $email = resolve(Mailer::class)->getSymfonyTransport()->messages()
        ->sole(fn (SentMessage $sent): bool => $sent->getEnvelope()->getRecipients()[0]->getAddress() === $participant->email);

    // The boundary must not start like one of the attached email, 8 random letters and digits
    return Message::fromString(implode("\r\n", [
        'From: MAILER-DAEMON@mx.example.com', 'To: noreply@example.com', 'MIME-Version: 1.0', 'Content-Type: multipart/report; report-type=delivery-status; boundary="bounce-report"', '',
        '--bounce-report', 'Content-Type: message/delivery-status', '', 'Reporting-MTA: dns; mx.example.com', '', 'Action: failed', 'Status: 5.7.1', '',
        '--bounce-report', 'Content-Type: message/rfc822', '', $email->toString(), '--bounce-report--', '',
    ]));
}

// Has the emails of these bounces sent again to the people on example.com: which of the bounces are deleted
function resendToExampleDotCom(Message ...$bounces): array
{
    $deleted = [];
    $client = test()->mock(EmailClient::class);
    $client->shouldReceive('getMails')->with('Blacklisted')->andReturn(MessageCollection::make($bounces));
    $client->shouldReceive('delete')->andReturnUsing(function (Message $bounce) use ($bounces, &$deleted): void {
        $deleted[] = array_search($bounce, $bounces, true);
    });

    // Nobody gives the command the secret of the draws: it finds it in the emails
    DrawCrypt::setSecret(random_bytes(16));
    test()->artisan('secretsanta:post-blacklist', ['folder' => 'Blacklisted', 'domains' => ['example.com'], '--force' => true])->assertSuccessful();

    return $deleted;
}

it('shows a draw and the delivery of its emails, from any of its links', function (): void {
    Notification::fake();
    $draw = drawInCircle(3, ['mail_title' => 'Christmas at home', 'mail_body' => 'Something nice for {TARGET}', 'expires_at' => '2030-12-24']);
    [$a, $b, $c] = $draw->participants;
    $b->mail->markAsError('5.1.1');
    $c->mail->updateDeliveryStatus(DeliveryStatus::Received);

    foreach ([participantLink($draw), $draw->panelUrl()] as $link) {
        expect(commandTables('secretsanta:list-draw', ['url' => $link]))->toBe([
            ['ID', 'Name', 'Email', 'Status'],
            [(string) $a->id, $a->name, $a->email, 'created'],
            [(string) $b->id, $b->name, $b->email, 'error (5.1.1, address)'],
            [(string) $c->id, $c->name, $c->email, 'received'],
        ]);
    }

    $this->artisan('secretsanta:list-draw', ['url' => $link])
        ->expectsOutputToContain("Draw #{$draw->id} - Christmas at home (2030-12-24 00:00:00)")
        ->expectsOutputToContain("Organizer: {$draw->organizer_name} <{$draw->organizer_email}>")
        ->expectsOutputToContain($draw->panelUrl())
        ->doesntExpectOutputToContain('Something nice for {TARGET}')
        ->assertSuccessful();
});

it('shows the targets, the messages and the body of a draw on demand', function (): void {
    Notification::fake();
    $draw = drawInCircle(3, ['mail_body' => 'Something nice for {TARGET}']);
    [$a, $b, $c] = $draw->participants;
    writeToSanta($b, 'What size are you?');
    writeToSanta($b, 'And your favourite colour?');

    expect(commandTables('secretsanta:list-draw', ['url' => participantLink($draw), '--targets' => true, '--messages' => true]))->toBe([
        ['ID', 'Name', 'Email', 'Status', 'Target', 'Messages sent', 'Messages received'],
        [(string) $a->id, $a->name, $a->email, 'created', "{$b->id} ({$b->name})", '0', '2'],
        [(string) $b->id, $b->name, $b->email, 'created', "{$c->id} ({$c->name})", '2', '0'],
        [(string) $c->id, $c->name, $c->email, 'created', "{$a->id} ({$a->name})", '0', '0'],
    ]);

    $this->artisan('secretsanta:list-draw', ['url' => participantLink($draw), '--body' => true])->expectsOutputToContain('Something nice for {TARGET}')->assertSuccessful();
});

it('finds no draw from a link without its secret, or to a draw that is gone', function (): void {
    Notification::fake();
    $draw = drawInCircle(3);
    $link = participantLink($draw);

    Artisan::call('secretsanta:list-draw', ['url' => explode('#', $link)[0]]);
    expect(Artisan::output())->toContain('No draw secret in this URL (the part after #)');

    $draw->delete();
    Artisan::call('secretsanta:list-draw', ['url' => $link]);
    expect(Artisan::output())->toContain('No draw found for this URL');
});

it('only changes the participants of the draw the link belongs to', function (string $command, array $arguments): void {
    Notification::fake();
    $draw = drawInCircle(4);
    $stranger = drawInCircle(4)->participants->first();
    Notification::fake(); // only what the command sends

    expect(fn () => Artisan::call('secretsanta:'.$command, ['url' => participantLink($draw), 'id' => $stranger->id, ...$arguments, '--force' => true]))
        ->toThrow(RuntimeException::class, 'Participant not found');

    expect($stranger->fresh()?->only(['name', 'email']))->toBe($stranger->only(['name', 'email']));
    Notification::assertNothingSent();
})->with([
    ['withdraw-participant', []],
    ['fix-participant', ['email' => 'fixed@example.com']],
    ['change-participant', ['name' => 'Someone else', 'email' => 'else@example.com']],
]);

it('lists the draws until the end of their event day', function (): void {
    $this->travelTo('2026-12-24 23:59');
    Draw::factory()->create(['expires_at' => '2026-12-23']);
    $today = Draw::factory()->create(['expires_at' => '2026-12-24']);
    $later = Draw::factory()->create(['expires_at' => '2027-01-06']);

    Artisan::call('secretsanta:list-draws');

    preg_match_all('/Draw #.*/', Artisan::output(), $lines);
    expect($lines[0])->toBe([
        "Draw #{$today->id} (2026-12-24 23:59:00 - 2026-12-24 00:00:00)",
        "Draw #{$later->id} (2026-12-24 23:59:00 - 2027-01-06 00:00:00)",
    ]);
});

it('counts the emails of a draw in each delivery status', function (DeliveryStatus $status, string $column): void {
    Notification::fake();
    $draw = drawInCircle(4);
    foreach ($draw->participants->take(2) as $participant) {
        $participant->mail->updateDeliveryStatus(DeliveryStatus::Received);
    }

    $draw->participants->last()->mail->updateDeliveryStatus($status);

    [$columns, $counts] = commandTables('secretsanta:list-draws');
    $counts = array_combine($columns, $counts);

    // The one left was not sent yet
    expect(array_filter($counts))->toEqual(array_count_values(['Received', 'Received', 'Created', $column]) + ['Participants' => '4']);
})->with([
    [DeliveryStatus::Created, 'Created'],
    [DeliveryStatus::Sending, 'Sending'],
    [DeliveryStatus::Sent, 'Sent'],
    [DeliveryStatus::Delayed, 'Delayed'],
    [DeliveryStatus::Received, 'Received'],
    [DeliveryStatus::Read, 'Read'],
    [DeliveryStatus::Error, 'Bounced'],
]);

// These change a draw or email people with no organizer in the loop
it('asks first, and leaves everything as it was without a yes', function (string $command, Closure $call): void {
    Notification::fake();
    $draw = drawInCircle(4);
    $participant = $draw->participants->last();
    writeToSanta($participant, 'What size are you?');
    [$arguments, $question] = $call($participant);
    $data = fn (): array => array_map(fn (string $table): array => DB::table($table)->get()->toArray(), ['draws', 'participants', 'dear_santas']);
    $before = $data();
    Notification::fake(); // only what the command sends

    $this->artisan('secretsanta:'.$command, ['url' => participantLink($draw), ...$arguments])
        ->expectsConfirmation($question, 'no')
        ->expectsOutputToContain('Cancelled: nothing changed, no email sent')
        ->assertSuccessful();

    expect($data())->toEqual($before);
    Notification::assertNothingSent();
})->with([
    'to withdraw a participant' => ['withdraw-participant', fn (Participant $participant): array => [
        ['id' => $participant->id],
        "Withdraw {$participant->name} (#{$participant->id}) and email their santa their new target?",
    ]],
    'to change their address' => ['fix-participant', fn (Participant $participant): array => [
        ['id' => $participant->id, 'email' => 'fixed@example.com'],
        "Change the email of {$participant->name} (#{$participant->id}) from {$participant->email} to fixed@example.com and send them their target again?",
    ]],
    'to send them their target again' => ['fix-participant', fn (Participant $participant): array => [
        ['id' => $participant->id],
        "Send {$participant->name} (#{$participant->id}) their target again, to {$participant->email}?",
    ]],
    'to replace them' => ['change-participant', fn (Participant $participant): array => [
        ['id' => $participant->id, 'name' => 'Someone else', 'email' => 'else@example.com'],
        "Replace {$participant->name} <{$participant->email}> (#{$participant->id}) by Someone else <else@example.com>, delete the messages they wrote to their santa and the gift ideas given for them, and email both?",
    ]],
    "to change the organizer's address" => ['fix-organizer', fn (Participant $participant): array => [
        ['email' => 'fixed@example.com'],
        "Change the organizer email from {$participant->draw->organizer_email} to fixed@example.com and send their emails again?",
    ]],
    'to send the organizer their email again' => ['fix-organizer', fn (Participant $participant): array => [
        ['email' => $participant->draw->organizer_email],
        "Send the organizer their emails again, to {$participant->draw->organizer_email}?",
    ]],
    'to send a whole draw again' => ['fix-draw', fn (Participant $participant): array => [
        [],
        "Send their target again to the 4 participants of draw #{$participant->draw_id}?",
    ]],
]);

it('takes a no for granted when there is no terminal to answer', function (): void {
    Notification::fake();
    $draw = drawInCircle(3);
    Notification::fake(); // only what the command sends

    Artisan::call('secretsanta:fix-draw', ['url' => participantLink($draw), '--no-interaction' => true]);

    expect(Artisan::output())->toContain('Cancelled');
    Notification::assertNothingSent();
});

it('withdraws a participant like the organizer panel does', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$santa, $participant, $target] = $draw->participants;
    Notification::fake(); // only what the command sends

    $this->artisan('secretsanta:withdraw-participant', ['url' => participantLink($draw), 'id' => $participant->id])
        ->expectsConfirmation("Withdraw {$participant->name} (#{$participant->id}) and email their santa their new target?", 'yes')
        ->assertSuccessful();

    expect($participant->fresh())->toBeNull()
        ->and($santa->fresh()->target->is($target))->toBeTrue();
    expectValidPairs($draw, 3);
    Notification::assertCount(1);
    Notification::assertSentTo($santa, TargetWithdrawn::class);
});

it('keeps at least 3 participants when withdrawing one from the command line', function (): void {
    Notification::fake();
    $draw = drawInCircle(3);

    $this->artisan('secretsanta:withdraw-participant', ['url' => participantLink($draw), 'id' => $draw->participants->last()->id, '--force' => true])
        ->expectsOutputToContain(trans('error.withdraw'));

    expectValidPairs($draw, 3);
});

it('sends a participant their target again, at another address if given', function (?string $email): void {
    Notification::fake();
    $draw = drawInCircle(3);
    $participant = $draw->participants->last();
    // Whoever got their email said it was not for them
    $participant->report = ReportReason::NotMe;
    $participant->save();

    $expected = $email ?? $participant->email;
    Notification::fake(); // only what the command sends

    $this->artisan('secretsanta:fix-participant', ['url' => participantLink($draw), 'id' => $participant->id, 'email' => $email, '--force' => true])->assertSuccessful();

    expect($participant->fresh()->email)->toBe($expected);
    Notification::assertCount(1);
    Notification::assertSentTo($participant, TargetDrawn::class, fn (TargetDrawn $notification, array $channels, Participant $notifiable): bool => $notifiable->email === $expected);
    // As from the panel: a fixed address answers the report, and replaces the link sent to the previous one
    expect($participant->fresh()->report)->toBe($email === null ? ReportReason::NotMe : null);
    $this->get(URL::signedRoute('dearSanta', ['participant' => $participant]))->assertStatus($email === null ? 200 : 410);
})->with(['the same' => null, 'another' => 'fixed@example.com']);

it('asks for the address of the organizer when not given, and sends their recap there', function (): void {
    Notification::fake();
    $draw = drawInCircle(3, ['organizer_email' => 'orga@exampel.com', 'organizer_participates' => false]);
    $draw->recapMail()->markAsError('5.1.2');
    Notification::fake(); // only what the command sends

    $this->artisan('secretsanta:fix-organizer', ['url' => participantLink($draw)])
        ->expectsQuestion('What is the correct email of the organizer?', 'orga@example.com')
        ->expectsConfirmation('Change the organizer email from orga@exampel.com to orga@example.com and send their emails again?', 'yes')
        ->assertSuccessful();

    expect($draw->fresh()->organizer_email)->toBe('orga@example.com')
        ->and($draw->fresh()->mail->delivery_status)->toBe(DeliveryStatus::Created);
    Notification::assertCount(1);
    Notification::assertSentTo($draw, OrganizerRecap::class, fn (OrganizerRecap $notification, array $channels, Draw $notifiable): bool => $notifiable->organizer_email === 'orga@example.com');
});

it('does not take anything for the address of the organizer', function (): void {
    Notification::fake();
    $draw = drawInCircle(3, ['organizer_email' => 'orga@exampel.com', 'organizer_participates' => false]);

    $this->artisan('secretsanta:fix-organizer', ['url' => participantLink($draw)])
        ->expectsQuestion('What is the correct email of the organizer?', 'orga@example,com')
        ->assertFailed();

    expect($draw->fresh()->organizer_email)->toBe('orga@exampel.com');
});

it('sends an organizer taking part their target, which holds the recap', function (?string $email, string $theirs): void {
    Notification::fake();
    $draw = drawInCircle(3, ['organizer_email' => 'orga@exampel.com', 'organizer_participates' => true]);
    $organizer = $draw->participants->first();
    $draw->organizer_participant_id = $organizer->id;
    $draw->save();
    // They changed the address of their participant page since
    $organizer->update(['email' => 'mine@example.com']);
    Notification::fake(); // only what the command sends

    $this->artisan('secretsanta:fix-organizer', ['url' => participantLink($draw), 'email' => $email ?? $draw->organizer_email, '--force' => true])->assertSuccessful();

    expect($draw->fresh()->organizer_email)->toBe($email ?? 'orga@exampel.com')
        ->and($organizer->fresh()->email)->toBe($theirs);
    Notification::assertCount(1);
    Notification::assertSentTo($organizer, TargetDrawn::class, fn (TargetDrawn $notification, array $channels, Participant $notifiable): bool => $notifiable->email === $theirs);
})->with([
    'at the new address given' => ['orga@example.com', 'orga@example.com'],
    // Nothing to fix: it is not a reason to overwrite theirs
    'at their own address when the one of the organizer is kept' => [null, 'mine@example.com'],
]);

it('gives an organizer taking part another link to their panel when fixing their address', function (): void {
    Notification::fake();
    $draw = drawInCircle(3);
    $organizer = $draw->participants->first();
    // Draws made before the organizer was recorded only know them by the address both have
    $draw->organizer_participates = null;
    $draw->organizer_email = $organizer->email;
    $draw->save();

    $replaced = $draw->panelUrl();
    Notification::fake(); // only what the command sends

    $this->artisan('secretsanta:fix-participant', ['url' => $replaced, 'id' => $organizer->id, 'email' => 'fixed@example.com', '--force' => true])->assertSuccessful();

    expect($draw->fresh()->organizer_email)->toBe('fixed@example.com')
        ->and($draw->fresh()->organizer?->is($organizer))->toBeTrue()
        ->and($organizer->fresh()->email)->toBe('fixed@example.com');
    $this->get($replaced)->assertGone();
    $this->get($draw->fresh()->panelUrl())->assertSuccessful();
    Notification::assertSentTo($organizer, TargetDrawn::class, fn (TargetDrawn $notification, array $channels, Participant $notifiable): bool => str_contains(mailParts($notification->toMail($notifiable))['text'], (string) $draw->fresh()->panelUrl()));

    // The administrator still finds the draw of whoever writes to them with the old link
    expect(commandTables('secretsanta:list-draw', ['url' => $replaced]))->not->toBeEmpty();

    // Sent again to the same address: the same link
    $link = $draw->fresh()->panelUrl();
    $this->artisan('secretsanta:fix-participant', ['url' => $link, 'id' => $organizer->id, 'email' => 'fixed@example.com', '--force' => true])->assertSuccessful();
    expect($draw->fresh()->panelUrl())->toBe($link);
});

it('replaces a participant without touching the pairs, nor giving the newcomer anything of theirs', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$santa, $participant, $target, $other] = $draw->participants;
    writeToSanta($participant, 'What size are you?');
    giveIdea($participant, $other, 'A board game');
    giveIdea($other, $participant, 'Her favourite colour is blue');
    $participant->requestEmailChange('moving@example.com');
    $participant->report = ReportReason::NotParticipating;
    $participant->save();
    Notification::fake(); // only what the command sends

    $this->artisan('secretsanta:change-participant', ['url' => participantLink($draw), 'id' => $participant->id, 'name' => 'Someone else', 'email' => 'else@example.com', '--force' => true])
        ->assertSuccessful();

    expect($participant->fresh())->name->toBe('Someone else')->email->toBe('else@example.com')
        ->and($santa->fresh()->target->is($participant))->toBeTrue()
        ->and($participant->fresh()->target->is($target))->toBeTrue();
    Notification::assertCount(2);
    Notification::assertSentTo($participant, TargetDrawn::class, fn (TargetDrawn $notification, array $channels, Participant $notifiable): bool => $notifiable->email === 'else@example.com');
    Notification::assertSentTo($santa, TargetWithdrawn::class);

    // Nor their link: the newcomer gets their own
    $this->get(URL::signedRoute('dearSanta', ['participant' => $participant]))->assertGone();
    ajaxGet($participant->fresh()->signedRoute('dearSanta.fetch'))
        ->assertJsonPath('emails', [])
        ->assertJsonPath('suggestions', [])
        ->assertJsonPath('pendingEmail', null)
        ->assertJsonPath('report', null);
    // Nor does their santa keep what was about the previous person. The ideas that one gave stay useful
    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $santa]))->assertJsonPath('targetMessages', [])->assertJsonPath('receivedSuggestions', []);
    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $target]))->assertJsonPath('receivedSuggestions.0.mail_body', 'A board game');
});

// Whoever runs them reads the error of a mail server that refuses, instead of being told that it is done
it('has sent the emails when it ends, without leaving them to a worker', function (string $command, Closure $arguments, int $emails): void {
    $draw = drawInCircle(3, ['organizer_participates' => true]);
    $draw->organizer_participant_id = $draw->participants->first()->id;
    $draw->save();

    $mailbox = resolve(Mailer::class)->getSymfonyTransport();
    $mailbox->flush();
    Queue::fake();

    $this->artisan('secretsanta:'.$command, ['url' => participantLink($draw), '--force' => true, ...$arguments($draw->participants->last())])->assertSuccessful();

    expect($mailbox->messages())->toHaveCount($emails);
    Queue::assertNotPushed(SendQueuedNotifications::class);
})->with([
    'a participant replaced, and their santa' => ['change-participant', fn (Participant $participant): array => ['id' => $participant->id, 'name' => 'Someone else', 'email' => 'else@example.com'], 2],
    'a participant' => ['fix-participant', fn (Participant $participant): array => ['id' => $participant->id], 1],
    'an organizer taking part' => ['fix-organizer', fn (Participant $participant): array => ['email' => $participant->draw->organizer_email], 1],
    'a whole draw' => ['fix-draw', fn (): array => [], 3],
]);

it('sends a whole draw again', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    Notification::fake(); // only what the command sends

    $this->artisan('secretsanta:fix-draw', ['url' => participantLink($draw), '--force' => true])->assertSuccessful();

    Notification::assertCount(4);
    foreach ($draw->participants as $participant) {
        Notification::assertSentTo($participant, TargetDrawn::class);
    }
});

it('sends again the emails a blacklist bounced to the people on that domain, whatever the draw secret is', function (string $secret, int $version): void {
    DrawCrypt::setSecret($secret);
    // The first one organizes the draw: the link in their email is the one of their panel
    $participants = Draw::factory()
        ->has(Participant::factory()->count(6)->sequence(['email' => 'orga@Example.com'], ['email' => 'one@example.com'], ['email' => 'two@notexample.com'], ['email' => 'three@example.org'], ['email' => 'gone@example.com'], ['email' => 'corrected@example.com', 'link_version' => 1]))
        ->create(['organizer_email' => 'orga@Example.com', 'link_version' => $version])->participants;
    [$organizer, $participant, , , $gone, $corrected] = $participants;
    $bounces = $participants->map(bounceOf(...))->all();
    $gone->delete();
    Notification::fake(); // only what the command sends

    // One without the email it is about first: it doesn't stop there
    $unreadable = Message::fromString("From: MAILER-DAEMON@mx.example.com\r\nTo: noreply@example.com\r\n\r\nUndeliverable");
    expect(resendToExampleDotCom($unreadable, ...$bounces))->toBe([1, 2, 6]);

    Notification::assertCount(3);
    Notification::assertSentTo([$organizer, $participant, $corrected], TargetDrawn::class);
})->with([
    'with a slash in its link' => [str_repeat("\xFF", 16), 0],
    'with a plus in its link, the one of the panel having been replaced' => [str_repeat("\xFB\xEF\xBE", 5)."\xFB", 1],
]);

it('asks before resending the bounced emails of blacklisted domains', function (): void {
    $this->mock(EmailClient::class)->shouldNotReceive('getMails');

    $this->artisan('secretsanta:post-blacklist', ['folder' => 'Bounces', 'domains' => ['example.com', 'example.org']])
        ->expectsConfirmation('Send their emails again to the participants on example.com, example.org bounced in Bounces, and delete those bounces?', 'no')
        ->assertSuccessful();
});

it('asks before revoking an administrator link', function (): void {
    [$id] = ParticipantLimit::generate(80);

    $this->artisan('secretsanta:revoke-participant-limit', ['id' => $id])
        ->expectsConfirmation('Delete link #'.$id.' (up to 80 participants, active)?', 'no')
        ->assertSuccessful();

    expect(ParticipantLimit::query()->find($id))->not->toBeNull();
});

it('sends any text to any address, to try the mail configuration', function (): void {
    $this->artisan('send:mail', ['to' => 'someone@example.com', 'subject' => 'Trying out', 'text' => 'Does it work?'])->assertSuccessful();

    $email = resolve(Mailer::class)->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($email->getTo()[0]->getAddress())->toBe('someone@example.com')
        ->and($email->getSubject())->toBe('Trying out')
        ->and($email->getTextBody())->toBe('Does it work?');
});
