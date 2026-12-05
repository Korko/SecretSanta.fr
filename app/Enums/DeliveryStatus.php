<?php

declare(strict_types=1);

namespace App\Enums;

enum DeliveryStatus: string
{
    case Created = 'created';
    case Sending = 'sending';
    case Sent = 'sent';
    case Error = 'error';
    // A server reported a delay and keeps trying (RFC 3464 "Action: delayed"): not an error yet
    case Delayed = 'delayed';
    // No bounce for a while after it was sent, as checked by the bounce job: it got there, most likely
    case Received = 'received';
    // Confirmed: the recipient replied, visited their page, or an auto-reply came back
    case Read = 'read';

    // What the sender of a message or a gift idea may be told as is, and pushed when it happens: whether it left and got there.
    // Not when it was read (that would tell who their santa is), nor that it bounced (only the organizer can fix that)
    public function isVisibleToSender(): bool
    {
        return in_array($this, [self::Created, self::Sending, self::Sent, self::Received], true);
    }

    // How the sender sees it: a read mail is a received one, no more, a bounce or a delay still a sent one
    public function forSender(): self
    {
        return match ($this) {
            self::Read => self::Received,
            self::Error, self::Delayed => self::Sent,
            default => $this,
        };
    }
}
