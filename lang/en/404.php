<?php

declare(strict_types=1);

return [
    'title' => 'Oops, this page does not exist',
    'eyebrow' => 'Error 404',
    'body' => 'The link may be incomplete. Or the event is over: everything is deleted one month after its date, or earlier if the organizer asked for it.',
    'help_title' => 'Looking for your Secret Santa page?',
    'help' => 'The link is in the email you received when the draw was made.',
    'caption' => 'The cat was here…',
    'alt' => 'A Christmas tree knocked over on the living room floor, and a black cat walking away as if nothing happened.',
    'go' => 'Organize a draw',
    // A participant's link from before their address was corrected (RefuseReplacedLink). body: also what an action answers
    'replaced' => [
        'title' => 'This link has been replaced',
        'eyebrow' => 'Previous link',
        'body' => 'A new link was sent after a change of email address. The previous one no longer works: use the one from the latest email you received.',
        'help_title' => 'That latest email did not arrive?',
        'help' => 'Check your spam folder, or ask the organizer to send it to you again.',
    ],
];
