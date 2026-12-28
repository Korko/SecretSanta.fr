<?php

declare(strict_types=1);

use App\Channels\TrackedMailChannel;
use App\Enums\DeliveryStatus;
use App\Events\MailStatusUpdated;
use App\Models\Draw;
use App\Models\Mail;
use App\Notifications\OrganizerRecap;
use App\Notifications\TargetDrawn;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;

it('sends each email to its participant alone, asking for its bounces and receipts on return paths of its own', function (): void {
    config(['mail.return_path' => 'santa-*@example.com']);
    $participants = Draw::factory()->hasParticipants(3)->create()->participants;

    $sent = resolve(Mailer::class)->getSymfonyTransport()->messages()->map(fn (SentMessage $message): array => [
        array_map(fn (Address $address): string => $address->getAddress(), $message->getEnvelope()->getRecipients()),
        // Where the servers send the bounces
        $message->getEnvelope()->getSender()->getAddress(),
        ...array_map(
            fn (string $header): ?string => $message->getOriginalMessage()->getHeaders()->get($header)?->getBodyAsString(),
            ['X-Confirm-Reading-To', 'Return-Receipt-To', 'Disposition-Notification-To']
        ),
    ]);

    expect($sent->all())->toBe($participants->map(function ($participant): array {
        $receipts = '<santa-confirm-'.$participant->mail->notification.'@example.com>';

        return [[$participant->email], 'santa-bounce-'.$participant->mail->notification.'@example.com', $receipts, $receipts, $receipts];
    })->all());
});

// Until then nothing followed it
it('follows the recap of a draw made before recaps were, from its next sending', function (): void {
    $draw = Draw::factory()->create(['organizer_participates' => false]);
    $draw->mail()->delete();

    $draw->fresh()->notify(new OrganizerRecap($draw->fresh()));
    $draw->fresh()->notify(new OrganizerRecap($draw->fresh()));

    // The same mail both times
    expect($draw->fresh()->mail->delivery_status)->toBe(DeliveryStatus::Sent)
        ->and(Mail::query()->count())->toBe(1);
});

it('marks a mail as failed whatever stopped its sending, not only the SMTP session', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();

    $mailer = Mockery::mock(Mailer::class);
    $mailer->shouldReceive('send')->andThrow(new RuntimeException('DKIM key unreadable'));
    $factory = Mockery::mock(MailFactory::class);
    $factory->shouldReceive('mailer')->andReturn($mailer);

    expect(fn (): mixed => new TrackedMailChannel($factory, resolve(Markdown::class))->send($participant, new TargetDrawn))
        ->toThrow(RuntimeException::class, 'DKIM key unreadable');

    expect($participant->mail->fresh()->delivery_status)->toBe(DeliveryStatus::Error);
});

// What each piece of news makes of a mail, for each status it may have by then
it('moves a mail on with the news it gets, unless what it knows is worth more', function (string $news, array $expected): void {
    Event::fake([MailStatusUpdated::class]);
    $mail = Draw::factory()->create()->mail;

    $statuses = [];
    foreach (array_keys($expected) as $known) {
        Mail::query()->whereKey($mail->id)->update(['delivery_status' => $known]);
        $mail->fresh()->{$news}();
        $statuses[$known] = $mail->fresh()->delivery_status->value;
    }

    expect($statuses)->toBe($expected);
})->with([
    'created again' => ['markAsCreated', ['created' => 'created', 'sending' => 'created', 'sent' => 'created', 'error' => 'created', 'delayed' => 'created', 'received' => 'created', 'read' => 'created']],
    'being sent' => ['markAsSending', ['created' => 'sending', 'sending' => 'sending', 'sent' => 'sending', 'error' => 'sending', 'delayed' => 'sending', 'received' => 'sending', 'read' => 'read']],
    'sent' => ['markAsSent', ['created' => 'created', 'sending' => 'sent', 'sent' => 'sent', 'error' => 'error', 'delayed' => 'delayed', 'received' => 'received', 'read' => 'read']],
    'delayed' => ['markAsDelayed', ['created' => 'delayed', 'sending' => 'delayed', 'sent' => 'delayed', 'error' => 'error', 'delayed' => 'delayed', 'received' => 'delayed', 'read' => 'read']],
    'bounced' => ['markAsError', ['created' => 'error', 'sending' => 'error', 'sent' => 'error', 'error' => 'error', 'delayed' => 'error', 'received' => 'error', 'read' => 'error']],
    'not bounced for a while' => ['markAsReceived', ['created' => 'created', 'sending' => 'sending', 'sent' => 'received', 'error' => 'error', 'delayed' => 'received', 'received' => 'received', 'read' => 'read']],
    'read' => ['markAsRead', ['created' => 'read', 'sending' => 'read', 'sent' => 'read', 'error' => 'read', 'delayed' => 'read', 'received' => 'read', 'read' => 'read']],
]);

