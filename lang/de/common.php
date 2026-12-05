<?php

declare(strict_types=1);

return [
    'internal' => 'Ein Fehler ist aufgetreten',

    'copy_failed' => 'Kopieren nicht möglich: Kopieren Sie :text von Hand',
    'copied' => 'In die Zwischenablage kopiert',

    'fetcher' => [
        'load' => 'Laden',
        'loading' => 'Ladevorgang läuft...',
    ],

    'form' => [
        'send' => 'Senden',
        'sending' => 'Wird versendet...',
        'sent' => 'Gesendet',
        'reset' => 'Eine neue Ziehung beginnen',
    ],

    'modal' => [
        'close' => 'Schließen',
    ],

    'email' => [
        'redo' => 'Erneut senden',
        'status' => [
            'created' => 'Warten auf die Versendung',
            'sending' => 'Senden in Bearbeitung',
            'sent' => 'Gesendet',
            'error' => 'Fehler',
            'delayed' => 'Verzögert, neuer Versuch läuft',
            'received' => 'Erhalten',
            'read' => 'Gelesen',
        ],
        'recent' => 'Sie können dieselbe E-Mail nicht zu schnell erneut versenden',
        // Why it bounced, when the delivery report says (BounceReason)
        'bounce' => [
            'address' => 'Diese Adresse existiert nicht: bitte korrigieren',
            'full' => 'Postfach voll: später erneut senden',
            'refused' => 'Vom Server des Empfängers abgelehnt, die Adresse ist nicht das Problem',
        ],
    ],

    'csv' => [
        'generated' => 'Datei erstellt am :date auf :app (:url)',
        'usage' => 'Mit dieser Datei können die Teilnehmer und ihre Ausschlüsse vorausgefüllt werden',
    ],
    'confirm' => [
        'type' => 'Zur Bestätigung „{word}“ eingeben',
        'cancel' => 'Abbrechen',
    ],
    // Die Popups (partials/notify.js): ein Titel, der sagt, was passiert ist, ein Etikett, das sagt, was es tut
    'notify' => [
        'noted' => 'Alles klar',
        'home' => 'Zurück zur Startseite',
        'close' => 'Schließen',
        'fix' => 'Korrigieren',
        'understood' => 'Verstanden',
        'enter_code' => 'Code eingeben',
        'fixed_organizer' => 'Adresse korrigiert',
        'resent_organizer' => 'E-Mail erneut gesendet',
        'code_sent' => 'Code gesendet',
        'email_changed' => 'Adresse geändert',
        'idea_sent' => 'Ihre Idee ist unterwegs',
        'withdrawn' => 'Sie nehmen nicht mehr teil',
        'deleted' => 'Daten gelöscht',
        'edited' => 'Änderungen gespeichert',
        'link_used' => 'Dieser Link wurde schon verwendet',
        'good_to_know' => 'Gut zu wissen',
        'error' => [
            'title' => 'Das hat nicht geklappt',
            'body' => 'Bei uns ist ein Fehler aufgetreten. Versuchen Sie es in ein paar Minuten erneut.',
        ],
    ],
];
