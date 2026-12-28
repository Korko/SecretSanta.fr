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

    // What the sender of a message or a gift idea may be told, and is pushed when it happens: whether it left, no more.
    // Not whether it got there, bounced or was read: that would help find out who their santa is, and only the organizer can fix it
    public function isVisibleToSender(): bool
    {
        return in_array($this, [self::Created, self::Sending, self::Sent], true);
    }

    // How the sender sees it: once sent, it stays so whatever happens
    public function forSender(): self
    {
        return $this->isVisibleToSender() ? $this : self::Sent;
    }
}
