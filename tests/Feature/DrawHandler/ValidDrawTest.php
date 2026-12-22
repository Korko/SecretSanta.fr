<?php

declare(strict_types=1);

use App\Models\Participant;
use App\Services\DrawFormHandler;

it('gives everyone the only target their exclusions leave them', function (): void {
    // Eight of them: a draw without the exclusions would hardly ever be this one
    $participants = generateParticipants(8);

    $draw = createServiceDraw($participants);

    expect($draw->participants->map(fn (Participant $participant): string => $participant->target->name)->all())
        ->toBe(array_map(fn (array $participant): string => $participants[$participant['target']]['name'], $participants));
});

it('expires a week from today by default, like any draw', function (): void {
    $draw = (new DrawFormHandler)
        ->withParticipants(generateParticipants(3, false))
        ->withTitle('{TARGET}')
        ->withBody('{TARGET}')
        ->save();

    expect($draw->fresh()->expires_at->toDateTimeString())->toBe(now()->addDays(7)->format('Y-m-d 00:00:00'));
});
