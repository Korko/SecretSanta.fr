<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Enums\ReportReason;
use App\Events\MailStatusUpdated;
use App\Jobs\ParseBounces;
use App\Models\Draw;
use App\Models\GiftSuggestion as GiftSuggestionModel;
use App\Models\Participant;
use App\Notifications\DearSanta;
use App\Notifications\GiftSuggestion;
use App\Notifications\ParticipantEmailCode;
use App\Notifications\ParticipantWithdrew;
use App\Notifications\TargetDrawn;
use App\Notifications\TargetMessages;
use App\Notifications\TargetWithdrawn;
use App\Services\URLParser;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

use function PHPUnit\Framework\assertEquals;

// What can't be sent, neither as a message nor as a gift idea
dataset('refused contents', [
    'empty' => ['', 'validation.custom.dearSanta.content.required'],
    'only spaces' => ['   ', 'validation.custom.dearSanta.content.required'],
    'over 2000 characters' => [str_repeat('a', 2001), 'validation.max.string'],
]);

it('send to each participant a link to write to their santa', function (): void {
    Notification::fake();

    $draw = Draw::factory()
        ->hasParticipants(3)
        ->create();

    foreach ($draw->participants as $participant) {
        Notification::assertSentTo($participant, function (TargetDrawn $notification) use ($participant): true {
            $link = $notification->toMail($participant)->data()['dearSantaLink'];

            // Check the dearSanta link is valid
            test()->get($link)->assertSuccessful();

            // Check link can be used for support
            $path = parse_url($link, PHP_URL_PATH);
            $guessedParticipant = resolve(URLParser::class)->participant((string) $path);
            assertEquals($participant->id, $guessedParticipant->id);

            return true;
        });
    }
});

it('lets each participant write to their santa', function (): void {
    Notification::fake();
    $participants = Draw::factory()->hasParticipants(3)->create()->participants;

    foreach ($participants as $i => $participant) {
        ajaxPost(URL::signedRoute('dearSanta.contact', ['participant' => $participant]), ['content' => "Message {$i}"])
            ->assertSuccessful()
            ->assertJsonStructure(['message'])
            ->assertJsonPath('email.mail_body', "Message {$i}");
    }

    // One email each: what their own target wrote, and who that is
    foreach ($participants as $i => $participant) {
        $santa = $participant->santa;
        expect((string) Notification::sent($santa, DearSanta::class)->sole()->toMail($santa)->render())
            ->toContain("Message {$i}")
            ->toContain(e($participant->name));
    }
});

it('refuses to send such a message to the santa', function (string $content, string $error): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();

    ajaxPost(URL::signedRoute('dearSanta.contact', ['participant' => $participant]), ['content' => $content])
        ->assertStatus(422)->assertJsonValidationErrors(['content' => trans($error, ['attribute' => trans('validation.attributes.content'), 'max' => 2000])]);

    // The draw itself sent the target emails: only the message must not have gone
    Notification::assertNotSentTo($participant->santa, DearSanta::class);
    expect($participant->dearSantas()->count())->toBe(0);
})->with('refused contents');

it('counts the characters of a message, not its bytes', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();

    writeToSanta($participant, str_repeat('é', 2000));

    expect($participant->dearSantas()->sole()->mail_body)->toBe(str_repeat('é', 2000));
});

// Either would tell who that santa is, and so would the date of the change
it('never tells the sender of a message or a gift idea whether it was read or bounced', function (DeliveryStatus $status): void {
    Notification::fake();
    [$sender, , , $recipient] = drawInCircle(4)->participants;
    writeToSanta($sender, 'What size are you?');
    giveIdea($sender, $recipient, 'A mug');
    $sent = ['emails' => $sender->dearSantas()->sole()->mail, 'suggestions' => $sender->sentSuggestions()->sole()->mail];

    $this->travel(5)->minutes();
    foreach ($sent as $mail) {
        $mail->updateDeliveryStatus($status);
    }

    $page = ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $sender]))->assertSuccessful();
    foreach ($sent as $list => $mail) {
        expect($page->json("{$list}.{$mail->id}.mail"))->toBe([
            'id' => $mail->id,
            'delivery_status' => 'sent',
            'created_at' => $mail->created_at->toJSON(),
            'updated_at' => $mail->created_at->toJSON(),
        ]);
    }
})->with([DeliveryStatus::Read, DeliveryStatus::Error, DeliveryStatus::Delayed]);

