<?php

declare(strict_types=1);

return [
    'organizer' => [
        'email' => 'Organizer email address',
    ],

    'participants' => [
        'import' => 'Import from a file',
        'importing' => 'Importing',
    ],

    'participant' => [
        'name' => [
            'label' => 'Name or nickname',
            'placeholder' => 'e.g. Paul or Korko',
        ],
        'email' => [
            'label' => 'Email address',
            'placeholder' => 'e.g. michael@aol.com',
            'suggest' => 'Did you mean :email?',
        ],
        'exclusions' => [
            'label' => 'Exclusions',
            'placeholder' => 'No exclusion',
            'noOptions' => 'Empty list',
            'noResult' => 'No result',
            'both' => 'Both ways: click to apply one way only',
            'oneWay' => 'One way only: click to apply both ways',
            'derived' => 'Added from :name\'s row',
            'removeDerived' => 'Stop excluding this way (:name keeps a one-way exclusion)',
            'remove' => 'Remove the exclusion :name',
            'help' => 'An exclusion applies both ways: the arrow on each tag limits it to one way (imported ones keep the file\'s direction).',
        ],
        'add' => 'Add a participant',
    ],

    'csv' => [
        'title' => 'Import a list of participants from a CSV file',
        'help' => 'How to create a CSV file with :excel Microsoft Office Excel :elink or :calc LibreOffice Calc :elink',
        'format' => 'For your CSV file to work, here is the expected format:',
        'column1' => 'Participant name',
        'column2' => 'Email address',
        'column3' => 'Exclusions (comma-separated names)',
        'warning' => 'Warning, importing this data will remove the participants already entered.',
        'cancel' => 'Cancel',
        'import' => 'Import',
        'importError' => [
            'title' => 'Import failed',
            'body' => 'The file could not be imported. Check its format, then try again.',
        ],
        'importSuccess' => 'List imported',
        'analyzing' => 'Loading...',
    ],

    'k' => [
        // Why the draw failed (DrawTracking::REASON_*), shown by randomForm.vue
        'failed' => [
            'title' => 'The draw could not be made',
            'no_solution' => 'No draw fits all the exclusions. Remove a few of them, then run the draw again.',
            'limit' => 'This link for a bigger draw has already been used or is not valid. The usual participants limit applies.',
            'error' => 'Something went wrong on our side. Your participants are still here: run the draw again in a few minutes.',
        ],
        'stepsNav' => 'Go to a step of the form',
        'stepsShort' => [
            'one' => 'Participants',
            'two' => 'Message',
            'three' => 'Big day',
        ],
        'steps' => [
            'one' => 'The participants',
            'two' => 'The message',
            'three' => 'The big day',
        ],
        'you' => 'You, the organizer',
        'person' => 'Person {n}',
        'participate' => [
            'label' => 'I take part in the draw too',
            'help' => 'You are then drawn like everyone else. Uncheck if you organize without taking part: you will only get the summary.',
        ],
        'remove' => 'Remove {name}',
        'removeN' => 'Remove participant {n}',
        'eventLabel' => 'Name of your event',
        'eventPlaceholder' => 'e.g. Family Christmas at Martin\'s',
        'messageLabel' => 'Message to the participants',
        'messagePlaceholder' => 'Hi {SANTA}! For Christmas at Martin\'s, your target is {TARGET}. Can\'t wait to see your gifts!',
        'insert' => 'Insert:',
        'insertSanta' => 'the name of the person receiving the email',
        'insertTarget' => 'the name of their target',
        'inserted' => '{word} inserted in the message',
        'date' => 'Date of the event',
        'location' => 'Location',
        'budget' => 'Budget per gift, in €',
        'optional' => '(optional)',
        'locationPlaceholder' => 'e.g. at Martin\'s',
        'dayHelp' => 'The date can be changed later. Until then, a dedicated page gives you the summary of the participants. All stored data is deleted one month later.',
        'submit' => 'Start the draw!',
        'sending' => 'Drawing…',
        'restart' => 'Start over',
        'reset' => 'Reset the form',
        'resetConfirm' => 'Clear the whole form (participants, organizer, message…)? This cannot be undone.',
        'resetDone' => 'Form reset',
        'newDraw' => 'Organize another draw',
        'seal' => 'Kept secret by SecretSanta.fr: your data is encrypted and never shared.',
        'solving' => 'Drawing in progress… Emails go out as soon as it is done.',
        'success' => 'Here we go! Every participant gets their email within the next few minutes.',
        'organizerEmail' => 'Your email goes to {email}.',
    ],
];
