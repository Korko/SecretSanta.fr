<?php

declare(strict_types=1);

return [
    'organizer' => [
        'email' => 'E-Mail-Adresse des Organisators',
    ],

    'participants' => [
        'import' => 'Von einer Datei importieren',
        'importing' => 'Import läuft',
    ],

    'participant' => [
        'name' => [
            'label' => 'Name oder Pseudonym',
            'placeholder' => 'z.B. Paul oder Korko',
        ],
        'email' => [
            'label' => 'E-Mail-Adresse',
            'placeholder' => 'z.B. michel@aol.com',
            'suggest' => 'Meinten Sie :email ?',
        ],
        'exclusions' => [
            'label' => 'Ausschlüsse',
            'placeholder' => 'Keine Ausschlüsse',
            'noOptions' => 'Liste leer',
            'noResult' => 'Kein Ergebnis',
            'both' => 'In beide Richtungen: klicken, um es auf eine Richtung zu beschränken',
            'oneWay' => 'Nur in eine Richtung: klicken, um es in beide Richtungen anzuwenden',
            'derived' => 'Aus der Zeile von :name übernommen',
            'removeDerived' => 'In dieser Richtung nicht mehr ausschließen (:name behält einen einseitigen Ausschluss)',
            'remove' => 'Ausschluss :name entfernen',
            'help' => 'Ein Ausschluss gilt in beide Richtungen: Mit dem Pfeil auf jedem Etikett lässt er sich auf eine Richtung beschränken (importierte behalten die Richtung der Datei).',
        ],
        'add' => 'Teilnehmer(in) hinzufügen',
    ],

    'csv' => [
        'title' => 'Teilnehmerliste aus einer CSV-Datei importieren',
        'help' => 'Wie man eine CSV-Datei mit :excel Microsoft Office Excel :elink oder :calc Libre Office Calc :elink erstellt',
        'format' => 'Damit Ihre CSV-Datei funktioniert, ist folgendes Format erforderlich:',
        'column1' => 'Name des Teilnehmers',
        'column2' => 'E-Mail-Adresse',
        'column3' => 'Ausschlüsse (durch Kommas getrennt)',
        'warning' => 'Achtung, der Import dieser Daten löscht bereits eingegebene Teilnehmer.',
        'cancel' => 'Abbrechen',
        'import' => 'Importieren',
        'importError' => [
            'title' => 'Import nicht möglich',
            'body' => 'Die Datei konnte nicht importiert werden. Überprüfen Sie ihr Format und versuchen Sie es dann erneut.',
        ],
        'importSuccess' => 'Liste importiert',
        'analyzing' => 'Lädt...',
    ],

    'k' => [
        // Why the draw failed (DrawTracking::REASON_*), shown by randomForm.vue
        'failed' => [
            'title' => 'Die Auslosung konnte nicht durchgeführt werden',
            'no_solution' => 'Keine Auslosung erfüllt alle Ausschlüsse. Entfernen Sie einige davon und starten Sie die Auslosung erneut.',
            'limit' => 'Dieser Link für eine größere Auslosung wurde bereits verwendet oder ist ungültig. Es gilt die übliche Teilnehmergrenze.',
            'error' => 'Bei uns ist ein Fehler aufgetreten. Ihre Teilnehmer sind noch da: Starten Sie die Auslosung in ein paar Minuten erneut.',
        ],
        'stepsNav' => 'Zu einem Schritt des Formulars',
        'stepsShort' => [
            'one' => 'Teilnehmer',
            'two' => 'Nachricht',
            'three' => 'Großer Tag',
        ],
        'steps' => [
            'one' => 'Die Teilnehmer',
            'two' => 'Die Nachricht',
            'three' => 'Der große Tag',
        ],
        'you' => 'Sie, der Organisator',
        'person' => 'Person {n}',
        'participate' => [
            'label' => 'Ich nehme auch an der Ziehung teil',
            'help' => 'Sie werden dann wie alle anderen gezogen. Deaktivieren Sie dies, wenn Sie nur organisieren: Sie erhalten dann nur die Zusammenfassung.',
        ],
        'remove' => '{name} entfernen',
        'removeN' => 'Teilnehmer {n} entfernen',
        'eventLabel' => 'Name Ihrer Veranstaltung',
        'eventPlaceholder' => 'z. B. Weihnachten bei Martin',
        'messageLabel' => 'Nachricht an die Teilnehmer',
        'messagePlaceholder' => 'Hallo {SANTA}! Für Weihnachten bei Martin ist dein Ziel {TARGET}. Wir freuen uns auf eure Geschenke!',
        'insert' => 'Einfügen:',
        'insertSanta' => 'der Name der Person, die die E-Mail erhält',
        'insertTarget' => 'der Name ihres Ziels',
        'inserted' => '{word} in die Nachricht eingefügt',
        'date' => 'Datum der Veranstaltung',
        'location' => 'Ort',
        'budget' => 'Budget pro Geschenk, in €',
        'optional' => '(optional)',
        'locationPlaceholder' => 'z. B. bei Martin',
        'dayHelp' => 'Das Datum kann später geändert werden. Bis dahin bietet Ihnen eine eigene Seite die Übersicht der Teilnehmer. Alle gespeicherten Daten werden einen Monat danach gelöscht.',
        'submit' => 'Ziehung starten!',
        'sending' => 'Ziehung läuft…',
        'restart' => 'Neu beginnen',
        'reset' => 'Formular zurücksetzen',
        'resetConfirm' => 'Das gesamte Formular (Teilnehmer, Organisator, Nachricht…) leeren? Dies kann nicht rückgängig gemacht werden.',
        'resetDone' => 'Formular zurückgesetzt',
        'newDraw' => 'Eine weitere Ziehung organisieren',
        'seal' => 'Geheim gehalten von SecretSanta.fr: Ihre Daten sind verschlüsselt und werden nie weitergegeben.',
        'solving' => 'Auslosung läuft… Die E-Mails werden verschickt, sobald sie abgeschlossen ist.',
        'success' => 'Los geht\'s! Alle Teilnehmer erhalten ihre E-Mail in den folgenden Minuten.',
        'organizerEmail' => 'Ihre E-Mail geht an {email}.',
    ],
];
