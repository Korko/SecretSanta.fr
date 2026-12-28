<?php

declare(strict_types=1);

return [
    'url' => 'Lien reçu par un participant par email',
    'fix' => 'Corriger',
    'fix_title' => 'Corriger l\'adresse de l\'organisateur',
    'fix_same_browser' => 'Vous avez lancé un tirage depuis ce navigateur le {date}.',
    'fix_other_draw' => 'Corriger l\'adresse d\'un autre tirage',
    'eventDetails' => [
        'locationPlaceholder' => 'Par exemple : chez Mamie',
        'saved' => 'Infos du jour J enregistrées',
    ],
    'reveal' => [
        'done' => 'Cibles révélées à vous seul(e) le :date. Les participant(e)s voient seulement que vous les avez consultées.',
        'expired' => 'Évènement terminé : la cible de chaque participant(e) est maintenant visible.',
        'show' => 'Réafficher les cibles',
        'hide' => 'Masquer les cibles',
    ],
    'list' => [
        'target' => 'Cible',
        'name' => 'Nom',
        'email' => 'Adresse Email',
        'caption' => 'Liste des participant(e)s',
        'resend_failed' => 'Renvoyer les emails en échec (:count)',
    ],
    'up_and_sent' => 'Modifié avec succès !',
    'renamed' => 'Nom modifié, son ou sa Santa a été prévenu(e)',
    'rename' => [
        'title' => 'Renommer :name',
        'body' => 'Son ou sa Santa sera prévenu(e) par e-mail du nouveau nom. Les cibles ne changent pas.',
        'ok' => 'Renommer',
        'done' => 'Renommé en :name',
    ],
    'cannot_withdraw' => 'Impossible de retirer :name sans donner à quelqu\'un une personne qu\'il ou elle a exclue',
    'cannot_restore' => 'Impossible de réintégrer :name sans donner à quelqu\'un une personne qu\'il ou elle a exclue',
    'withdrawn' => ':name ne participe plus à l\'évènement.',
    'deleted' => 'Toutes les données de l\'évènement ont été supprimées.',
    'download' => [
        // The final CSV availability is computed in the background (ComputeNextSolvable)
        'computing' => 'Calcul en cours : le récapitulatif complété sera proposé ici s\'il est possible.',
    ],
    'purge' => [
        'button' => 'Supprimer tout',
    ],
    'report' => [
        'refused_email' => 'Cette adresse a signalé ne pas participer à cet évènement : saisissez-en une autre.',
        'not_me' => 'Mauvais destinataire',
        'not_participating' => 'Ne participe pas',
        'help' => [
            'not_me' => 'La personne qui a reçu cet email indique qu\'il ne lui était pas destiné : corrigez l\'adresse (sa cible lui a été révélée, vous pouvez aussi la retirer et l\'ajouter à nouveau).',
            'not_participating' => 'Cette personne indique ne pas participer : vous pouvez la retirer de l\'évènement.',
        ],
    ],
    'edit' => [
        'warning' => 'Un(e) participant(e) choisi(e) au hasard pourra voir sa cible changer. Le tirage a eu lieu {when} : plus il est ancien, plus c\'est gênant pour cette personne, qui a peut-être déjà acheté son cadeau.',
        'add' => 'Ajouter',
        'new' => 'nouveau',
        'undo' => 'Annuler',
        'multi' => 'Modifier plusieurs participant(e)s à la fois',
        'validate' => 'Valider ({add} ajout(s), {remove} retrait(s))',
        'cancel' => 'Abandonner les modifications',
        'done' => 'Les participant(e)s concerné(e)s ont été prévenu(e)s par e-mail.',
        'confirm_multi' => [
            'title' => 'Valider les modifications ?',
            'body' => '{add} ajout(s) et {remove} retrait(s). Chaque personne dont la cible change recevra un seul email. Cette action ne peut être annulée.',
        ],
    ],
    // Withdrew from their page, kept aside: the organizer can bring them back
    'withdrawn' => [
        'title' => 'Désistements',
        'button' => 'Réintégrer',
        'prompt_title' => 'Réintégrer {name} ?',
        'prompt_body' => '{name} reviendra dans le tirage avec ses exclusions et recevra sa cible à cette adresse (corrigez-la si quelqu\'un d\'autre avait reçu son email). Une autre personne changera de cible.',
        'ok' => 'Réintégrer',
        'done' => '{name} participe de nouveau',
    ],
    'withdraw' => [
        'button' => 'Retirer',
    ],
    'expired' => 'Votre évènement est passé ({expires_at}). Certaines actions ne sont plus disponibles, comme réenvoyer le nom de la cible à un(e) participant(e).',
    'force' => [
        'title' => 'Forcer le retrait ?',
        'body' => 'Vous pouvez le forcer : les exclusions seront ignorées pour ce changement, et un(e) père/mère noël pourra recevoir une personne qu\'il ou elle avait exclue.',
    ],
];
