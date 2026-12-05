<?php

declare(strict_types=1);

return [
    'internal' => 'Une erreur est survenue',

    'copy_failed' => 'Copie impossible : copiez :text à la main',
    'copied' => 'Copié dans le presse papier',

    'fetcher' => [
        'load' => 'Charger',
        'loading' => 'Chargement en cours...',
    ],

    'form' => [
        'send' => 'Envoyer',
        'sending' => 'Envoi en cours',
        'sent' => 'Envoyé',
        'reset' => 'Commencer un nouveau tirage',
    ],

    'modal' => [
        'close' => 'Fermer',
    ],

    'email' => [
        'redo' => 'Ré-envoyer',
        'status' => [
            'created' => 'En attente d\'envoi',
            'sending' => 'Envoi en cours',
            'sent' => 'Envoyé',
            'error' => 'Erreur',
            'delayed' => 'Retardé, nouvel essai en cours',
            'received' => 'Reçu',
            'read' => 'Lu',
        ],
        'recent' => 'Vous ne pouvez pas relancer un même email trop rapidement',
        // Why it bounced, when the delivery report says (BounceReason)
        'bounce' => [
            'address' => 'Adresse inexistante : à corriger',
            'full' => 'Boîte de réception pleine : à renvoyer plus tard',
            'refused' => 'Refusé par le serveur du destinataire, l\'adresse n\'est pas en cause',
        ],
    ],

    'csv' => [
        'generated' => 'Fichier généré le :date sur :app (:url)',
        'usage' => 'Ce fichier peut être utilisé pour préremplir les participants ainsi que les exclusions associées',
    ],
    'confirm' => [
        'type' => 'Pour confirmer, tapez « {word} »',
        'cancel' => 'Annuler',
    ],
    // Les popups (partials/notify.js) : un titre qui dit ce qui s'est passé, une étiquette qui dit ce qu'elle fait
    'notify' => [
        'noted' => 'C\'est noté',
        'home' => 'Revenir à l\'accueil',
        'close' => 'Fermer',
        'fix' => 'Corriger',
        'understood' => 'Compris',
        'enter_code' => 'Saisir le code',
        'fixed_organizer' => 'Adresse corrigée',
        'resent_organizer' => 'E-mail renvoyé',
        'code_sent' => 'Code envoyé',
        'email_changed' => 'Adresse modifiée',
        'idea_sent' => 'Votre idée est partie',
        'withdrawn' => 'Vous ne participez plus',
        'deleted' => 'Données supprimées',
        'edited' => 'Modifications enregistrées',
        'link_used' => 'Ce lien a déjà servi',
        'good_to_know' => 'Bon à savoir',
        'error' => [
            'title' => 'Ça n\'a pas marché',
            'body' => 'Une erreur est survenue de notre côté. Réessayez dans quelques minutes.',
        ],
    ],
];
