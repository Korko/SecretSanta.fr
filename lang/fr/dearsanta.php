<?php

declare(strict_types=1);

return [
    'report' => [
        'question' => 'Un problème ?',
        'not_participating' => 'Je n\'ai jamais demandé à participer',
        'cancel' => 'Annuler le signalement',
        'sent' => [
            'not_me' => '{organizer} a été prévenu(e) par email que cet email ne vous était pas destiné, pour corriger l\'adresse.',
            'not_participating' => '{organizer} a été prévenu(e) par email que vous ne participez pas.',
        ],
    ],
    'email' => [
        'open' => 'Changer d\'adresse',
        'new' => 'Nouvelle adresse',
        'send_code' => 'Recevoir un code',
        'code' => 'Code reçu à :email :',
        'confirm' => 'Confirmer',
        'code_sent' => 'Un code vient d\'être envoyé à **:email**. Saisissez-le ici pour confirmer le changement.',
        'changed' => 'Vos e-mails arriveront désormais à **:email**. Le nom de votre cible vient d\'y être renvoyé.',
        'wrong_code' => 'Ce code n\'est pas le bon.',
        'expired' => 'Ce code n\'est plus valable, demandez-en un nouveau.',
        'same' => 'C\'est déjà votre adresse.',
    ],
    'withdraw' => [
        'button' => 'Je ne veux plus participer',
        'done' => 'Votre Secret Santa a reçu une nouvelle cible et **:organizer**, qui organise, a été prévenu(e). Cette page ne fonctionnera plus.',
        'blocked' => 'Votre désistement donnerait à quelqu\'un une personne qu\'il ou elle a exclue. Demandez à :organizer de vous retirer depuis sa page d\'organisation.',
    ],
    'suggestion' => [
        'recipient' => 'Pour qui ?',
        'choose' => 'Choisir un(e) participant(e)',
        'content' => 'Votre idée',
        'placeholder' => 'Elle adore les jeux de société...',
        'send' => 'Envoyer l\'idée',
        'list' => 'Idées envoyées',
    ],
];
