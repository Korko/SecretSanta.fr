<?php

declare(strict_types=1);

use App\Enums\BounceReason;
use App\Enums\ReportReason;
use App\Models\DrawTracking;
use Illuminate\Support\Arr;
use Symfony\Component\Finder\Finder;

// The site speaks the language of its domain. A text forgotten in one of them shows in English there, or as its key

/** @return array<string, mixed> the content of lang/<language>/<file>.php, by file */
function siteTexts(string $language): array
{
    $files = glob(dirname(__DIR__, 2)."/lang/{$language}/*.php");

    return array_combine(
        array_map(fn (string $file): string => basename($file, '.php'), $files),
        array_map(fn (string $file): array => require $file, $files),
    );
}

test('every text exists in the three languages', function (string $language): void {
    $keys = function (string $language): array {
        $texts = siteTexts($language);
        // The questions of the FAQ are keys themselves, and Laravel's own messages are not ours to translate
        unset($texts['faq']['questions']);
        $texts['validation'] = ['custom' => $texts['validation']['custom']];

        return array_keys(Arr::dot($texts));
    };

    expect($keys($language))->toEqualCanonicalizing($keys('fr'));
})->with(['en', 'de']);

// The tests read the texts by their key, for a rewording not to break them: a mistyped one would look right to them
test('every text the site asks for exists', function (): void {
    $root = dirname(__DIR__, 2);
    $texts = siteTexts('fr');
    $asked = [];
    foreach (Finder::create()->files()->name(['*.php', '*.vue', '*.js'])->in(["{$root}/app", "{$root}/bootstrap", "{$root}/resources"])->exclude(['cache', 'langs']) as $source) {
        // trans('key'), @lang('key') or $t(isOver() ? 'key' : 'key') up to its last parenthesis, keypath="key"
        preg_match_all('/(?:@lang|\b(?:trans|__|get|t))(\((?:[^()]++|(?1))*+\))|keypath="[^"]*"/', $source->getContents(), $calls);
        // Not the keys completed by a reason ('organizer.report.' + report), see below
        preg_match_all('/[\'"]((?:'.implode('|', array_keys($texts)).')\.[\w.-]*[a-zA-Z\d])[\'"]/', implode("\n", $calls[0]), $keys);
        array_push($asked, ...$keys[1]);
    }

    $missing = array_filter($asked, function (string $key) use ($texts): bool {
        [$file, $name] = explode('.', $key, 2);

        return ! Arr::has($texts[$file], $name);
    });
    expect($asked)->not->toBeEmpty()
        ->and(array_values($missing))->toBe([]);
});

// The page completes the key with what the server answers: a new reason without its text would show as its key
test('every reason has its text', function (string $file, string $group, array $reasons): void {
    expect(Arr::get(siteTexts('fr')[$file], $group))->toHaveKeys($reasons);
})->with([
    'why an email bounced' => ['common', 'email.bounce', array_column(BounceReason::cases(), 'value')],
    'why a draw failed' => ['form', 'k.failed', [DrawTracking::REASON_NO_SOLUTION, DrawTracking::REASON_LIMIT, DrawTracking::REASON_ERROR]],
    'what a participant reported, on their page' => ['dearsanta', 'report.sent', array_column(ReportReason::cases(), 'value')],
    'the same on the panel' => ['organizer', 'report', array_column(ReportReason::cases(), 'value')],
    'what the organizer can do about it' => ['organizer', 'report.help', array_column(ReportReason::cases(), 'value')],
    'the same in what waits for them' => ['pages', 'organizer', array_map(fn (ReportReason $reason): string => 'todo_'.$reason->value, ReportReason::cases())],
]);

test('the FAQ answers as many questions in the three languages', function (string $language): void {
    $questions = fn (string $language): array => array_map(count(...), siteTexts($language)['faq']['questions']);

    expect($questions($language))->toBe($questions('fr'));
})->with(['en', 'de']);
