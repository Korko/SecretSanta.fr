<?php

declare(strict_types=1);

return [
    'title' => 'Ups, diese Seite existiert nicht',
    'eyebrow' => 'Fehler 404',
    'body' => 'Vielleicht ist der Link unvollständig. Oder die Veranstaltung ist vorbei: Alles wird einen Monat nach ihrem Datum gelöscht, oder früher, wenn die Organisation darum gebeten hat.',
    'help_title' => 'Sie suchen Ihre Secret-Santa-Seite?',
    'help' => 'Der Link steht in der E-Mail, die Sie bei der Auslosung erhalten haben.',
    'caption' => 'Die Katze war hier…',
    'alt' => 'Ein umgekippter Weihnachtsbaum auf dem Wohnzimmerparkett und eine schwarze Katze, die sich unschuldig davonmacht.',
    'go' => 'Auslosung organisieren',
    // A participant's link from before their address was corrected (RefuseReplacedLink). body: also what an action
    // answers, with U+2011 not to cut "E-Mail" at its hyphen
    'replaced' => [
        'title' => 'Dieser Link wurde ersetzt',
        'eyebrow' => 'Alter Link',
        'body' => 'Nach einer Änderung der E‑Mail-Adresse wurde ein neuer Link gesendet. Der alte funktioniert nicht mehr: Bitte verwenden Sie den Link aus der letzten E‑Mail, die Sie erhalten haben.',
        'help_title' => 'Diese letzte E-Mail ist nicht angekommen?',
        'help' => 'Sehen Sie im Spam-Ordner nach, oder bitten Sie die Organisation, sie Ihnen erneut zu senden.',
    ],
];
