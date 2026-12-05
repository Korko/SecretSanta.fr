<?php

declare(strict_types=1);

return [
    'url' => 'Link received by a participant by email',
    'fix' => 'Fix',
    'fix_title' => 'Fix the organizer\'s address',
    // Taking part, the organizer's panel also holds their participant page
    'sections' => [
        'participation' => 'Your participation',
        'organization' => 'Organizing the event',
    ],
    'eventDetails' => [
        'location' => 'Location (optional)',
        'locationPlaceholder' => 'E.g. at Grandma\'s',
        'budget' => 'Budget per gift, in € (optional)',
        'saved' => 'Event day details saved',
    ],
    'date' => [
        'label' => 'Event date',
        'help' => 'The event data will be deleted on {deleted_at}.',
    ],
    'reveal' => [
        'button' => 'Reveal targets to me',
        'done' => 'Targets revealed to you only on :date. Participants only see that you viewed them.',
        'expired' => 'The event is over: every participant\'s target is now visible.',
        'show' => 'Show targets',
        'hide' => 'Hide targets',
        'confirm' => [
            'title' => 'Reveal who gives to whom, to you only?',
            'body' => 'Only you will see each participant\'s target, useful in case of delivery issues or to organize other events. Participants won\'t see the targets, but their page will show that you viewed them. This is irreversible.',
            'ok' => 'Reveal',
            'cancel' => 'Cancel',
            'value' => 'Reveal targets to me',
            'help' => 'Type "[+!:verification]" below to confirm.',
        ],
    ],
    'list' => [
        'target' => 'Target',
        'name' => 'Name',
        'email' => 'Email address',
        'status' => 'Email delivery status',
        'caption' => 'List of participants',
        'withdraw' => 'Remove',
        'resend_failed' => 'Resend failed emails (:count)',
        'received_count' => ':received/:total participants read their email (reply, page visit or acknowledgement)',
        'wrote_count' => ':wrote/:total participants wrote to their Secret Santa',
        'wrote' => 'Wrote to their Santa',
        'wrote_help' => 'This person sent at least one message to their Secret Santa from their page',
    ],
    'up_and_sent' => 'Successfully updated!',
    'renamed' => 'Name changed, their Santa was told',
    'rename' => [
        'button' => 'Change the name',
        'title' => 'Rename :name',
        'body' => 'Their Santa will be told the new name by email. Targets do not change.',
        'ok' => 'Rename',
        'cancel' => 'Cancel',
        'done' => 'Renamed to :name',
    ],
    'cannot_withdraw' => 'Unable to remove :name without giving someone a person they excluded',
    'cannot_restore' => 'Unable to bring :name back without giving someone a person they excluded',
    'withdrawn' => ':name no longer takes part in the event.',
    'deleted' => 'All the event\'s data has been deleted.',
    'download' => [
        'button' => 'Download the summary',
        'button-tooltip' => [
            'title' => 'Summary',
            'content' => 'This is the data as you entered it when the event was generated. Only email addresses may have changed, to reflect the changes you made here.',
        ],
        'button_initial' => 'Download the initial summary',
        'button_initial-tooltip' => [
            'title' => 'Initial summary',
            'content' => 'This is the data as you entered it when the event was generated. Only email addresses may have changed, to reflect the changes you made here.',
        ],
        // The final CSV availability is computed in the background (ComputeNextSolvable)
        'computing' => 'Computing: the completed summary will be offered here if possible.',
        'button_final' => 'Download the completed summary',
        'button_final-tooltip' => [
            'title' => 'Completed summary',
            'explain' => 'The data is the same as in the initial summary, but the target each participant had during this event has been added to their exclusions. Unless this would make it impossible to find a target for every participant next time.',
            'limit' => 'Given the event date, this feature is only available after {expires_at}, until {deleted_at}, or as soon as you have revealed the targets.',
        ],
    ],
    'purge' => [
        'button' => 'Delete everything',
        'confirm' => [
            'title' => 'Are you sure you want to delete all data before the automatic cleanup on :deletion?',
            // Final recap available and draw not expired yet
            'body_final' => 'You will no longer be able to download the draw summary of this event and participants will no longer be able to write to their secret santa. This action cannot be undone.',
            // Draw expired, final recap may be available or not
            'body_expired' => 'You will no longer be able to download the summary of this event. This action cannot be undone.',
            // No final recap available and draw not expired yet
            'body_nofinal' => 'You will no longer be able to download the summary of this event and participants will no longer be able to write to their secret santa. This action cannot be undone.',
            'value' => 'Delete all data',
            // Use !: not to be transformed by vue-i18n-generator
            'help' => 'Type "[+!:verification]" below to confirm.',
            'ok' => 'Ok',
            'cancel' => 'Cancel',
        ],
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
        'confirm_add' => [
            'title' => 'Add {name} to the event?',
            'body' => '{name} will receive their target by email, and another person will change target (they will be notified). {name} will have no exclusions. This action cannot be undone.',
        ],
        'confirm_multi' => [
            'title' => 'Confirm the changes?',
            'body' => '{add} added and {remove} removed. Each person whose target changes will receive a single email. This action cannot be undone.',
        ],
    ],
    // Withdrew from their page, kept aside: the organizer can bring them back
    'withdrawn' => [
        'title' => 'Withdrawals',
        'help' => 'These people withdrew from their page. If someone else had got their email, bring them back with the right address: they will get their target.',
        'date' => 'On {date}',
        'button' => 'Bring back',
        'prompt_title' => 'Bring {name} back?',
        'prompt_body' => '{name} will be back in the draw with their exclusions and get their target at this address (fix it if someone else had got their email). Another person will change target.',
        'ok' => 'Bring back',
        'cancel' => 'Cancel',
        'done' => '{name} takes part again',
    ],
    'withdraw' => [
        'button' => 'Remove',
        'confirm' => [
            'title' => 'Are you sure you want to remove {name} from the event?',
            'body' => 'All messages received from their target will be forwarded to their new secret santa. This action cannot be undone.',
            'value' => 'Cancel participation',
            // Use !: not to be transformed by vue-i18n-generator
            'help' => 'Type "[+!:verification]" below to confirm.',
            'ok' => 'Ok',
            'cancel' => 'Cancel',
        ],
    ],
    'expired' => 'Your event is over ({expires_at}). Some actions are no longer available, such as resending the target name to a participant.',
    'force' => [
        'title' => 'Force the removal?',
        'body' => 'You can force it: the exclusions will be ignored for this change, and a secret santa may get a person they had excluded.',
    ],
];
