<?php

declare(strict_types=1);

return [
    'report' => [
        'question' => 'A problem?',
        'not_participating' => 'I never asked to take part',
        'cancel' => 'Cancel the report',
        'sent' => [
            'not_me' => '{organizer} was told by email that this email wasn\'t for you, to fix the address.',
            'not_participating' => '{organizer} was told by email that you are not taking part.',
        ],
    ],
    'email' => [
        'open' => 'Change address',
        'new' => 'New address',
        'send_code' => 'Get a code',
        'code' => 'Code sent to :email:',
        'confirm' => 'Confirm',
        'code_sent' => 'A code has just been sent to **:email**. Type it here to confirm the change.',
        'changed' => 'Your emails will now go to **:email**. Your target\'s name has just been sent there again.',
        'wrong_code' => 'This code is not the right one.',
        'expired' => 'This code is no longer valid, ask for a new one.',
        'same' => 'This is already your address.',
    ],
    'withdraw' => [
        'button' => 'I no longer want to take part',
        'done' => 'Your Secret Santa got a new target and **:organizer**, who organizes the event, has been told. This page will no longer work.',
        'blocked' => 'Your withdrawal would give someone a person they excluded. Ask :organizer to remove you from their organizer page.',
    ],
    'suggestion' => [
        'recipient' => 'For whom?',
        'choose' => 'Choose a participant',
        'content' => 'Your idea',
        'placeholder' => 'She loves board games...',
        'send' => 'Send the idea',
        'list' => 'Ideas sent',
    ],
];
