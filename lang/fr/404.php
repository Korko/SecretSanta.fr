<?php

declare(strict_types=1);

return [
    'title' => 'Oups, cette page n\'existe pas',
    'eyebrow' => 'Erreur 404',
    'body' => 'Le lien est peut-être incomplet. Ou bien l\'évènement est terminé : tout est supprimé un mois après sa date, ou plus tôt si l\'organisateur·rice l\'a demandé.',
    'help_title' => 'Vous cherchez votre page Secret Santa ?',
    'help' => 'Le lien se trouve dans l\'e-mail reçu au moment du tirage.',
    'caption' => 'Le chat est passé par là…',
    'alt' => 'Un sapin de Noël renversé sur le parquet du salon, et un chat noir qui s\'éloigne l\'air de rien.',
    'go' => 'Organiser un tirage',
    // A participant's link from before their address was corrected (RefuseReplacedLink). body: also what an action
    // answers, with U+2011 not to cut "e-mail" at its hyphen
    'replaced' => [
        'title' => 'Ce lien a été remplacé',
        'eyebrow' => 'Ancien lien',
        'body' => 'Un nouveau lien a été envoyé après un changement d\'adresse e‑mail. L\'ancien ne fonctionne plus : utilisez celui du dernier e‑mail reçu.',
        'help_title' => 'Ce dernier e-mail n\'est pas arrivé ?',
        'help' => 'Regardez dans les indésirables, ou demandez à l\'organisateur·rice de vous le renvoyer.',
    ],
];
