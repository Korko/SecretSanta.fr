<?php

declare(strict_types=1);

use App\Models\Draw;
use App\Services\ParticipantsEditor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

// What every change of participants relies on, wherever it is asked from: the organizer panel (RequestOrganizerTest,
// WithdrawalTest), the participant pages (RequestDearSantaTest) or the commands (CommandsTest)

// How it works is public: with always the same choice, anyone could tell who gives to them
test('nobody can guess who gives to someone put in the draw', function (Closure $makeDraw, Closure $putZoe, int $choices): void {
    Notification::fake();
    $draw = $makeDraw();

    // Undone and done again until each choice came up, which takes a few tries: a hundred would be for one that can't
    $santas = [];
    for ($tries = 0; $tries < 100 && count($santas) < $choices; $tries++) {
        DB::beginTransaction();
        $putZoe($draw->fresh());
        $santas[$draw->participants()->get()->firstWhere('name', 'Zoé')->santa_id] = true;
        DB::rollBack();
    }

    expect($santas)->toHaveCount($choices);
})->with([
    'someone added' => [
        fn (): Draw => drawInCircle(3),
        fn (Draw $draw) => new ParticipantsEditor($draw)->apply([], [['name' => 'Zoé', 'email' => 'zoe@example.com']]),
        3,
    ],
    'someone back from a withdrawal' => [
        function (): Draw {
            $draw = drawInCircle(4);
            $draw->participants->first()->update(['name' => 'Zoé']);
            new ParticipantsEditor($draw)->withdraw($draw->participants->first());

            return $draw;
        },
        fn (Draw $draw) => new ParticipantsEditor($draw)->apply([], [], [$draw->withdrawnParticipants()->sole()]),
        3,
    ],
    'the one left of two giving to each other' => [
        function (): Draw {
            $draw = drawInPairs();
            $draw->participants->first()->update(['name' => 'Zoé']);

            return $draw;
        },
        fn (Draw $draw) => new ParticipantsEditor($draw)->apply([$draw->participants->get(1)], []),
        2,
    ],
]);

test('a change starts from the pairs as they are, not as they were when the page was loaded', function (): void {
    Notification::fake();
    $draw = drawInCircle(5);
    [, $second, $third] = $draw->participants;

    new ParticipantsEditor($draw->fresh())->apply([$third], []);
    // The second one gave to the third: their santa must not get that one
    new ParticipantsEditor($draw)->apply([$second], []);

    expectValidPairs($draw, 3);
});

test('someone already gone cannot be removed again', function (): void {
    Notification::fake();
    $draw = drawInCircle(5);
    [$participant] = $draw->participants;
    new ParticipantsEditor($draw)->withdraw($participant);

    expect(fn () => new ParticipantsEditor($draw)->apply([$participant], []))->toThrow(ModelNotFoundException::class);

    // Nor deleted, when the organizer may still bring them back
    expect($participant->fresh()->withdrawn_at)->not->toBeNull();
    expectValidPairs($draw, 4);
});
