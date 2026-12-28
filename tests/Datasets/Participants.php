<?php

declare(strict_types=1);

// Should return an array of sets which is an array of arguments and should also be an array of participants which is an array of fields
// So return [[[['name' => '']]]]

// Invalid list when there's no solution
dataset('invalid participants list', fn (): array => [
    [[
        ['name' => uniqid(), 'email' => 'test@test.com', 'exclusions' => [2]],
        ['name' => uniqid(), 'email' => 'test2@test.com', 'exclusions' => [0, 2]],
        ['name' => uniqid(), 'email' => 'test3@test.com', 'exclusions' => [1]],
    ]],
]);
