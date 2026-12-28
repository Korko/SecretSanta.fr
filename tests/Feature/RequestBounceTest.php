<?php

declare(strict_types=1);

use App\Enums\DeliveryStatus;
use App\Events\MailStatusUpdated;
use App\Jobs\CleanTrash;
use App\Jobs\ParseBounces;
use App\Models\Draw;
use App\Models\Mail;
use App\Services\EmailClient;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Webklex\PHPIMAP\Message;
use Webklex\PHPIMAP\Support\MessageCollection;

beforeEach(function (): void {
    config(['mail.return_path' => 'santa-*@example.com']);
});

// A message as the bounce mailbox gives it. Bounces come from the mailer daemon: anything else says so with $from
function imapMessage(string $to, array $headers = [], string $body = '', string $from = 'MAILER-DAEMON'): Message
{
    $headers = ['From' => $from.'@mx.example.com', 'To' => $to.'@example.com', ...$headers];
    $lines = array_map(fn (string $name, string $value): string => $name.': '.$value, array_keys($headers), $headers);

    return Message::fromString(implode("\r\n", $lines)."\r\n\r\n".$body);
}

// A delivery status notification (RFC 3464) as it comes in the bounce mailbox, the way Postfix writes it
function deliveryReport(string $action, string $status, string $diagnostic = '', string $retryUntil = ''): string
{
    return "--b\r\nContent-Type: text/plain\r\n\r\nThis is the mail system.\r\n--b\r\nContent-Type: message/delivery-status\r\n\r\n"
        ."Reporting-MTA: dns; mx.example.com\r\n\r\nFinal-Recipient: rfc822; x@example.com\r\nAction: {$action}\r\n"
        .($status !== '' ? "Status: {$status}\r\n" : '').($diagnostic !== '' ? "Diagnostic-Code: {$diagnostic}\r\n" : '')
        .($retryUntil !== '' ? "Will-Retry-Until: {$retryUntil}\r\n" : '').'--b--';
}

// Runs the bounce job on these messages: what became of each one, null when left in the inbox as is
function parseBounces(Message ...$messages): array
{
    $outcomes = array_fill(0, count($messages), null);

    $client = Mockery::mock(EmailClient::class);
    $client->shouldReceive('getUnseenMails')->andReturn(MessageCollection::make($messages));
    foreach (['delete', 'trash', 'markAsSeen'] as $outcome) {
        $client->shouldReceive($outcome)->andReturnUsing(function (Message $message) use ($outcome, $messages, &$outcomes): void {
            $outcomes[array_search($message, $messages, true)] = $outcome;
        });
    }

    app()->instance(EmailClient::class, $client);
    app()->call([new ParseBounces, 'handle']);

    return $outcomes;
}

// Any tracked mail, just sent: here, the one of a recap
function sentMail(): Mail
{
    $mail = Draw::factory()->create()->mail;
    $mail->updateDeliveryStatus(DeliveryStatus::Sent);

    return $mail;
}

it('learns from what comes back to its return paths', function (string $path, array $headers, string $body, string $from, DeliveryStatus $status, string $outcome): void {
    $mail = sentMail();

    expect(parseBounces(imapMessage('santa-'.$path.'-'.$mail->notification, $headers, $body, $from)))->toBe([$outcome])
        ->and($mail->fresh()->delivery_status)->toBe($status);
})->with([
    'a read receipt' => ['confirm', [], 'Displayed', 'someone', DeliveryStatus::Read, 'delete'],
    'an auto-reply' => ['bounce', ['X-Autoreply' => 'yes'], 'On holiday', 'someone', DeliveryStatus::Read, 'delete'],
    'an auto-response' => ['bounce', ['X-Autorespond' => 'Re: Secret Santa'], 'On holiday', 'someone', DeliveryStatus::Read, 'delete'],
    'a vacation reply' => ['bounce', ['Auto-Submitted' => 'auto-replied (vacation)'], 'On holiday', 'someone', DeliveryStatus::Read, 'delete'],
    'a Zimbra vacation reply' => ['bounce', ['Auto-Submitted' => 'auto-replied (zimbra; vacation)'], 'On holiday', 'someone', DeliveryStatus::Read, 'delete'],
    // Reports are auto-replied too (RFC 3834), and not all of them come from the mailer daemon
    'a failure report' => ['bounce', ['Auto-Submitted' => 'auto-replied'], deliveryReport('failed', '5.1.1'), 'bounces', DeliveryStatus::Error, 'trash'],
    'a delay report' => ['bounce', ['Auto-Submitted' => 'auto-replied'], deliveryReport('delayed', '4.4.7'), 'MAILER-DAEMON', DeliveryStatus::Delayed, 'trash'],
    'a delay for a recipient, a failure for another' => ['bounce', [], deliveryReport('delayed', '4.4.7').deliveryReport('failed', '5.1.1'), 'MAILER-DAEMON', DeliveryStatus::Error, 'trash'],
    'an old style bounce' => ['bounce', [], 'This is the qmail-send program.', 'MAILER-DAEMON', DeliveryStatus::Error, 'trash'],
    'an old style bounce from the postmaster' => ['bounce', [], 'Undeliverable', 'postmaster', DeliveryStatus::Error, 'trash'],
    // Proves neither a reception nor a failure
    'an anti-spam asking for a human' => ['bounce', [], 'Click below to confirm you are not a robot.', 'challenge', DeliveryStatus::Sent, 'trash'],
    'a message without a sender' => ['bounce', ['From' => ''], 'Hello', '', DeliveryStatus::Sent, 'trash'],
]);

