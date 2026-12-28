<?php

declare(strict_types=1);

use Illuminate\Support\Arr;

// The site speaks the language of the browser. A text forgotten in one of them shows in English there, or as its key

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

test('the FAQ answers as many questions in the three languages', function (string $language): void {
    $questions = fn (string $language): array => array_map(count(...), siteTexts($language)['faq']['questions']);

    expect($questions($language))->toBe($questions('fr'));
})->with(['en', 'de']);
