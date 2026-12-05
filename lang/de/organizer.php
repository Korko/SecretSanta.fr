<?php

declare(strict_types=1);

return [
    'url' => 'Link, den ein(e) Teilnehmer(in) per E-Mail erhalten hat',
    'fix' => 'Korrigieren',
    'fix_title' => 'Adresse der Organisation korrigieren',
    // Taking part, the organizer's panel also holds their participant page
    'sections' => [
        'participation' => 'Ihre Teilnahme',
        'organization' => 'Organisation der Veranstaltung',
    ],
    'eventDetails' => [
        'location' => 'Ort (optional)',
        'locationPlaceholder' => 'Z. B. bei Oma',
        'budget' => 'Budget pro Geschenk, in € (optional)',
        'saved' => 'Angaben zum großen Tag gespeichert',
    ],
    'date' => [
        'label' => 'Datum der Veranstaltung',
        'help' => 'Die Daten der Veranstaltung werden am {deleted_at} gelöscht.',
    ],
    'reveal' => [
        'button' => 'Empfänger nur mir anzeigen',
        'done' => 'Empfänger am :date nur Ihnen angezeigt. Die Teilnehmer sehen nur, dass Sie die Liste eingesehen haben.',
        'expired' => 'Die Veranstaltung ist vorbei: der Empfänger jedes Teilnehmers ist jetzt sichtbar.',
        'show' => 'Empfänger wieder anzeigen',
        'hide' => 'Empfänger ausblenden',
        'confirm' => [
            'title' => 'Nur Ihnen anzeigen, wer wen beschenkt?',
            'body' => 'Nur Sie sehen den Empfänger jedes Teilnehmers, nützlich bei Zustellproblemen oder für weitere Veranstaltungen. Die Teilnehmer sehen die Empfänger nicht, aber ihre Seite zeigt, dass Sie die Liste eingesehen haben. Das ist unwiderruflich.',
            'ok' => 'Anzeigen',
            'cancel' => 'Abbrechen',
            'value' => 'Ziele nur mir anzeigen',
            'help' => 'Bitte geben Sie "[+!:verification]" unten ein, um zu bestätigen.',
        ],
    ],
    'list' => [
        'target' => 'Empfänger',
        'name' => 'Name',
        'email' => 'E-Mail-Adresse',
        'status' => 'E-Mail-Versandstatus',
        'caption' => 'Liste der Teilnehmer/innen',
        'withdraw' => 'Entfernen',
        'resend_failed' => 'Fehlgeschlagene E-Mails erneut senden (:count)',
        'received_count' => ':received/:total Teilnehmer haben ihre E-Mail gelesen (Antwort, Seitenbesuch oder Empfangsbestätigung)',
        'wrote_count' => ':wrote/:total Teilnehmer haben ihrem Wichtel geschrieben',
        'wrote' => 'Hat dem Wichtel geschrieben',
        'wrote_help' => 'Diese Person hat ihrem Wichtel über ihre Seite mindestens eine Nachricht geschickt',
    ],
    'up_and_sent' => 'Erfolgreich geändert!',
    'renamed' => 'Name geändert, ihr Santa wurde informiert',
    'rename' => [
        'button' => 'Namen ändern',
        'title' => ':name umbenennen',
        'body' => 'Ihr Santa wird per E-Mail über den neuen Namen informiert. Die Ziele ändern sich nicht.',
        'ok' => 'Umbenennen',
        'cancel' => 'Abbrechen',
        'done' => 'Umbenannt in :name',
    ],
    'cannot_withdraw' => ':name kann nicht entfernt werden, ohne jemandem eine ausgeschlossene Person zuzuteilen',
    'cannot_restore' => ':name kann nicht wieder aufgenommen werden, ohne jemandem eine ausgeschlossene Person zuzuteilen',
    'withdrawn' => ':name nimmt nicht mehr an der Veranstaltung teil.',
    'deleted' => 'Alle Daten der Veranstaltung wurden gelöscht.',
    'download' => [
        'button' => 'Zusammenfassung herunterladen',
        'button-tooltip' => [
            'title' => 'Zusammenfassung',
            'content' => 'Dies sind die Daten, wie Sie sie bei der Erstellung der Veranstaltung eingegeben haben. Nur die E-Mail-Adressen können sich geändert haben, um Änderungen widerzuspiegeln, die Sie hier vorgenommen haben.',
        ],
        'button_initial' => 'Ursprüngliche Zusammenfassung herunterladen',
        'button_initial-tooltip' => [
            'title' => 'Ursprüngliche Zusammenfassung',
            'content' => 'Dies sind die Daten, wie Sie sie bei der Erstellung der Veranstaltung eingegeben haben. Nur die E-Mail-Adressen können sich geändert haben, um Änderungen widerzuspiegeln, die Sie hier vorgenommen haben.',
        ],
        // The final CSV availability is computed in the background (ComputeNextSolvable)
        'computing' => 'Wird berechnet: die vervollständigte Zusammenfassung wird hier angeboten, falls möglich.',
        'button_final' => 'Vervollständigte Zusammenfassung herunterladen',
        'button_final-tooltip' => [
            'title' => 'Vervollständigte Zusammenfassung',
            'explain' => 'Die Daten sind die gleichen wie in der ursprünglichen Zusammenfassung, wurden jedoch mit den Ausschlüssen jedes Teilnehmers/Teilnehmerin ergänzt, sowie der Zielperson, die dieser Teilnehmer/diese Teilnehmerin während der Veranstaltung erhalten hat. Es sei denn, dies führt zu einer Blockierung, bei der keine Zielperson für jeden Teilnehmer/jede Teilnehmerin beim nächsten Mal mehr gefunden werden kann.',
            'limit' => 'Aufgrund des festgelegten Datums für die Veranstaltung ist diese Funktion erst nach dem {expires_at} und bis zum {deleted_at} verfügbar, oder sobald Sie die Ziele aufgedeckt haben.',
        ],
    ],
    'purge' => [
        'button' => 'Alle löschen',
        'confirm' => [
            'title' => 'Sind Sie sicher, dass Sie alle Daten vor der automatischen Bereinigung am :deletion löschen möchten?',
            // Final recap available and draw not expired yet
            'body_final' => 'Sie können die Zusammenfassung der Ziehungen für diese Veranstaltung nicht mehr herunterladen, und die Teilnehmer/innen können nicht mehr an ihren geheimen Weihnachtsmann/ihre geheime Weihnachtsfrau schreiben. Diese Aktion kann nicht rückgängig gemacht werden.',
            // Draw expired, final recap may be available or not
            'body_expired' => 'Sie können die Zusammenfassung dieser Veranstaltung nicht mehr herunterladen. Diese Aktion kann nicht rückgängig gemacht werden.',
            // No final recap available and draw not expired yet
            'body_nofinal' => 'Sie können die Zusammenfassung dieser Veranstaltung nicht mehr herunterladen, und die Teilnehmer/innen können nicht mehr an ihren geheimen Weihnachtsmann/ihre geheime Weihnachtsfrau schreiben. Diese Aktion kann nicht rückgängig gemacht werden.',
            'value' => 'Alle Daten löschen',
            // Use !: not to be transformed by vue-i18n-generator
            'help' => 'Bitte geben Sie "[+!:verification]" unten ein, um zu bestätigen.',
            'ok' => 'Ok',
            'cancel' => 'Abbrechen',
        ],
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
        'confirm_add' => [
            'title' => '{name} zur Veranstaltung hinzufügen?',
            'body' => '{name} erhält das Ziel per E-Mail, und eine andere Person bekommt ein neues Ziel (sie wird benachrichtigt). {name} hat keine Ausschlüsse. Diese Aktion kann nicht rückgängig gemacht werden.',
        ],
        'confirm_multi' => [
            'title' => 'Änderungen bestätigen?',
            'body' => '{add} hinzugefügt und {remove} entfernt. Jede Person, deren Ziel sich ändert, erhält nur eine E-Mail. Diese Aktion kann nicht rückgängig gemacht werden.',
        ],
    ],
    // Withdrew from their page, kept aside: the organizer can bring them back
    'withdrawn' => [
        'title' => 'Abmeldungen',
        'help' => 'Diese Personen haben sich über ihre Seite abgemeldet. Falls jemand anderes ihre E-Mail erhalten hatte, nehmen Sie sie mit der richtigen Adresse wieder auf: Sie erhalten ihren Empfänger.',
        'date' => 'Am {date}',
        'button' => 'Wieder aufnehmen',
        'prompt_title' => '{name} wieder aufnehmen?',
        'prompt_body' => '{name} kommt mit den eigenen Ausschlüssen zurück in die Auslosung und erhält den Empfänger an dieser Adresse (korrigieren Sie sie, falls jemand anderes die E-Mail erhalten hatte). Eine andere Person bekommt einen neuen Empfänger.',
        'ok' => 'Wieder aufnehmen',
        'cancel' => 'Abbrechen',
        'done' => '{name} nimmt wieder teil',
    ],
    'withdraw' => [
        'button' => 'Entfernen',
        'confirm' => [
            'title' => 'Sind Sie sicher, dass Sie {name} von der Veranstaltung entfernen möchten?',
            'body' => 'Alle Nachrichten, die von seiner/ihrer Zielperson empfangen wurden, werden an seinen/ihren neuen geheimen Weihnachtsmann/ihre geheime Weihnachtsfrau weitergeleitet. Diese Aktion kann nicht rückgängig gemacht werden.',
            'value' => 'Teilnahme abbrechen',
            // Use !: not to be transformed by vue-i18n-generator
            'help' => 'Bitte geben Sie "[+!:verification]" unten ein, um zu bestätigen.',
            'ok' => 'Ok',
            'cancel' => 'Abbrechen',
        ],
    ],
    'expired' => 'Ihre Veranstaltung ist abgelaufen ({expires_at}). Einige Aktionen sind nicht mehr verfügbar, wie z.B. das erneute Versenden des Namens der Zielperson an einen Teilnehmer/eine Teilnehmerin.',
    'force' => [
        'title' => 'Entfernen erzwingen?',
        'body' => 'Sie können es erzwingen: die Ausschlüsse werden für diese Änderung ignoriert, und ein geheimer Weihnachtsmann kann eine Person erhalten, die er ausgeschlossen hatte.',
    ],
];
