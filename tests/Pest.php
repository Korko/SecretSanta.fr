<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Models\Participant;
use App\Services\DrawFormHandler;
use DG\BypassFinals;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\TestCase;

// Allows Mockery to mock our final classes
BypassFinals::enable();

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

uses(Tests\TestCase::class)->in('Feature');
uses(DatabaseMigrations::class, DatabaseTransactions::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

/*expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});*/

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function prepareAjax($headers = []): TestCase
{
    $headers += [
        'Accept' => 'application/json',
        'X-Requested-With' => 'XMLHttpRequest',
        'X-DRAW-SECRET' => base64_encode(DrawCrypt::getSecret()),
    ];

    return test()->withHeaders($headers);
}

function ajaxPost($url, array $postArgs = [], $headers = []): TestResponse
{
    return prepareAjax($headers)->json('POST', $url, $postArgs);
}

function ajaxGet($url, $headers = []): TestResponse
{
    return prepareAjax($headers)->json('GET', $url);
}

function ajaxDelete($url, $headers = []): TestResponse
{
    return prepareAjax($headers)->json('DELETE', $url);
}

// What the home page sends, for the organizer taking part. A field given as null is left out, like a box left unticked
function drawForm(array $overrides = []): array
{
    return array_filter([
        'participant-organizer' => '1',
        'participants' => generateParticipants(3),
        'title' => 'this is a test',
        'content-email' => 'test mail {SANTA} => {TARGET}',
        'data-expiration' => now()->addDays(2)->toDateString(),
        ...$overrides,
    ], fn (mixed $value): bool => $value !== null);
}

// The same, sent by an organizer who doesn't take part
function outsiderForm(array $overrides = []): array
{
    return drawForm([
        'participant-organizer' => null,
        'organizer' => ['name' => 'foo', 'email' => 'foo@foobar.com'],
        ...$overrides,
    ]);
}

// Draws whose pairs a test knows

// The first participant gives to the second, and so on, the last one to the first
function drawInCircle(int $count, array $attributes = []): Draw
{
    return drawAs([...range(1, $count - 1), 0], $attributes);
}

// The first two give to each other, and so do the last two
function drawInPairs(): Draw
{
    return drawAs([1, 0, 3, 2]);
}

/** @param  list<int>  $targets  who each participant gives to, by their positions */
function drawAs(array $targets, array $attributes = []): Draw
{
    $draw = Draw::factory()->hasParticipants(count($targets))->create($attributes);
    foreach ($targets as $santa => $target) {
        $draw->participants[$target]->santa()->associate($draw->participants[$santa])->save();
    }

    return $draw->fresh();
}

// The link one of the participants got, as pasted by an administrator or in /fix
function participantLink(Draw $draw): string
{
    return URL::signedRoute('dearSanta', ['participant' => $draw->participants->last()->hash]).'#'.base64_encode(DrawCrypt::getSecret());
}

// What a browser does with the link of an email: the page, then its data, with the secret after the # and no other
function openLink(string $link): TestResponse
{
    [$url, $secret] = explode('#', $link);
    expect(preg_match('/ data-url="([^"]+)"/', test()->get($url)->assertSuccessful()->getContent(), $data))->toBe(1);

    DrawCrypt::setSecret(random_bytes(16));

    return ajaxGet(html_entity_decode($data[1]), ['X-DRAW-SECRET' => $secret]);
}

// From their page: a message to their santa, a gift idea for someone else than their target, their withdrawal

function writeToSanta(Participant $participant, string $content): void
{
    ajaxPost(URL::signedRoute('dearSanta.contact', ['participant' => $participant]), ['content' => $content])->assertSuccessful();
}

function giveIdea(Participant $sender, Participant $recipient, string $content): void
{
    ajaxPost(URL::signedRoute('dearSanta.suggest', ['participant' => $sender]), ['recipient' => $recipient->hash, 'content' => $content])->assertSuccessful();
}

function withdraw(Participant $participant): void
{
    ajaxPost(URL::signedRoute('dearSanta.withdraw', ['participant' => $participant]))->assertSuccessful();
}

function createServiceDraw($participants): Draw
{
    return (new DrawFormHandler)
        ->withParticipants($participants)
        ->withExpiration(date('Y-m-d', strtotime('+2 days')))
        ->withTitle('test mail {SANTA} => {TARGET} title')
        ->withBody('test mail {SANTA} => {TARGET} body')
        ->save();
}

// What the recipient reads: the HTML part, its entities decoded, then the text one
function mailParts(MailMessage $mail): array
{
    return [
        'html' => html_entity_decode((string) $mail->render(), ENT_QUOTES),
        'text' => view($mail->view[1], $mail->data())->render(),
    ];
}

// The cells of the tables written by a command: a row per line, the headers included
function commandTables(string $command, array $arguments = []): array
{
    expect(Artisan::call($command, $arguments))->toBe(0);

    $lines = explode("\n", (string) preg_replace('/\e\[[\d;]*m/', '', Artisan::output()));

    return array_values(array_map(
        fn (string $line): array => array_map(mb_trim(...), array_slice(explode('|', $line), 1, -1)),
        array_filter(str_replace('│', '|', $lines), fn (string $line): bool => str_contains($line, '|'))
    ));
}

// The rows of a CSV sent or downloaded, as a spreadsheet reads them (RFC 4180), or else its comments, which start with #.
// It starts with a BOM, for Excel
function csvRows(string $csv, bool $comments = false): array
{
    expect($csv)->toStartWith("\xEF\xBB\xBF");

    return array_values(array_filter(
        array_map(fn (string $line): array => str_getcsv($line, escape: ''), explode("\n", mb_substr($csv, 1))),
        fn (array $row): bool => str_starts_with((string) $row[0], '#') === $comments
    ));
}

// Everyone gives to one other person and is given to by one
function expectValidPairs(Draw $draw, int $count): void
{
    $participants = $draw->participants()->with('target')->get();
    expect($participants)->toHaveCount($count)
        ->and($participants->map(fn (Participant $participant): int => $participant->target->id)->unique())->toHaveCount($count)
        ->and($participants->every(fn (Participant $participant): bool => $participant->target->isNot($participant)))->toBeTrue();
}

function generateParticipants(int $totalParticipants, bool $withExclusions = true): array
{
    $participants = [];
    for ($i = 0; $i < $totalParticipants; $i++) {
        $participants[] = [
            'name' => fake()->unique()->name(),
            'email' => fake()->unique()->safeEmail(),
            'target' => ($i === 0) ? $totalParticipants - 1 : $i - 1,
        ];
    }

    return $withExclusions ? formatParticipants($participants) : $participants;
}

/**
 * Expected $participants array format:
 *
 * $participants = [
 *  [
 *      'name'   => 'foo',
 *      'email'  => 'test@test.com',
 *      'target' => 1,
 *  ],
 *  [
 *      'name'   => 'bar',
 *      'email'  => 'test2@test.com',
 *      'target' => 2,
 *  ],
 *  [
 *      'name'   => 'foobar',
 *      'email'  => 'test3@test.com',
 *      'target' => 0,
 *  ],
 * ];
 */
function formatParticipants($participants): array
{
    return array_map(function (int|string $idx) use ($participants) {
        if (isset($participants[$idx]['target'])) {
            $participants[$idx] += [
                // Remove the keys and cast as string to simulate an html form submission
                'exclusions' => array_values(
                    array_map(strval(...),
                        // Get all the participants idx but the current one and the target
                        // (this participant will only draw their target and nobody else)
                        array_diff(array_keys($participants), [$idx], [$participants[$idx]['target']])
                    )
                ),
            ];
        }

        return $participants[$idx];
    }, array_keys($participants));
}

pest()->extend(Tests\TestCase::class)->use(RefreshDatabase::class)->in('Browser');