// Received is what the bounce job says of any mail after a while: a read one reads the same, but not sooner
it('tells a message sender it was received, a read one only once it could have been called received', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    writeToSanta($participant, 'What size are you?');
    $mail = $participant->dearSantas()->sole()->mail;
    $status = fn (): string => ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->json("emails.{$mail->id}.mail.delivery_status");

    $mail->updateDeliveryStatus(DeliveryStatus::Received);
    expect($status())->toBe('received');

    $mail->updateDeliveryStatus(DeliveryStatus::Read);
    expect($status())->toBe('sent');

    $this->travel(ParseBounces::RECEIVED_AFTER_MINUTES)->minutes();
    expect($status())->toBe('received');
});

it('confirms a reception once: reloading the page neither writes nor broadcasts it again', function (): void {
    Notification::fake();

    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    Event::fake([MailStatusUpdated::class]);

    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->assertSuccessful();
    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->assertSuccessful();

    Event::assertDispatchedTimes(MailStatusUpdated::class, 1);
});

it('lets a participant suggest a gift idea to the santa of someone else than their target', function (): void {
    Notification::fake();
    [$sender, , $santa, $recipient] = drawInCircle(4)->participants;

    // Everyone but themselves and their own target
    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $sender]))
        ->assertJsonPath('suggestionRecipients', [$santa->hash => $santa->name, $recipient->hash => $recipient->name]);

    ajaxPost(URL::signedRoute('dearSanta.suggest', ['participant' => $sender]), ['recipient' => $recipient->hash, 'content' => 'A board game'])
        ->assertSuccessful()
        ->assertJsonPath('suggestion.recipient', $recipient->name);

    Notification::assertSentTimes(GiftSuggestion::class, 1);
    expect((string) Notification::sent($santa, GiftSuggestion::class)->sole()->toMail($santa)->render())
        ->toContain('A board game')
        ->toContain(e($recipient->name));

    // On both pages too: the ideas given, and those received for one's target
    expect(ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $sender]))->json('suggestions'))->toHaveCount(1)
        ->and(ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $santa]))->json('receivedSuggestions.*.mail_body'))->toBe(['A board game']);
});

it("refuses a gift idea for nobody, oneself, one's own target or someone of another draw", function (): void {
    Notification::fake();
    [$sender, $target] = drawInCircle(4)->participants;
    $stranger = Draw::factory()->hasParticipants(3)->create()->participants->first();

    foreach ([[], ['recipient' => $sender->hash], ['recipient' => $target->hash], ['recipient' => $stranger->hash]] as $recipient) {
        ajaxPost(URL::signedRoute('dearSanta.suggest', ['participant' => $sender]), ['content' => 'Socks', ...$recipient])
            ->assertStatus(422)->assertJsonValidationErrors(['recipient' => trans('validation.custom.dearSanta.recipient.required')]);
    }

    expect(GiftSuggestionModel::query()->count())->toBe(0);
});

it('refuses to send such a gift idea', function (string $content, string $error): void {
    Notification::fake();
    [$sender, , , $recipient] = drawInCircle(4)->participants;

    ajaxPost(URL::signedRoute('dearSanta.suggest', ['participant' => $sender]), ['recipient' => $recipient->hash, 'content' => $content])
        ->assertStatus(422)->assertJsonValidationErrors(['content' => trans($error, ['attribute' => trans('validation.attributes.content'), 'max' => 2000])]);

    expect(GiftSuggestionModel::query()->count())->toBe(0);
})->with('refused contents');

it('hands the gift ideas over to the new santa of their recipient, except their own', function (): void {
    Notification::fake();
    [$santa, $leaving, $recipient, $sender] = drawInCircle(4)->participants;
    giveIdea($sender, $recipient, 'A book');
    giveIdea($santa, $recipient, 'Their own idea');

    withdraw($leaving);

    // In the email telling them about their new target, and on their page
    expect((string) Notification::sent($santa, TargetWithdrawn::class)->sole()->toMail($santa)->render())
        ->toContain('A book')
        ->not->toContain('Their own idea')
        ->and(ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $santa]))->json('receivedSuggestions.*.mail_body'))->toBe(['A book']);
    Notification::assertNotSentTo($santa, GiftSuggestion::class);
});

it('keeps the gift ideas of a participant who withdraws', function (): void {
    Notification::fake();
    [$sender, $santa, $recipient] = drawInCircle(4)->participants;
    giveIdea($sender, $recipient, 'A plant');

    withdraw($sender);

    expect(ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $santa]))->json('receivedSuggestions.*.mail_body'))->toBe(['A plant']);
});

