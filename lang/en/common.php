<?php

declare(strict_types=1);

return [
    'internal' => 'An error occurred',

    'copy_failed' => 'Could not copy: copy :text by hand',
    'copied' => 'Copied to clipboard',

    'fetcher' => [
        'load' => 'Load',
        'loading' => 'Loading...',
    ],

    'form' => [
        'send' => 'Send',
        'sending' => 'Sending',
        'sent' => 'Sent',
        'reset' => 'Start a new draw',
    ],

    'modal' => [
        'close' => 'Close',
    ],

    'email' => [
        'redo' => 'Resend',
        'status' => [
            'created' => 'Waiting to be sent',
            'sending' => 'Sending',
            'sent' => 'Sent',
            'error' => 'Error',
            'delayed' => 'Delayed, retrying',
            'received' => 'Received',
            'read' => 'Read',
        ],
        'recent' => 'You cannot resend the same email so quickly',
        // Why it bounced, when the delivery report says (BounceReason)
        'bounce' => [
            'address' => 'This address doesn\'t exist: fix it',
            'full' => 'Mailbox full: send it again later',
            'refused' => 'Refused by the recipient\'s server, the address isn\'t the problem',
        ],
    ],

    'csv' => [
        'generated' => 'File generated on :date on :app (:url)',
        'usage' => 'This file can be used to prefill the participants and their exclusions',
    ],
    'confirm' => [
        'type' => 'To confirm, type “{word}”',
        'cancel' => 'Cancel',
    ],
    // The popups (partials/notify.js): a title saying what happened, a tag saying what it does
    'notify' => [
        'noted' => 'Got it',
        'home' => 'Back to the home page',
        'close' => 'Close',
        'fix' => 'Fix it',
        'understood' => 'Understood',
        'enter_code' => 'Enter the code',
        'fixed_organizer' => 'Address fixed',
        'resent_organizer' => 'Email sent again',
        'code_sent' => 'Code sent',
        'email_changed' => 'Address changed',
        'idea_sent' => 'Your idea is on its way',
        'withdrawn' => 'You no longer take part',
        'deleted' => 'Data deleted',
        'edited' => 'Changes saved',
        'link_used' => 'This link was already used',
        'good_to_know' => 'Good to know',
        'error' => [
            'title' => 'That didn\'t work',
            'body' => 'Something went wrong on our side. Please try again in a few minutes.',
        ],
    ],
];
