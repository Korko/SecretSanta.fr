<?php

declare(strict_types=1);

return [
    'url' => 'Link received by a participant by email',
    'fix' => 'Fix',
    'fix_title' => 'Fix the organizer\'s address',
    'fix_same_browser' => 'You started a draw from this browser on {date}.',
    'fix_other_draw' => 'Fix the address of another draw',
    'eventDetails' => [
        'locationPlaceholder' => 'E.g. at Grandma\'s',
        'saved' => 'Event day details saved',
    ],
    'reveal' => [
        'done' => 'Targets revealed to you only on :date. Participants only see that you viewed them.',
        'expired' => 'The event is over: every participant\'s target is now visible.',
        'show' => 'Show targets',
        'hide' => 'Hide targets',
    ],
    'list' => [
        'target' => 'Target',
        'name' => 'Name',
        'email' => 'Email address',
        'caption' => 'List of participants',
        'resend_failed' => 'Resend failed emails (:count)',
    ],
    'up_and_sent' => 'Successfully updated!',
    'renamed' => 'Name changed, their Santa was told',
    'rename' => [
        'title' => 'Rename :name',
        'body' => 'Their Santa will be told the new name by email. Targets do not change.',
        'ok' => 'Rename',
        'done' => 'Renamed to :name',
    ],
    'cannot_withdraw' => 'Unable to remove :name without giving someone a person they excluded',
    'cannot_restore' => 'Unable to bring :name back without giving someone a person they excluded',
    'withdrawn' => ':name no longer takes part in the event.',
    'deleted' => 'All the event\'s data has been deleted.',
    'download' => [
        // The final CSV availability is computed in the background (ComputeNextSolvable)
        'computing' => 'Computing: the completed summary will be offered here if possible.',
    ],
    'purge' => [
        'button' => 'Delete everything',
    ],
    'report' => [
        'refused_email' => 'This address reported not taking part in this event: enter another one.',
        'not_me' => 'Wrong recipient',
        'not_participating' => 'Not taking part',
        'help' => [
            'not_me' => 'Whoever received this email says it wasn\'t for them: fix the address (they saw the target, you can also remove and add them again).',
            'not_participating' => 'This person says they are not taking part: you can remove them from the event.',
        ],
    ],
    'edit' => [
        'warning' => 'A randomly chosen participant may get a new target. The draw took place {when}: the older it is, the more inconvenient for that person, who may already have bought their gift.',
        'add' => 'Add',
        'new' => 'new',
        'undo' => 'Undo',
        'multi' => 'Change several participants at once',
        'validate' => 'Confirm ({add} added, {remove} removed)',
        'cancel' => 'Discard changes',
        'done' => 'The participants concerned have been notified by email.',
        'confirm_multi' => [
            'title' => 'Confirm the changes?',
            'body' => '{add} added and {remove} removed. Each person whose target changes will receive a single email. This action cannot be undone.',
        ],
    ],
    // Withdrew from their page, kept aside: the organizer can bring them back
    'withdrawn' => [
        'title' => 'Withdrawals',
        'button' => 'Bring back',
        'prompt_title' => 'Bring {name} back?',
        'prompt_body' => '{name} will be back in the draw with their exclusions and get their target at this address (fix it if someone else had got their email). Another person will change target.',
        'ok' => 'Bring back',
        'done' => '{name} takes part again',
    ],
    'withdraw' => [
        'button' => 'Remove',
    ],
    'expired' => 'Your event is over ({expires_at}). Some actions are no longer available, such as resending the target name to a participant.',
    'force' => [
        'title' => 'Force the removal?',
        'body' => 'You can force it: the exclusions will be ignored for this change, and a secret santa may get a person they had excluded.',
    ],
];
