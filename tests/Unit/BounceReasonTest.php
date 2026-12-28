<?php

declare(strict_types=1);

use App\Enums\BounceReason;

it('tells what the organizer can do from the code of a bounce', function (?string $code, ?BounceReason $reason): void {
    expect(BounceReason::fromCode($code))->toBe($reason);
})->with([
    'no such mailbox' => ['5.1.1', BounceReason::Address],
    'no such domain' => ['5.1.2', BounceReason::Address],
    'malformed address' => ['5.1.3', BounceReason::Address],
    'mailbox moved' => ['5.1.6', BounceReason::Address],
    'domain that takes no mail' => ['5.1.10', BounceReason::Address],
    'domain not found' => ['5.4.4', BounceReason::Address],
    'mailbox disabled' => ['5.2.1', BounceReason::Address],
    'mailbox full' => ['5.2.2', BounceReason::MailboxFull],
    'given up after a full mailbox' => ['4.2.2', BounceReason::MailboxFull],
    'refused as spam' => ['5.7.1', BounceReason::Refused],
    'refused after an SPF failure' => ['5.7.23', BounceReason::Refused],
    'our own sender address' => ['5.1.8', null],
    'our own sender address, malformed' => ['5.1.7', null],
    'too long for that mailbox' => ['5.2.3', null],
    'server not taking mail' => ['5.3.2', null],
    'too big' => ['5.3.4', null],
    'network failure' => ['4.4.1', null],
    'a success' => ['2.0.0', null],
    'not a code' => ['550', null],
    'more than the code' => ['550 5.1.1 unknown', null],
    'none' => [null, null],
]);
