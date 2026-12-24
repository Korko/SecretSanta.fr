<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Models\ParticipantLimit;
use App\Notifications\TargetDrawn;
use App\Notifications\TargetWithdrawn;
use App\Services\EmailClient;
use App\Services\ParticipantsEditor;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Webklex\PHPIMAP\Attachment;
use Webklex\PHPIMAP\Message;
use Webklex\PHPIMAP\Support\AttachmentCollection;
use Webklex\PHPIMAP\Support\MessageCollection;

// The link a participant got, as an administrator would paste it
function participantLink(Draw $draw): string
{
    return URL::signedRoute('dearSanta', ['participant' => $draw->participants->first()->hash]).'#'.base64_encode(DrawCrypt::getSecret());
}

it('withdraws a participant like the organizer panel does', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(4)->create();
    $participant = $draw->participants->last();
    $santa = $participant->santa;

    $this->artisan('secretsanta:withdraw-participant', ['url' => participantLink($draw), 'id' => $participant->id])
        ->expectsConfirmation('Withdraw '.$participant->name.' (#'.$participant->id.') and email their santa their new target?', 'yes')
        ->assertSuccessful();

    expect($participant->fresh())->toBeNull()
        ->and($draw->participants()->count())->toBe(3);
    Notification::assertSentTo($santa, TargetWithdrawn::class);
});

it('keeps at least 3 participants when withdrawing one from the command line', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();

    $this->artisan('secretsanta:withdraw-participant', ['url' => participantLink($draw), 'id' => $draw->participants->last()->id, '--force' => true])
        ->expectsOutputToContain(trans('error.withdraw'));

    expect($draw->participants()->count())->toBe(3);
});

it('shows a draw with the targets, the messages and the body on demand', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();

    $this->artisan('secretsanta:list-draw', ['url' => participantLink($draw), '--targets' => true, '--messages' => true, '--body' => true])
        ->expectsOutputToContain('Messages received')
        ->assertSuccessful();
});

// These change a draw or email people with no organizer in the loop: "no", the default, leaves everything as it was
it('asks before withdrawing a participant', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(4)->create();
    $participant = $draw->participants->last();
    Notification::fake(); // Only what the command sends from here

    $this->artisan('secretsanta:withdraw-participant', ['url' => participantLink($draw), 'id' => $participant->id])
        ->expectsConfirmation('Withdraw '.$participant->name.' (#'.$participant->id.') and email their santa their new target?', 'no')
        ->expectsOutputToContain('Cancelled')
        ->assertSuccessful();

    expect($participant->fresh())->not->toBeNull()
        ->and($draw->participants()->count())->toBe(4);
    Notification::assertNothingSent();
});

it('asks before fixing a participant email', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->last();
    $email = $participant->email;
    Notification::fake();

    $this->artisan('secretsanta:fix-participant', ['url' => participantLink($draw), 'id' => $participant->id, 'email' => 'fixed@example.com'])
        ->expectsConfirmation('Change the email of '.$participant->name.' (#'.$participant->id.') from '.$email.' to fixed@example.com and send them their target again?', 'no')
        ->assertSuccessful();

    expect($participant->fresh()->email)->toBe($email);
    Notification::assertNothingSent();

    $this->artisan('secretsanta:fix-participant', ['url' => participantLink($draw), 'id' => $participant->id, 'email' => 'fixed@example.com', '--force' => true])
        ->assertSuccessful();

    expect($participant->fresh()->email)->toBe('fixed@example.com');
    Notification::assertSentToTimes($participant, TargetDrawn::class, 1);
    // The link sent to the previous address
    $this->get(URL::signedRoute('dearSanta', ['participant' => $participant->hash]))->assertGone();
});

