<?php

declare(strict_types=1);

use App\Models\DearSanta;
use App\Models\Draw;
use App\Models\GiftSuggestion;
use App\Models\Mail;
use App\Models\Participant;
use Illuminate\Support\Facades\Notification;

it('keeps excluded participants when one is deleted', function (): void {
    $draw = Draw::factory()->hasParticipants(4)->create();
    [$a, $b, $c] = $draw->participants->all();
    $a->exclusions()->attach($b);
    $c->exclusions()->attach($a);

    $a->delete();

    expect(Participant::query()->whereKey([$b->id, $c->id])->count())->toBe(2)
        ->and($c->exclusions()->count())->toBe(0);
});

it('deletes what a participant wrote and was given, not the ideas they gave', function (): void {
    Notification::fake();
    [$leaving, , $other] = drawInCircle(4)->participants;
    writeToSanta($leaving, 'What size are you?');
    giveIdea($other, $leaving, 'A scarf');
    giveIdea($leaving, $other, 'A board game');

    $leaving->delete();

    // Still of use to the santa who got it, from nobody now
    expect(GiftSuggestion::query()->sole()->only(['mail_body', 'sender_id']))->toBe(['mail_body' => 'A board game', 'sender_id' => null])
        ->and(DearSanta::query()->count())->toBe(0)
        // The delivery of what is gone goes too. Left: the recap, the target of the three others, and that idea
        ->and(Mail::query()->count())->toBe(5);
});
