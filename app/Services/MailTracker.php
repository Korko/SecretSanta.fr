<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Mail as MailModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Webklex\PHPIMAP\Address;
use Webklex\PHPIMAP\Message as EmailMessage;

final class MailTracker
{
    private const string BOUNCE = 'bounce';

    private const string CONFIRM = 'confirm';

    public function getBounceReturnPath(MailModel $mail): string
    {
        return str_replace('*', self::BOUNCE.'-'.$mail->notification, config()->string('mail.return_path'));
    }

    public function getConfirmReturnPath(MailModel $mail): string
    {
        return str_replace('*', self::CONFIRM.'-'.$mail->notification, config()->string('mail.return_path'));
    }

    public function handle(EmailMessage $unseenMail): void
    {
        $mail = $this->getMailFromEmail($unseenMail);

        if ($this->isEmailReceived($unseenMail)) {
            $mail->markAsRead();
        } elseif ($this->isDeliveryDelayed($unseenMail)) {
            $mail->markAsDelayed($this->getRetryUntil($unseenMail));
        } elseif ($this->isBounce($unseenMail)) {
            $mail->markAsError($this->getErrorCode($unseenMail));
        }

        // Anything else at the return path (an anti-spam asking to prove we're human, someone replying to it)
        // proves neither a reception nor a failure: the status stays
    }

    // Sent to one of our return paths: anything else in the inbox (another instance's return paths sharing it) is none of our business
    public function isOwnMail(EmailMessage $message): bool
    {
        return in_array($this->getNotificationType($message), [self::BOUNCE, self::CONFIRM], true)
            && ! empty($this->getNotificationId($message));
    }

    // A delivery status notification (RFC 3464), or an older style bounce: those still come from the mailer daemon
    public function isBounce(EmailMessage $message): bool
    {
        if (preg_match('/^Content-Type:\s*message\/delivery-status\b/mi', $message->getRawBody()) === 1) {
            return true;
        }

        $sender = $message->getFrom()->first();

        return $sender instanceof Address && in_array(mb_strtolower($sender->mailbox), ['mailer-daemon', 'postmaster'], true);
    }

    // The enhanced status code of the failed delivery (RFC 3463, "5.1.1"): the Status field, or the one quoted in
    // the Diagnostic-Code ("smtp; 550 5.1.1 ..."). Only the code: the rest quotes the address and the remote server
    public function getErrorCode(EmailMessage $message): ?string
    {
        $body = $message->getRawBody();

        if (preg_match('/^Status:\s*([45]\.\d{1,3}\.\d{1,3})\b/mi', $body, $matches) === 1
            || preg_match('/^Diagnostic-Code:[^\r\n]*?\b([45]\.\d{1,3}\.\d{1,3})\b/mi', $body, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    public function isEmailReceived(EmailMessage $message): bool
    {
        $header = $message->getHeader();
        $autoSubmitted = (string) $header?->get('auto_submitted');

        return
            $this->getNotificationType($message) === self::CONFIRM ||
            $header?->has('x_autoreply') ||
            $header?->has('x_autorespond') ||
            str_contains($autoSubmitted, 'auto-replied (vacation)') ||
            str_contains($autoSubmitted, 'auto-replied (zimbra');
    }

    // Delivery status notification (RFC 3464) saying the server keeps trying: "delayed", unless a recipient also "failed"
    public function isDeliveryDelayed(EmailMessage $message): bool
    {
        $body = $message->getRawBody();

        return preg_match('/^Action:\s*delayed\b/mi', $body) === 1
            && preg_match('/^Action:\s*failed\b/mi', $body) !== 1;
    }

    // When the server gives up retrying, if the report says so (RFC 3464 Will-Retry-Until, an RFC 5322 date)
    public function getRetryUntil(EmailMessage $message): ?CarbonImmutable
    {
        if (preg_match('/^Will-Retry-Until:\s*([^\r\n]+)/mi', $message->getRawBody(), $matches) !== 1) {
            return null;
        }

        // A trailing comment ("(UTC)") is allowed by RFC 5322, not by the date parser
        $date = mb_trim((string) preg_replace('/\(.*\)/', '', $matches[1]));

        return rescue(fn (): CarbonImmutable => CarbonImmutable::parse($date), report: false);
    }

    private function getMailFromEmail(EmailMessage $unseenMail): MailModel
    {
        $notificationId = $this->getNotificationId($unseenMail);

        throw_if(empty($notificationId), ModelNotFoundException::class);

        return MailModel::query()->where('notification', $notificationId)->firstOrFail();
    }

    private function getNotificationType(EmailMessage $message): ?string
    {
        $type = $this->parseRecipient($message)[0] ?? null;

        return is_string($type) ? $type : null;
    }

    private function getNotificationId(EmailMessage $message): ?string
    {
        $id = $this->parseRecipient($message)[1] ?? null;

        return is_string($id) ? $id : null;
    }

    /** @return array<int, mixed> */
    private function parseRecipient(EmailMessage $message): array
    {
        return $this->parseReturnPath(
            $this->getFirstRecipientAddress($message)
        );
    }

    private function getFirstRecipientAddress(EmailMessage $message): string
    {
        $recipient = $message->getTo()->first();

        return $recipient instanceof Address ? Str::before($recipient->mailbox, '@') : '';
    }

    /** @return array<int, mixed> */
    private function parseReturnPath(string $returnPath): array
    {
        return array_values((array) sscanf(
            $returnPath,
            str_replace('*', '%[a-z]-%s', config()->string('mail.return_path'))
        ));
    }
}
