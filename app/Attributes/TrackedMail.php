<?php

declare(strict_types=1);

namespace App\Attributes;

use App\Models\Draw;
use App\Models\Mail;
use App\Models\Participant;
use Attribute;
use LogicException;
use ReflectionClass;
use ReflectionProperty;

// A notification sent through TrackedMailChannel, and the mail that stores its delivery status.
// $from is read on the notification: "dearSanta.mail" is its dearSanta property's mail, "draw.recapMail()" calls recapMail()
// on its draw. Without it, the mail is the participant's own: the santa's target email
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TrackedMail
{
    public function __construct(public ?string $from = null) {}

    // The tracked mail of this notification to this notifiable, or null if it is not tracked
    public static function of(object $notification, Participant|Draw $notifiable): ?Mail
    {
        $attribute = (new ReflectionClass($notification))->getAttributes(self::class)[0] ?? null;
        if ($attribute === null) {
            return null;
        }

        return $attribute->newInstance()->resolve($notification, $notifiable);
    }

    private function resolve(object $notification, Participant|Draw $notifiable): Mail
    {
        if ($this->from === null) {
            throw_unless($notifiable instanceof Participant, LogicException::class, $notification::class.' is sent to participants only');

            return $notifiable->mail;
        }

        [$property, $path] = explode('.', $this->from, 2) + [1 => null];
        $value = (new ReflectionProperty($notification, $property))->getValue($notification);

        foreach ($path === null ? [] : explode('.', $path) as $segment) {
            $value = str_ends_with($segment, '()') ? $value->{substr($segment, 0, -2)}() : $value->{$segment};
        }

        throw_unless($value instanceof Mail, LogicException::class, $notification::class.': '.$this->from.' is not a mail');

        return $value;
    }
}