it('keeps the code of a bounce, and nothing else of the report', function (string $report, ?string $code): void {
    $mail = sentMail();

    parseBounces(imapMessage('santa-bounce-'.$mail->notification, [], $report));

    expect($mail->fresh())->delivery_status->toBe(DeliveryStatus::Error)->error_code->toBe($code);
})->with([
    'from its status' => [deliveryReport('failed', '5.1.1', 'smtp; 550 5.7.1 <x@example.com>: Recipient address rejected'), '5.1.1'],
    'from its diagnostic without a status' => [deliveryReport('failed', '', 'smtp; 552 5.2.2 <x@example.com>: Mailbox full'), '5.2.2'],
    'none in the report' => [deliveryReport('failed', ''), null],
    'not a report' => ['This is the qmail-send program.', null],
]);

it('tells the organizer why an email bounced, until it is sent again', function (): void {
    Notification::fake();
    $draw = Draw::factory()->hasParticipants(3)->create();
    $participant = $draw->participants->first();
    $participant->mail->markAsError('5.1.1');

    // The reason only: the code is for the administrator (secretsanta:list-draw)
    $panel = fn (): array => ajaxGet(URL::signedRoute('organizerPanel.fetch', ['draw' => $draw]))->json("participants.{$participant->hash}.mail");
    expect($panel())->toMatchArray(['delivery_status' => 'error', 'bounce_reason' => 'address'])->not->toHaveKey('error_code');

    // The same live
    $live = fn (): array => json_decode((string) json_encode(new MailStatusUpdated($participant->mail->fresh())->broadcastWith()), true);
    expect($live())->toMatchArray(['id' => $participant->mail->id, 'delivery_status' => 'error', 'bounce_reason' => 'address'])
        ->and(array_keys($live()))->toBe(['id', 'delivery_status', 'bounce_reason', 'updated_at']);

    $participant->mail->markAsCreated();
    expect($panel())->toMatchArray(['delivery_status' => 'created', 'bounce_reason' => null])
        ->and($live())->toMatchArray(['delivery_status' => 'created', 'bounce_reason' => null]);
});

it('leaves alone, unread, what is not sent to its own return paths', function (): void {
    $mail = sentMail();

    expect(parseBounces(
        // Another instance sharing the inbox, even about a notification it happens to know
        imapMessage('newsanta-bounce-'.$mail->notification, [], deliveryReport('failed', '5.1.1')),
        imapMessage('contact'),
        imapMessage('santa-other-'.$mail->notification, [], deliveryReport('failed', '5.1.1')),
        imapMessage('', ['To' => '']),
    ))->toBe([null, null, null, null])
        ->and($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Sent);

    // Nor does it stop there
    expect(parseBounces(imapMessage('contact'), imapMessage('santa-bounce-'.$mail->notification, [], deliveryReport('failed', '5.1.1'))))->toBe([null, 'trash'])
        ->and($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Error);
});