it('sends again, in a single email, every message the target wrote to their santa and the gift ideas given for them', function (): void {
    Notification::fake();
    [$participant, $target, $sender] = drawInCircle(4)->participants;
    writeToSanta($target, 'first message');
    writeToSanta($target, 'second message');
    giveIdea($sender, $target, 'first idea');
    giveIdea($sender, $target, 'second idea');
    // What they wrote to their own santa is not part of it
    writeToSanta($participant, 'my own message');
    Notification::fake(); // only what they ask for

    ajaxPost(URL::signedRoute('dearSanta.resend_target', ['participant' => $participant]))
        ->assertSuccessful()
        ->assertJsonStructure(['message']);

    // The messages and ideas themselves are not sent again: their status, on their senders' pages, stays as it was
    Notification::assertCount(1);
    expect((string) Notification::sent($participant, TargetMessages::class)->sole()->toMail($participant)->render())
        ->toContain('first message', 'second message', 'first idea', 'second idea')
        ->not->toContain('my own message');
});

it('sends their recap again to each participant once per delay', function (): void {
    Notification::fake();
    [$participant, $target, $other] = drawInCircle(3)->participants;
    writeToSanta($target, 'for the first one');
    writeToSanta($participant, 'for the other one');
    $resend = fn (Participant $santa): TestResponse => ajaxPost(URL::signedRoute('dearSanta.resend_target', ['participant' => $santa]));

    $resend($participant)->assertSuccessful();
    $resend($participant)->assertForbidden();
    $resend($other)->assertSuccessful();

    Notification::assertSentToTimes($participant, TargetMessages::class, 1);
    Notification::assertSentToTimes($other, TargetMessages::class, 1);

    $this->travel(5)->minutes();
    $resend($participant)->assertSuccessful();
    Notification::assertSentToTimes($participant, TargetMessages::class, 2);
});

it('sends no recap with nothing in it', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    Notification::fake(); // only what they ask for

    ajaxPost(URL::signedRoute('dearSanta.resend_target', ['participant' => $participant]))->assertSuccessful();

    Notification::assertNothingSent();
});

it('does not resend anything on a GET, like a link prefetch or an email scanner', function (): void {
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();

    ajaxGet(URL::signedRoute('dearSanta.resend_target', ['participant' => $participant]))
        ->assertStatus(405);
});

// The code mailed to the new address, as the participant would read it
function requestEmailChange(Participant $participant, string $email): string
{
    ajaxPost(URL::signedRoute('dearSanta.request_email_change', ['participant' => $participant]), ['email' => $email])
        ->assertSuccessful()
        ->assertExactJson(['message' => trans('dearsanta.email.code_sent', ['email' => $email]), 'pendingEmail' => $email]);

    $code = null;
    Notification::assertSentOnDemand(ParticipantEmailCode::class, function (ParticipantEmailCode $notification, array $channels, object $notifiable) use ($email, &$code): bool {
        if (array_key_first($notifiable->routes['mail']) !== $email) {
            return false;
        }

        $code = $notification->toMail($notifiable)->viewData['code'];

        return true;
    });

    return (string) $code;
}

function typeEmailCode(Participant $participant, string $code): TestResponse
{
    return ajaxPost(URL::signedRoute('dearSanta.change_email', ['participant' => $participant]), ['code' => $code]);
}

it('lets a participant move to another address once they typed the code sent there', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    $previous = $participant->email;

    $code = requestEmailChange($participant, 'new@example.com');
    expect($participant->fresh()->email)->toBe($previous);

    Notification::fake(); // only what the change sends
    typeEmailCode($participant, $code)->assertSuccessful()
        ->assertExactJson(['message' => trans('dearsanta.email.changed', ['email' => 'new@example.com']), 'email' => 'new@example.com']);

    $participant = $participant->fresh();
    expect($participant->email)->toBe('new@example.com')
        ->and($participant->pending_email)->toBeNull()
        ->and($draw->fresh()->organizer_email)->toBe($draw->organizer_email);

    // Their target again, at that address
    Notification::assertCount(1);
    Notification::assertSentTo($participant, TargetDrawn::class, fn (TargetDrawn $notification, array $channels, Participant $notifiable): bool => $notifiable->email === 'new@example.com');
});

it('starts the delivery to a new address afresh: neither the report nor the bounce of the former one', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    $participant->report = ReportReason::NotParticipating;
    $participant->save();
    $participant->mail->updateDeliveryStatus(DeliveryStatus::Error);

    typeEmailCode($participant, requestEmailChange($participant, 'new@example.com'))->assertSuccessful();

    expect($participant->fresh()->report)->toBeNull()
        ->and($participant->fresh()->mail->delivery_status)->toBe(DeliveryStatus::Created);
});

