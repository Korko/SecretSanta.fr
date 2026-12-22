<?php

declare(strict_types=1);

use App\Exceptions\SolverException;
use App\Models\Draw;
use App\Models\Exclusion;
use App\Models\Participant;

it("throws an exception and records nothing when there's no solution", function (array $participants): void {
    expect(fn (): Draw => createServiceDraw($participants))->toThrow(SolverException::class)
        ->and(Draw::query()->count())->toBe(0)
        ->and(Participant::query()->count())->toBe(0)
        ->and(Exclusion::query()->count())->toBe(0);
})->with('invalid participants list');
