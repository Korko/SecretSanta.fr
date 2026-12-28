<?php

declare(strict_types=1);

use App\Enums\BounceReason;
use App\Enums\ReportReason;
use App\Models\DrawTracking;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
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

/**
 * The keys in trans('key'), @lang('key'), $t(isOver() ? 'key' : 'key') and keypath="key". One completed with what the
 * server answers ('organizer.report.' + report) stops there, at its last dot or underscore
 *
 * @return list<string>
 */
function askedTexts(): array
{
    $root = dirname(__DIR__, 2);
    $files = implode('|', array_keys(siteTexts('fr')));
    $asked = [];
    foreach (Finder::create()->files()->name(['*.php', '*.vue', '*.js'])->in(["{$root}/app", "{$root}/bootstrap", "{$root}/resources"])->exclude(['cache', 'langs']) as $source) {
        // Each call up to its last parenthesis, then what it holds
        preg_match_all('/(?:@lang|\b(?:trans|__|get|t))(\((?:[^()]++|(?1))*+\))|keypath="[^"]*"/', $source->getContents(), $calls);
        preg_match_all("/['\"]((?:{$files})\.[\w.-]*)(?=['\"$])/", implode("\n", $calls[0]), $keys);
        array_push($asked, ...$keys[1]);
    }

    return array_values(array_unique($asked));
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
    $texts = siteTexts('fr');
    $missing = array_filter(askedTexts(), function (string $key) use ($texts): bool {
        [$file, $name] = explode('.', $key, 2);

        // Those completed by a reason: see below
        return ! Str::endsWith($key, ['.', '_']) && ! Arr::has($texts[$file], $name);
    });

    expect(array_values($missing))->toBe([]);
});

// It would still be translated, and sent to every browser
test('no text is left from what the site no longer shows', function (): void {
    $texts = siteTexts('fr');
    // Laravel asks for these itself
    unset($texts['pagination']);
    $texts['validation'] = ['custom' => $texts['validation']['custom']];

    // The text itself, its whole group ('faq.questions') or the beginning of its key
    $asked = array_map(fn (string $key): string => Str::endsWith($key, ['.', '_']) ? $key : $key.'.', askedTexts());
    $left = array_filter(array_keys(Arr::dot($texts)), fn (string $key): bool => ! Str::startsWith($key.'.', $asked));

    expect(array_values($left))->toBe([]);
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