it('sends to the new address, with the target, what they wrote and the ideas given for them', function (): void {
    Notification::fake();
    [$participant, $target, $sender] = drawInCircle(4)->participants;
    writeToSanta($target, 'A lost message');
    giveIdea($sender, $target, 'A scarf');
    $code = requestEmailChange($participant, 'new@example.com');

    Notification::fake(); // only what the change sends
    typeEmailCode($participant, $code)->assertSuccessful();

    Notification::assertCount(1);
    expect((string) Notification::sent($participant, TargetDrawn::class)->sole()->toMail($participant)->render())
        ->toContain('A lost message')
        ->toContain('A scarf');
});

it('moves the organizer of the draw along with the participant they are', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $organizer = $draw->participants->first();
    $draw->update(['organizer_participant_id' => $organizer->id]);

    typeEmailCode($organizer, requestEmailChange($organizer, 'new@example.com'))->assertSuccessful();

    expect($draw->fresh()->organizer_email)->toBe('new@example.com');
});

it('always sends six digits, zeros at the start included', function (): void {
    $participant = Participant::factory()->create();

    // One code out of ten starts with a zero
    expect(array_map(fn (): string => $participant->requestEmailChange('new@example.com'), range(1, 300)))->each->toMatch('/^\d{6}$/');
});

it('takes a code typed with spaces, and only once', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    $code = requestEmailChange($participant, 'new@example.com');

    typeEmailCode($participant, mb_substr($code, 0, 3).' '.mb_substr($code, 3).' ')->assertSuccessful();

    typeEmailCode($participant, $code)->assertStatus(422)->assertJsonValidationErrors(['code' => trans('dearsanta.email.expired')]);
});

it('gives up on a new address after five wrong codes', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    $code = requestEmailChange($participant, 'new@example.com');
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 4) as $ignored) {
        typeEmailCode($participant, $wrong)->assertStatus(422)->assertJsonValidationErrors(['code' => trans('dearsanta.email.wrong_code')]);
    }

    typeEmailCode($participant, $wrong)->assertStatus(422)->assertJsonValidationErrors(['code' => trans('dearsanta.email.expired')]);

    // Too late for the right one
    typeEmailCode($participant, $code)->assertStatus(422)->assertJsonValidationErrors(['code' => trans('dearsanta.email.expired')]);
    expect($participant->fresh()->email)->not->toBe('new@example.com')
        ->and($participant->fresh()->pending_email)->toBeNull();
});

it('still takes the right code after four wrong ones', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    $code = requestEmailChange($participant, 'new@example.com');
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 4) as $ignored) {
        typeEmailCode($participant, $wrong)->assertStatus(422);
    }

    expect($participant->fresh()->email)->not->toBe('new@example.com');

    typeEmailCode($participant, $code)->assertSuccessful();
    expect($participant->fresh()->email)->toBe('new@example.com');
});

// Each try is counted before its code is checked: here, five others are being checked at the same time
it('does not take more codes from requests sent together', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    $code = requestEmailChange($participant, 'new@example.com');
    $participant->fresh()->forceFill(['pending_email_attempts' => 5])->save();

    typeEmailCode($participant, $code)->assertStatus(422)->assertJsonValidationErrors(['code' => trans('dearsanta.email.expired')]);

    expect($participant->fresh()->email)->not->toBe('new@example.com');
});

it('asks for the code when none was typed, which is not a try', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    requestEmailChange($participant, 'new@example.com');

    typeEmailCode($participant, '')->assertStatus(422)->assertJsonValidationErrors(['code' => trans('validation.custom.dearSanta.code.required')]);

    expect($participant->fresh()->pending_email_attempts)->toBe(0);
});

it('keeps a code for an hour', function (): void {
    Notification::fake();
    $this->freezeSecond();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    $code = requestEmailChange($participant, 'new@example.com');
    $pending = fn (): ?string => ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->json('pendingEmail');

    $this->travel(60)->minutes();
    expect($pending())->toBeNull();
    typeEmailCode($participant, $code)->assertStatus(422)->assertJsonValidationErrors(['code' => trans('dearsanta.email.expired')]);

    $this->travel(-1)->seconds();
    expect($pending())->toBe('new@example.com');
    typeEmailCode($participant, $code)->assertSuccessful();
});

it('sends at most one code a minute', function (): void {
    Notification::fake();
    $this->freezeSecond();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    requestEmailChange($participant, 'typo@example.com');

    $this->travel(59)->seconds();
    ajaxPost(URL::signedRoute('dearSanta.request_email_change', ['participant' => $participant]), ['email' => 'new@example.com'])->assertForbidden();
    Notification::assertSentOnDemandTimes(ParticipantEmailCode::class, 1);

    $this->travel(1)->seconds();
    typeEmailCode($participant, requestEmailChange($participant, 'new@example.com'))->assertSuccessful();
    expect($participant->fresh()->email)->toBe('new@example.com');
});