it('asks before replacing a participant', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->last();
    $participant->dearSantas()->create(['mail_body' => 'Un pull ?']);
    [$name, $email] = [$participant->name, $participant->email];
    Notification::fake();

    $this->artisan('secretsanta:change-participant', ['url' => participantLink($draw), 'id' => $participant->id, 'name' => 'Someone else', 'email' => 'else@example.com'])
        ->expectsConfirmation('Replace '.$name.' <'.$email.'> (#'.$participant->id.') by Someone else <else@example.com>, delete the messages they wrote to their santa and email both?', 'no')
        ->assertSuccessful();

    expect($participant->fresh())->name->toBe($name)->email->toBe($email)
        ->and($participant->dearSantas()->count())->toBe(1);
    Notification::assertNothingSent();

    $this->artisan('secretsanta:change-participant', ['url' => participantLink($draw), 'id' => $participant->id, 'name' => 'Someone else', 'email' => 'else@example.com', '--force' => true])
        ->assertSuccessful();

    expect($participant->fresh())->name->toBe('Someone else')->email->toBe('else@example.com')
        ->and($participant->dearSantas()->count())->toBe(0);
    Notification::assertSentTo($participant, TargetDrawn::class);
    Notification::assertSentTo($participant->santa, TargetWithdrawn::class);
    // The link of the person they replace
    $this->get(URL::signedRoute('dearSanta', ['participant' => $participant->hash]))->assertGone();
});

it('replaces a participant without touching the pairs', function (): void {
    $draw = Draw::factory()->hasParticipants(4)->create();
    $pairs = $draw->participants->pluck('santa_id', 'id')->all();
    $participant = $draw->participants->last();
    Notification::fake();

    new ParticipantsEditor($draw)->replace($participant, 'Someone else', 'else@example.com');

    expect($draw->participants()->pluck('santa_id', 'id')->all())->toBe($pairs)
        ->and($participant->fresh())->name->toBe('Someone else');
    Notification::assertSentTo($participant, TargetDrawn::class);
    Notification::assertSentTo($participant->santa, TargetWithdrawn::class);
    Notification::assertCount(2);
});

it('asks before sending a whole draw again', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    Notification::fake();

    $this->artisan('secretsanta:fix-draw', ['url' => participantLink($draw)])
        ->expectsConfirmation('Send their target again to the 3 participants of draw #'.$draw->id.'?', 'no')
        ->assertSuccessful();

    Notification::assertNothingSent();

    $this->artisan('secretsanta:fix-draw', ['url' => participantLink($draw), '--force' => true])->assertSuccessful();

    Notification::assertSentTimes(TargetDrawn::class, 3);
});

it('asks before resending the bounced emails of blacklisted domains', function (): void {
    $this->mock(EmailClient::class)->shouldNotReceive('getMails');

    $this->artisan('secretsanta:post-blacklist', ['folder' => 'Bounces', 'domains' => ['example.com', 'example.org']])
        ->expectsConfirmation('Send their emails again to the participants on example.com, example.org bounced in Bounces, and delete those bounces?', 'no')
        ->assertSuccessful();
});

it('sends again the bounced emails of those domains, from the links they hold', function (int $corrections): void {
    Notification::fake();
    DrawCrypt::setSecret(base64_decode('+/+/+/+/+/+/+/+/+/+/+w==')); // every character base64 may have
    $participant = Draw::factory()->hasParticipants(3)->create()->participants()->firstOrFail();
    $participant->forceFill(['email' => 'santa@example.com', 'link_version' => $corrections])->save();
    Notification::fake();

    // The bounce holds the message it is about, encoded as it was sent
    $attachment = new ReflectionClass(Attachment::class)->newInstanceWithoutConstructor();
    $attachment->content_type = 'message/rfc822';
    $attachment->content = quoted_printable_encode("Votre page :\r\n".$participant->pageUrl()."\r\n");

    $bounce = Mockery::mock(Message::class);
    $bounce->shouldReceive('getAttachments')->andReturn(new AttachmentCollection([$attachment]));
    $this->mock(EmailClient::class, function (MockInterface $client) use ($bounce): void {
        $client->shouldReceive('getMails')->once()->with('Bounces')->andReturn(new MessageCollection([$bounce]));
        $client->shouldReceive('delete')->once()->with($bounce);
    });

    $this->artisan('secretsanta:post-blacklist', ['folder' => 'Bounces', 'domains' => ['example.com'], '--force' => true])->assertSuccessful();

    Notification::assertSentToTimes($participant, TargetDrawn::class, 1);
})->with(['their first link' => 0, 'a link sent since their address was corrected' => 1]);

it('asks before revoking an administrator link', function (): void {
    [$id] = ParticipantLimit::generate(80);

    $this->artisan('secretsanta:revoke-participant-limit', ['id' => $id])
        ->expectsConfirmation('Delete link #'.$id.' (up to 80 participants, active)?', 'no')
        ->assertSuccessful();

    expect(ParticipantLimit::query()->find($id))->not->toBeNull();
});
