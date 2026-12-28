<?php

declare(strict_types=1);

use App\Enums\ReportReason;
use App\Notifications\DearSanta;
use App\Notifications\GiftSuggestion;
use App\Notifications\OrganizerEmailChanged;
use App\Notifications\OrganizerLinkReplaced;
use App\Notifications\OrganizerRecap;
use App\Notifications\ParticipantEmailCode;
use App\Notifications\ParticipantReported;
use App\Notifications\ParticipantWithdrew;
use App\Notifications\TargetChanged;
use App\Notifications\TargetDrawn;
use App\Notifications\TargetMessages;
use App\Notifications\TargetRenamed;
use App\Notifications\TargetWithdrawn;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Every email of the site, about a draw where all that people type (names, title, texts, place) is the given text.
 *
 * @return list<MailMessage>
 */
function everyMail(string $typed): array
{
    test()->travelTo('2026-12-01 18:30');
    $draw = drawInCircle(4, [
        'mail_title' => $typed, 'mail_body' => "{$typed}\n{$typed}", 'organizer_name' => $typed,
        'location' => $typed, 'budget' => '15.5', 'expires_at' => '2026-12-24',
    ]);
    $draw->participants->each->update(['name' => $typed]);
    [$santa, $target, , $other] = $draw->participants;
    // The emails about a target hold what they wrote and were given
    writeToSanta($target, $typed);
    test()->travelTo('2026-12-02 09:05');
    giveIdea($other, $target, $typed);

    $mails = [
        new TargetDrawn()->toMail($santa),
        new TargetChanged()->toMail($santa),
        new TargetWithdrawn()->toMail($santa),
        new TargetMessages()->toMail($santa),
        new TargetRenamed($typed, $typed)->toMail($santa),
        new DearSanta($target->dearSantas()->sole())->toMail($santa),
        new GiftSuggestion($target->receivedSuggestions()->sole())->toMail($santa),
        new ParticipantEmailCode($typed, '012345')->toMail(new AnonymousNotifiable),
        new OrganizerRecap($draw)->toMail($draw),
        new OrganizerEmailChanged($draw, 'new@example.com')->toMail(new AnonymousNotifiable),
        new OrganizerLinkReplaced($draw->id, $typed)->toMail(new AnonymousNotifiable),
        new ParticipantWithdrew($typed)->toMail($draw),
        ...array_map(fn (ReportReason $reason): MailMessage => new ParticipantReported($typed, 'zoe@example.com', $reason)->toMail($draw), ReportReason::cases()),
    ];

    // The recap comes within their target for an organizer taking part
    $draw->organizer_participant_id = $santa->id;
    $draw->save();
    $mails[] = new TargetDrawn()->toMail($santa->fresh());

    // None is left out: every view is the one of an email above
    $views = array_map(fn (string $file): string => 'emails.'.basename($file, '.blade.php'), glob(resource_path('views/emails/*.blade.php')));
    expect(array_values(array_unique(array_merge(...array_column($mails, 'view')))))
        ->toEqualCanonicalizing(array_values(array_diff($views, ['emails.layout', 'emails.layout_plain'])));

    return $mails;
}

// All that is read in an email, line by line: its subject, then its two parts
function mailLines(MailMessage $mail): array
{
    ['html' => $html, 'text' => $text] = mailParts($mail);

    return array_map(trim(...), explode("\n", implode("\n", [$mail->subject, strip_tags(Str::after($html, '</head>')), $text])));
}

// The worker renders the emails in the language of the request (see QueueLocaleTest)
it('translates every sentence of every email', function (): void {
    Notification::fake();
    $mails = [];
    foreach (['fr', 'en', 'de'] as $locale) {
        App::setLocale($locale);
        $mails[] = array_map(mailLines(...), everyMail('Zoé'));
    }

    // One that reads the same in the three languages was left as it is, or shows its key.
    // What people typed, the name of the site and its address are not to translate
    foreach (array_map(null, ...$mails) as $languages) {
        $same = str_replace(['Zoé', 'SecretSanta.fr', config('app.name'), config('app.url')], '', array_intersect(...$languages));
        expect(preg_grep('/\pL/u', $same))->toBe([]);
    }
});

