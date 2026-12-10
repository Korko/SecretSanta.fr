<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\DeliveryStatus;
use App\Models\Mail;
use App\Services\EmailClient;
use App\Services\MailTracker;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Queue\Queueable;

final class ParseBounces implements ShouldQueue
{
    use Queueable;

    // Most bounces come back within minutes (the inbox is read every minute): past that, no news means it got there
    public const int RECEIVED_AFTER_MINUTES = 15;

    public function handle(EmailClient $emailClient, MailTracker $tracker): void
    {
        // Taken before reading: a bounce arriving during the run is only vouched for by the next one
        $startedAt = CarbonImmutable::now();
        $unseenMails = $emailClient->getUnseenMails(1000);

        foreach ($unseenMails as $unseenMail) {
            try {
                // Left unread as is, for whoever it is meant for: no report, no flag
                if (! $tracker->isOwnMail($unseenMail)) {
                    continue;
                }

                $deleteEmail = $tracker->isEmailReceived($unseenMail);

                $tracker->handle($unseenMail);

                if ($deleteEmail) {
                    $emailClient->delete($unseenMail);
                } else {
                    $emailClient->trash($unseenMail);
                }
            } catch (ModelNotFoundException) {
                // The email was already changed or something
                $emailClient->delete($unseenMail);
            } catch (Exception $exception) {
                // Unexpected (the mailbox, the database...): reported once, then left in the inbox to be looked at
                report($exception);
                rescue(fn () => $emailClient->markAsSeen($unseenMail));
            }
        }

        $this->markReceived($startedAt);
    }

    // Only once the inbox was read through, here: a stalled or failing job leaves mails as sent, never received
    private function markReceived(CarbonImmutable $checkedAt): void
    {
        Mail::query()
            ->where('delivery_status', DeliveryStatus::Sent->value)
            ->where('updated_at', '<=', $checkedAt->subMinutes(self::RECEIVED_AFTER_MINUTES))
            ->lazyById()
            ->each(fn (Mail $mail) => $mail->markAsReceived());

        // Delayed, and the server would have bounced it by now if it had given up: delivered after all
        Mail::query()
            ->where('delivery_status', DeliveryStatus::Delayed->value)
            ->where('retry_until', '<=', $checkedAt->subMinutes(self::RECEIVED_AFTER_MINUTES))
            ->lazyById()
            ->each(fn (Mail $mail) => $mail->markAsReceived());
    }
}
