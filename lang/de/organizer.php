<?php

declare(strict_types=1);

return [
    'url' => 'Link, den ein(e) Teilnehmer(in) per E-Mail erhalten hat',
    'fix' => 'Korrigieren',
    'fix_title' => 'Adresse der Organisation korrigieren',
    'fix_same_browser' => 'Sie haben über diesen Browser am {date} eine Ziehung gestartet.',
    'fix_other_draw' => 'Adresse einer anderen Ziehung korrigieren',
    'eventDetails' => [
        'locationPlaceholder' => 'Z. B. bei Oma',
        'saved' => 'Angaben zum großen Tag gespeichert',
    ],
    'reveal' => [
        'done' => 'Empfänger am :date nur Ihnen angezeigt. Die Teilnehmer sehen nur, dass Sie die Liste eingesehen haben.',
        'expired' => 'Die Veranstaltung ist vorbei: der Empfänger jedes Teilnehmers ist jetzt sichtbar.',
        'show' => 'Empfänger wieder anzeigen',
        'hide' => 'Empfänger ausblenden',
    ],
    'list' => [
        'target' => 'Empfänger',
        'name' => 'Name',
        'email' => 'E-Mail-Adresse',
        'caption' => 'Liste der Teilnehmer/innen',
        'resend_failed' => 'Fehlgeschlagene E-Mails erneut senden (:count)',
    ],
    'up_and_sent' => 'Erfolgreich geändert!',
    'renamed' => 'Name geändert, ihr Santa wurde informiert',
    'rename' => [
        'title' => ':name umbenennen',
        'body' => 'Ihr Santa wird per E-Mail über den neuen Namen informiert. Die Ziele ändern sich nicht.',
        'ok' => 'Umbenennen',
        'done' => 'Umbenannt in :name',
    ],
    'cannot_withdraw' => ':name kann nicht entfernt werden, ohne jemandem eine ausgeschlossene Person zuzuteilen',
    'cannot_restore' => ':name kann nicht wieder aufgenommen werden, ohne jemandem eine ausgeschlossene Person zuzuteilen',
    'withdrawn' => ':name nimmt nicht mehr an der Veranstaltung teil.',
    'deleted' => 'Alle Daten der Veranstaltung wurden gelöscht.',
    'download' => [
        // The final CSV availability is computed in the background (ComputeNextSolvable)
        'computing' => 'Wird berechnet: die vervollständigte Zusammenfassung wird hier angeboten, falls möglich.',
    ],
    'purge' => [
        'button' => 'Alle löschen',
    ],
    'report' => [
        'refused_email' => 'Diese Adresse hat gemeldet, nicht an dieser Veranstaltung teilzunehmen: Geben Sie eine andere ein.',
        'not_me' => 'Falscher Empfänger',
        'not_participating' => 'Nimmt nicht teil',
        'help' => [
            'not_me' => 'Der Empfänger dieser E-Mail gibt an, dass sie nicht für ihn war: Korrigieren Sie die Adresse (das Ziel wurde ihm angezeigt, Sie können die Person auch entfernen und neu hinzufügen).',
            'not_participating' => 'Diese Person gibt an, nicht teilzunehmen: Sie können sie aus der Veranstaltung entfernen.',
        ],
    ],
    'edit' => [
        'warning' => 'Ein zufällig ausgewählter Teilnehmer kann ein neues Ziel bekommen. Die Auslosung fand {when} statt: Je länger das her ist, desto unangenehmer für diese Person, die ihr Geschenk vielleicht schon gekauft hat.',
        'add' => 'Hinzufügen',
        'new' => 'neu',
        'undo' => 'Rückgängig',
        'multi' => 'Mehrere Teilnehmer auf einmal ändern',
        'validate' => 'Bestätigen ({add} hinzugefügt, {remove} entfernt)',
        'cancel' => 'Änderungen verwerfen',
        'done' => 'Die betroffenen Teilnehmer wurden per E-Mail benachrichtigt.',
        'confirm_multi' => [
            'title' => 'Änderungen bestätigen?',
            'body' => '{add} hinzugefügt und {remove} entfernt. Jede Person, deren Ziel sich ändert, erhält nur eine E-Mail. Diese Aktion kann nicht rückgängig gemacht werden.',
        ],
    ],
    // Withdrew from their page, kept aside: the organizer can bring them back
    'withdrawn' => [
        'title' => 'Abmeldungen',
        'button' => 'Wieder aufnehmen',
        'prompt_title' => '{name} wieder aufnehmen?',
        'prompt_body' => '{name} kommt mit den eigenen Ausschlüssen zurück in die Auslosung und erhält den Empfänger an dieser Adresse (korrigieren Sie sie, falls jemand anderes die E-Mail erhalten hatte). Eine andere Person bekommt einen neuen Empfänger.',
        'ok' => 'Wieder aufnehmen',
        'done' => '{name} nimmt wieder teil',
    ],
    'withdraw' => [
        'button' => 'Entfernen',
    ],
    'expired' => 'Ihre Veranstaltung ist abgelaufen ({expires_at}). Einige Aktionen sind nicht mehr verfügbar, wie z.B. das erneute Versenden des Namens der Zielperson an einen Teilnehmer/eine Teilnehmerin.',
    'force' => [
        'title' => 'Entfernen erzwingen?',
        'body' => 'Sie können es erzwingen: die Ausschlüsse werden für diese Änderung ignoriert, und ein geheimer Weihnachtsmann kann eine Person erhalten, die er ausgeschlossen hatte.',
    ],
];