it('refuses to move a participant to an address', function (string $email, string $error): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    $participant->update(['email' => 'mine@example.com']);

    $draw->refuseEmail('refused@example.com');

    ajaxPost(URL::signedRoute('dearSanta.request_email_change', ['participant' => $participant]), ['email' => $email])
        ->assertStatus(422)->assertJsonValidationErrors(['email' => trans($error)]);

    Notification::assertSentOnDemandTimes(ParticipantEmailCode::class, 0);
})->with([
    'theirs already' => ['MINE@example.com', 'dearsanta.email.same'],
    'that reported this draw' => ['Refused@example.com', 'organizer.report.refused_email'],
    'that is not one' => ['not an email', 'validation.custom.dearSanta.email.format'],
    'left empty' => ['', 'validation.custom.dearSanta.email.required'],
]);

it('refuses an address that reported the draw since the code was sent there', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    $code = requestEmailChange($participant, 'new@example.com');

    $draw->refuseEmail('new@example.com');

    typeEmailCode($participant, $code)->assertStatus(422)->assertJsonValidationErrors(['code' => trans('organizer.report.refused_email')]);
    expect($participant->fresh()->email)->not->toBe('new@example.com');
});

it('lets a participant withdraw: their santa gets a new target and the organizer is told', function (): void {
    Notification::fake();
    $draw = drawInCircle(4);
    [$santa, $participant, $target] = $draw->participants;

    ajaxPost(URL::signedRoute('dearSanta.withdraw', ['participant' => $participant]))
        ->assertSuccessful()
        ->assertExactJson(['message' => trans('dearsanta.withdraw.done', ['organizer' => $draw->organizer_name])]);

    // Kept aside, for the organizer to bring them back: out of the draw, their page gone
    expect($participant->fresh()->withdrawn_at)->not->toBeNull()
        ->and($participant->fresh()->santa_id)->toBeNull()
        ->and($santa->fresh()->target->is($target))->toBeTrue();
    expectValidPairs($draw, 3);
    ajaxGet(URL::signedRoute('dearSanta.fetch', ['participant' => $participant]))->assertNotFound();

    Notification::assertSentTo($santa, TargetWithdrawn::class);
    Notification::assertSentTo($draw, ParticipantWithdrew::class, function (ParticipantWithdrew $notification) use ($draw): bool {
        $mail = $notification->toMail($draw);

        // How to bring them back
        return str_contains((string) $mail->subject, '#'.$draw->id) && str_contains((string) $mail->render(), '/org/'.$draw->hash);
    });
});

it('keeps at least 3 participants when one withdraws', function (): void {
    Notification::fake();

    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();

    ajaxPost(URL::signedRoute('dearSanta.withdraw', ['participant' => $participant]))
        ->assertStatus(422)->assertJsonValidationErrors(['participants' => trans('error.withdraw')]);

    expect($draw->participants()->count())->toBe(3);
    Notification::assertNotSentTo($draw, ParticipantWithdrew::class);
});

it('does not let the organizer withdraw from their participant page', function (): void {
    $draw = Draw::factory()->hasParticipants(4)->create();
    $participant = $draw->participants->first();
    $draw->organizer_participant_id = $participant->id;
    $draw->save();

    ajaxPost(URL::signedRoute('dearSanta.withdraw', ['participant' => $participant]))->assertForbidden();
    expect($participant->fresh()->withdrawn_at)->toBeNull();
});

it('does not give a santa a target they excluded when theirs withdraws', function (): void {
    Notification::fake();
    $draw = drawInCircle(5);
    [$santa, $leaving, $excluded] = $draw->participants;
    $santa->exclusions()->attach($excluded);
    $excluded->exclusions()->attach($santa);

    withdraw($leaving);

    expect($santa->fresh()->target->is($excluded))->toBeFalse()
        ->and($excluded->fresh()->target->is($santa))->toBeFalse();
    expectValidPairs($draw, 4);
});

it('shows the organizer who wrote to their santa, never to whom', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    [$writer, $silent] = $draw->participants;

    writeToSanta($writer, 'What size are you?');

    $panel = ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))
        ->assertSuccessful()
        ->assertJsonPath("participants.{$writer->hash}.wrote_to_santa", true)
        ->assertJsonPath("participants.{$silent->hash}.wrote_to_santa", false);

    // Nothing about the santa it went to
    expect(array_keys($panel->json("participants.{$writer->hash}")))->toBe(['hash', 'name', 'email', 'mail', 'report', 'wrote_to_santa']);
});