it('does not overwrite a reception written meanwhile by another instance', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();

    // The worker's instance, kept during the whole SMTP session
    $stale = Mail::query()->findOrFail($participant->mail->id);
    $stale->markAsSending();

    // Meanwhile, the recipient opens their page
    Mail::query()->findOrFail($participant->mail->id)->markAsRead();

    Event::fake([MailStatusUpdated::class]);
    $stale->markAsSent();
    $stale->markAsDelayed();
    $stale->markAsSending();

    expect($participant->mail->fresh()->delivery_status)->toBe(DeliveryStatus::Read)
        ->and($stale->delivery_status)->toBe(DeliveryStatus::Read);
    Event::assertNotDispatched(MailStatusUpdated::class);
});

it('broadcasts a status change only once its transaction is committed', function (): void {
    Notification::fake();
    $participant = Draw::factory()->hasParticipants(3)->create()->participants->first();
    Event::fake([MailStatusUpdated::class]);

    DB::transaction(function () use ($participant): void {
        // A change: an unchanged status is not broadcast at all
        $participant->mail->markAsError();
        Event::assertNotDispatched(MailStatusUpdated::class);
    });

    Event::assertDispatched(MailStatusUpdated::class);
});

it('broadcasts each step of a mail, once', function (): void {
    $mail = Draw::factory()->create()->mail;
    Event::fake([MailStatusUpdated::class]);

    foreach (['markAsSending', 'markAsSent', 'markAsDelayed', 'markAsReceived', 'markAsRead', 'markAsError', 'markAsCreated'] as $steps => $step) {
        $mail->fresh()->{$step}();
        Event::assertDispatchedTimes(MailStatusUpdated::class, $steps + 1);
    }

    // The page reloaded, the same bounce reported twice: nothing new
    $mail->fresh()->markAsRead();
    $mail->fresh()->markAsRead();
    Event::assertDispatchedTimes(MailStatusUpdated::class, 8);

    $mail->fresh()->markAsError('5.1.1');
    $mail->fresh()->markAsError('5.1.1');
    Event::assertDispatchedTimes(MailStatusUpdated::class, 9);
});

it('forgets why a mail bounced once it is sent again or read after all', function (string $news): void {
    $mail = Draw::factory()->create()->mail;
    $mail->markAsError('5.1.1');

    $mail->fresh()->{$news}();

    expect($mail->fresh()->error_code)->toBeNull();
})->with(['markAsCreated', 'markAsSending', 'markAsRead']);

it('keeps the address refused by the mail server out of the log', function (): void {
    $logged = [];
    Log::listen(function (MessageLogged $log) use (&$logged): void {
        $logged[] = $log;
    });

    report(new UnexpectedResponseException('Expected response code "250" but got code "550", with message "550 5.1.1 <someone@example.com>: User unknown".', 550));

    expect($logged)->toHaveCount(1)
        ->and($logged[0]->message.$logged[0]->context['exception'])->not->toContain('someone@example.com')
        // The rest says what happened
        ->and($logged[0]->message)->toContain('User unknown');
});
