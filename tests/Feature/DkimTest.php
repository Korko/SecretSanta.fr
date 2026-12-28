<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Models\Participant;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;

// The "dkim" mailer, used once its key, selector and domain are set (config/mail.php): it signs, then MAIL_MAILER sends

it('signs each email, still sent from the return path its bounces come back to', function (): void {
    $key = (string) tempnam(sys_get_temp_dir(), 'dkim');
    openssl_pkey_export_to_file(openssl_pkey_new(['private_key_bits' => 1024]), $key, 'the passphrase');
    config([
        'mail.default' => 'dkim',
        'mail.mailers.dkim.mailer' => 'array',
        'mail.dkim_private_key' => $key,
        'mail.dkim_passphrase' => 'the passphrase',
        'mail.dkim_domain' => 'example.org',
        'mail.dkim_selector' => 'santa',
        'mail.return_path' => 'santa-*@example.com',
    ]);
    $sent = [];
    Event::listen(function (MessageSent $event) use (&$sent): void {
        $sent[$event->sent->getEnvelope()->getRecipients()[0]->getAddress()] = $event->sent;
    });

    $participants = Draw::factory()->hasParticipants(3)->create()->participants;
    File::delete($key);

    expect($sent)->toHaveCount(3)
        ->and((string) resolve(Mailer::class)->getSymfonyTransport())->toBe('dkim+array');
    $participants->each(function (Participant $participant) use ($sent): void {
        $mail = $sent[$participant->email];

        expect($mail->getEnvelope()->getSender()->getAddress())->toBe('santa-bounce-'.$participant->mail->notification.'@example.com')
            ->and($mail->toString())->toMatch('/^DKIM-Signature: v=1; q=dns\/txt; a=rsa-sha256;/m')
            ->toContain('d=example.org;')
            ->toContain('s=santa;');
    });
});
