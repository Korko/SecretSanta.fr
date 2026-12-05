<?php

declare(strict_types=1);

return [
    'url' => 'Lien reçu par un participant par email',
    'fix' => 'Corriger',
    'fix_title' => 'Corriger l\'adresse de l\'organisateur',
    // Taking part, the organizer's panel also holds their participant page
    'sections' => [
        'participation' => 'Votre participation',
        'organization' => 'Organisation de l\'évènement',
    ],
    'eventDetails' => [
        'location' => 'Lieu (facultatif)',
        'locationPlaceholder' => 'Par exemple : chez Mamie',
        'budget' => 'Budget par cadeau, en € (facultatif)',
        'saved' => 'Infos du jour J enregistrées',
    ],
    'date' => [
        'label' => 'Date de l\'évènement',
        'help' => 'Les données de l\'évènement seront supprimées le {deleted_at}.',
    ],
    'reveal' => [
        'button' => 'Me révéler les cibles',
        'done' => 'Cibles révélées à vous seul(e) le :date. Les participant(e)s voient seulement que vous les avez consultées.',
        'expired' => 'Évènement terminé : la cible de chaque participant(e) est maintenant visible.',
        'show' => 'Réafficher les cibles',
        'hide' => 'Masquer les cibles',
        'confirm' => [
            'title' => 'Vous révéler qui offre à qui ?',
            'body' => 'Vous seul(e) verrez la cible de chaque participant(e), utile en cas de souci de réception ou pour organiser d\'autres évènements. Les participant(e)s ne verront pas les cibles, mais leur page indiquera que vous les avez consultées. C\'est irréversible.',
            'ok' => 'Révéler',
            'cancel' => 'Annuler',
            'value' => 'Me révéler les cibles',
            'help' => 'Saisir "[+!:verification]" en dessous pour confirmer.',
        ],
    ],
    'list' => [
        'target' => 'Cible',
        'name' => 'Nom',
        'email' => 'Adresse Email',
        'status' => 'Status d\'envoi de l\'email',
        'caption' => 'Liste des participant(e)s',
        'withdraw' => 'Retirer',
        'resend_failed' => 'Renvoyer les emails en échec (:count)',
        'received_count' => ':received/:total participant(e)s ont lu leur email (réponse, visite de leur page ou accusé de réception)',
        'wrote_count' => ':wrote/:total participant(e)s ont écrit à leur Père Noël secret',
        'wrote' => 'A écrit à son Père Noël',
        'wrote_help' => 'Cette personne a envoyé au moins un message à son Père Noël secret depuis sa page',
    ],
    'up_and_sent' => 'Modifié avec succès !',
    'renamed' => 'Nom modifié, son ou sa Santa a été prévenu(e)',
    'rename' => [
        'button' => 'Modifier le nom',
        'title' => 'Renommer :name',
        'body' => 'Son ou sa Santa sera prévenu(e) par e-mail du nouveau nom. Les cibles ne changent pas.',
        'ok' => 'Renommer',
        'cancel' => 'Annuler',
        'done' => 'Renommé en :name',
    ],
    'cannot_withdraw' => 'Impossible de retirer :name sans donner à quelqu\'un une personne qu\'il ou elle a exclue',
    'cannot_restore' => 'Impossible de réintégrer :name sans donner à quelqu\'un une personne qu\'il ou elle a exclue',
    'withdrawn' => ':name ne participe plus à l\'évènement.',
    'deleted' => 'Toutes les données de l\'évènement ont été supprimées.',
    'download' => [
        'button' => 'Télécharger le récapitulatif',
        'button-tooltip' => [
            'title' => 'Récapitulatif',
            'content' => 'Ce sont les données telles que vous les avez remplies à la génération de l\'évènement. Seules les adresses e-mail peuvent avoir changé, pour refléter les modifications que vous avez pu faire ici.',
        ],
        'button_initial' => 'Télécharger le récapitulatif initial',
        'button_initial-tooltip' => [
            'title' => 'Récapitulatif initial',
            'content' => 'Ce sont les données telles que vous les avez remplies à la génération de l\'évènement. Seules les adresses e-mail peuvent avoir changé, pour refléter les modifications que vous avez pu faire ici.',
        ],
        // The final CSV availability is computed in the background (ComputeNextSolvable)
        'computing' => 'Calcul en cours : le récapitulatif complété sera proposé ici s\'il est possible.',
        'button_final' => 'Télécharger le récapitulatif complété',
        'button_final-tooltip' => [
            'title' => 'Récapitulatif complété',
            'explain' => 'Les données sont les mêmes que dans le récapitulatif initial mais ont été ajoutées aux exclusions de chaque participant(e) la cible qu\'il a eu durant cet évènement. A moins que ceci amène à un blocage où on ne puisse plus trouver de cible à chaque participant(e) pour la prochaine fois.',
            'limit' => 'Compte tenu de la date de l\'évènement définie, cette fonctionnalité n\'est disponible qu\'après le {expires_at}, jusqu\'au {deleted_at}, ou dès que vous avez révélé les cibles.',
        ],
    ],
    'purge' => [
        'button' => 'Supprimer tout',
        'confirm' => [
            'title' => 'Êtes-vous sûr de vouloir supprimer la totalité des données avant le nettoyage automatique le :deletion ?',
            // Final recap available and draw not expired yet
            'body_final' => 'Vous ne pourrez plus télécharger le récapitulatif des tirages de cet évènement et les participant(e)s ne pourront plus écrire à leur père/mère noël secret. Cette action ne peut être annulée.',
            // Draw expired, final recap may be available or not
            'body_expired' => 'Vous ne pourrez plus télécharger le récapitulatif de cet évènement. Cette action ne peut être annulée.',
            // No final recap available and draw not expired yet
            'body_nofinal' => 'Vous ne pourrez plus télécharger le récapitulatif de cet évènement et les participant(e)s ne pourront plus écrire à leur père/mère noël secret. Cette action ne peut être annulée.',
            'value' => 'Supprimer toutes les données',
            // Use !: not to be transformed by vue-i18n-generator
            'help' => 'Saisir "[+!:verification]" en dessous pour confirmer.',
            'ok' => 'Ok',
            'cancel' => 'Annuler',
        ],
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
        'confirm_add' => [
            'title' => 'Ajouter {name} à l\'évènement ?',
            'body' => '{name} recevra sa cible par email, et une autre personne changera de cible (elle sera prévenue). {name} n\'aura aucune exclusion. Cette action ne peut être annulée.',
        ],
        'confirm_multi' => [
            'title' => 'Valider les modifications ?',
            'body' => '{add} ajout(s) et {remove} retrait(s). Chaque personne dont la cible change recevra un seul email. Cette action ne peut être annulée.',
        ],
    ],
    // Withdrew from their page, kept aside: the organizer can bring them back
    'withdrawn' => [
        'title' => 'Désistements',
        'help' => 'Ces personnes se sont désistées depuis leur page. Si quelqu\'un d\'autre avait reçu leur email, réintégrez-les avec la bonne adresse : elles recevront leur cible.',
        'date' => 'Le {date}',
        'button' => 'Réintégrer',
        'prompt_title' => 'Réintégrer {name} ?',
        'prompt_body' => '{name} reviendra dans le tirage avec ses exclusions et recevra sa cible à cette adresse (corrigez-la si quelqu\'un d\'autre avait reçu son email). Une autre personne changera de cible.',
        'ok' => 'Réintégrer',
        'cancel' => 'Annuler',
        'done' => '{name} participe de nouveau',
    ],
    'withdraw' => [
        'button' => 'Retirer',
        'confirm' => [
            'title' => 'Êtes-vous sûr de vouloir retirer {name} de l\'évènement ?',
            'body' => 'Tous les messages reçu de sa cible seront transmis à son nouveau père/mère noël secret. Cette action ne peut être annulée.',
            'value' => 'Annuler la participation',
            // Use !: not to be transformed by vue-i18n-generator
            'help' => 'Saisir "[+!:verification]" en dessous pour confirmer.',
            'ok' => 'Ok',
            'cancel' => 'Annuler',
        ],
    ],
    'expired' => 'Votre évènement est passé ({expires_at}). Certaines actions ne sont plus disponibles, comme réenvoyer le nom de la cible à un(e) participant(e).',
    'force' => [
        'title' => 'Forcer le retrait ?',
        'body' => 'Vous pouvez le forcer : les exclusions seront ignorées pour ce changement, et un(e) père/mère noël pourra recevoir une personne qu\'il ou elle avait exclue.',
    ],
];
