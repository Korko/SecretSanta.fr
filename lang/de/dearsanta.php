<?php

declare(strict_types=1);

return [
    'report' => [
        'question' => 'Ein Problem?',
        'not_participating' => 'Ich wollte nie teilnehmen',
        'cancel' => 'Meldung zurückziehen',
        'sent' => [
            'not_me' => '{organizer} wurde per E-Mail benachrichtigt, dass diese E-Mail nicht für Sie war, um die Adresse zu korrigieren.',
            'not_participating' => '{organizer} wurde per E-Mail benachrichtigt, dass Sie nicht teilnehmen.',
        ],
    ],
    'email' => [
        'open' => 'Adresse ändern',
        'new' => 'Neue Adresse',
        'send_code' => 'Code erhalten',
        'code' => 'An :email gesendeter Code:',
        'confirm' => 'Bestätigen',
        'code_sent' => 'Ein Code wurde gerade an **:email** gesendet. Geben Sie ihn hier ein, um die Änderung zu bestätigen.',
        'changed' => 'Ihre E-Mails gehen ab jetzt an **:email**. Der Name Ihres Empfängers wurde gerade dorthin erneut gesendet.',
        'wrong_code' => 'Dieser Code ist nicht richtig.',
        'expired' => 'Dieser Code ist nicht mehr gültig, fordern Sie einen neuen an.',
        'same' => 'Das ist bereits Ihre Adresse.',
    ],
    'withdraw' => [
        'button' => 'Ich möchte nicht mehr teilnehmen',
        'done' => 'Ihr geheimer Weihnachtsmann hat einen neuen Empfänger erhalten und **:organizer**, der/die die Veranstaltung organisiert, wurde benachrichtigt. Diese Seite funktioniert nicht mehr.',
        'blocked' => 'Ihre Abmeldung würde jemandem eine ausgeschlossene Person zuteilen. Bitten Sie :organizer, Sie über die Organisationsseite zu entfernen.',
    ],
    'suggestion' => [
        'recipient' => 'Für wen?',
        'choose' => 'Einen Teilnehmer wählen',
        'content' => 'Ihre Idee',
        'placeholder' => 'Sie liebt Brettspiele...',
        'send' => 'Idee senden',
        'list' => 'Gesendete Ideen',
    ],
];