it('fills in the names, the dates and the numbers in every email', function (string $locale): void {
    Notification::fake();
    App::setLocale($locale);

    // "Hello :name"
    foreach (everyMail('Zoé') as $mail) {
        expect(preg_grep('/(?<!\w):[a-z]/', mailLines($mail)))->toBe([]);
    }
})->with(['fr', 'en', 'de']);

it('writes the dates and the budget the way of each language', function (string $locale, array $values): void {
    Notification::fake();
    App::setLocale($locale);

    // The event, its budget, and when the target wrote and was given an idea
    foreach ($values as $value) {
        expect(mailParts(everyMail('Zoé')[0])['text'])->toContain("{$value}\n");
    }
})->with([
    'fr' => ['fr', ['jeudi 24 décembre 2026', "15,50\u{A0}€", '1 décembre 2026 18:30', '2 décembre 2026 09:05']],
    'en' => ['en', ['Thursday December 24, 2026', '€15.50', 'December 1, 2026 6:30 PM', 'December 2, 2026 9:05 AM']],
    'de' => ['de', ['Donnerstag 24. Dezember 2026', "15,50\u{A0}€", '1. Dezember 2026 18:30', '2. Dezember 2026 09:05']],
]);

it('shows what people typed as they typed it', function (): void {
    Notification::fake();
    $typed = "<u>Zoé</u> & l'été";

    foreach ($mails = everyMail($typed) as $mail) {
        // Escaped, and only once
        expect((string) $mail->render())->toContain(e($typed))
            ->not->toContain('<u>')
            ->not->toContain(e(e($typed)));

        // No HTML entity outside of the HTML part
        expect(mailParts($mail)['text'])->toContain($typed)
            ->and($mail->subject.mailParts($mail)['text'])->not->toMatch('/&#?\w+;/');
    }

    // The message of the organizer keeps its lines
    expect((string) $mails[0]->render())->toContain(e($typed)."<br />\n".e($typed));
});

// The organizer's target email holds their recap: nobody to report to, their page has no such button
it('does not ask the organizer to report to the organizer', function (): void {
    Notification::fake();
    $draw = createServiceDraw(generateParticipants(3));
    [$organizer, $other] = $draw->participants;

    foreach (['html', 'text'] as $part) {
        expect(mailParts(new TargetDrawn()->toMail($organizer))[$part])->not->toContain(trans('emails.target_drawn.report'))
            ->toContain(trans('emails.organizer.eyebrow'))
            ->and(mailParts(new TargetDrawn()->toMail($other))[$part])->toContain(trans('emails.target_drawn.report'))
            ->not->toContain(trans('emails.organizer.eyebrow'));
    }
});

// Someone may use another person's address as the organizer's, to spam: they can delete the draw or tell us
it('tells the organizer how to delete a draw they did not make, or report it', function (): void {
    Notification::fake();
    config(['app.email' => 'abuse@example.com']);
    $draw = createServiceDraw(generateParticipants(3));
    [$organizer, $other] = $draw->participants;

    foreach ([new TargetDrawn()->toMail($organizer), new OrganizerRecap($draw)->toMail($draw)] as $mail) {
        expect((string) $mail->render())->toContain('mailto:abuse@example.com')->toContain(e(trans('organizer.purge.button')))
            ->and(mailParts($mail)['text'])->toContain('abuse@example.com')->toContain(trans('organizer.purge.button'));
    }

    expect((string) new TargetDrawn()->toMail($other)->render())->not->toContain('abuse@example.com');
});

it('quotes every line of what people wrote in the text part of the emails', function (): void {
    Notification::fake();
    // Unquoted, the end of a message could pass for a text of the site
    $typed = "Hello\r\n\r\nYour draw\nis cancelled\u{2028}bye";
    $quoted = "> Hello\n> \n> Your draw\n> is cancelled\n> bye";

    $draw = drawInCircle(4, ['mail_body' => $typed]);
    [$santa, $target, , $other] = $draw->participants;
    writeToSanta($target, $typed);
    giveIdea($other, $target, $typed);

    foreach ([new TargetDrawn, new TargetMessages, new DearSanta($target->dearSantas()->sole()), new GiftSuggestion($target->receivedSuggestions()->sole())] as $notification) {
        $text = mailParts($notification->toMail($santa->fresh()))['text'];

        // As many times as it was written: the target email comes with what the target wrote and was given
        expect(mb_substr_count($text, $quoted))->toBe(mb_substr_count($text, 'Hello'))->toBeGreaterThan(0);
    }
});