it('deletes what comes back about an email it no longer knows', function (): void {
    $mail = sentMail();

    expect(parseBounces(
        imapMessage('santa-bounce-of-a-deleted-draw', [], deliveryReport('failed', '5.1.1')),
        imapMessage('santa-bounce-'.$mail->notification, [], deliveryReport('failed', '5.1.1')),
    ))->toBe(['delete', 'trash'])
        ->and($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Error);
});

it('reports an unexpected error once, leaves the email aside and goes on with the next ones', function (): void {
    Exceptions::fake();
    $mail = sentMail();

    $broken = Mockery::mock(Message::class);
    $broken->shouldReceive('getTo')->andThrow(new RuntimeException('IMAP gone'));

    // Seen: not fetched again every minute
    expect(parseBounces($broken, imapMessage('santa-confirm-'.$mail->notification)))->toBe(['markAsSeen', 'delete'])
        ->and($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Read);

    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'IMAP gone');
    Exceptions::assertReportedCount(1);
});

it('tracks the organizer recap like the target emails', function (): void {
    ajaxPost('/', outsiderForm())->assertSuccessful();

    $draw = Draw::query()->sole();
    expect($draw->mail->delivery_status)->toBe(DeliveryStatus::Sent)
        ->and($draw->organizerReceived())->toBeFalse();

    parseBounces(imapMessage('santa-confirm-'.$draw->mail->notification));

    expect($draw->fresh()->organizerReceived())->toBeTrue();
});

// No bounce 15 min after it was sent: received, but only vouched for by a run that read the inbox through
it('marks sent mails received once a successful check ran long enough after them', function (): void {
    $mail = sentMail();

    $this->travel(14)->minutes();
    parseBounces();
    expect($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Sent);

    $this->travel(1)->minutes();
    $failing = Mockery::mock(EmailClient::class);
    $failing->shouldReceive('getUnseenMails')->andThrow(new RuntimeException('IMAP down'));
    app()->instance(EmailClient::class, $failing);
    expect(fn () => app()->call([new ParseBounces, 'handle']))->toThrow(RuntimeException::class, 'IMAP down')
        ->and($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Sent);

    parseBounces();
    expect($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Received);
});

it('does not vouch for the mails that got old while it was reading the inbox', function (): void {
    $mail = sentMail();
    $this->travel(10)->minutes();

    // Their bounces may have come in since
    $slow = Mockery::mock(EmailClient::class);
    $slow->shouldReceive('getUnseenMails')->andReturnUsing(function (): MessageCollection {
        $this->travel(10)->minutes();

        return MessageCollection::make();
    });
    app()->instance(EmailClient::class, $slow);
    app()->call([new ParseBounces, 'handle']);

    expect($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Sent);
});

it('calls a delayed mail received once the server would have bounced it', function (string $retryUntil, int $days): void {
    $mail = sentMail();
    $report = deliveryReport('delayed', '4.4.7', '', str_replace(['{yesterday}', '{in 2 days}', '{in 6 days}'], [now()->subDay()->toRfc2822String(), now()->addDays(2)->toRfc2822String(), now()->addDays(6)->toRfc2822String()], $retryUntil));
    parseBounces(imapMessage('santa-bounce-'.$mail->notification, [], $report));

    $this->travel($days)->days();
    $this->travel(14)->minutes();
    parseBounces();
    expect($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Delayed);

    $this->travel(1)->minutes();
    parseBounces();
    expect($mail->fresh()->delivery_status)->toBe(DeliveryStatus::Received);
})->with([
    'date given' => ['{in 2 days} (UTC)', 2],
    'no date' => ['', 5],
    'not a date' => ['whenever', 5],
    'date past' => ['{yesterday}', 5],
    'date beyond what servers do' => ['{in 6 days}', 5],
]);

it('empties the trash of the bounces kept for a week', function (): void {
    [$first, $second] = [imapMessage('santa-bounce-1'), imapMessage('santa-bounce-2')];

    $client = Mockery::mock(EmailClient::class);
    $client->shouldReceive('getOldMails')->with(7, Mockery::any())->andReturn(MessageCollection::make([$first, $second]));
    $client->shouldReceive('delete')->once()->with($first);
    $client->shouldReceive('delete')->once()->with($second);
    app()->instance(EmailClient::class, $client);

    app()->call([new CleanTrash, 'handle']);
});
