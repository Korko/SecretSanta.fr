<?php

declare(strict_types=1);

return [
    'organizer' => [
        'email' => 'Adresse e-mail de l\'organisateur/organisatrice',
    ],

    'participants' => [
        'import' => 'Importer depuis un fichier',
        'importing' => 'Import en cours',
    ],

    'participant' => [
        'name' => [
            'label' => 'Nom ou pseudonyme',
            'placeholder' => 'exemple : Paul ou Korko',
        ],
        'email' => [
            'label' => 'Adresse e-mail',
            'placeholder' => 'exemple : guillaume@example.fr',
            'suggest' => 'Vouliez-vous dire :email ?',
        ],
        'exclusions' => [
            'label' => 'Exclusions',
            'placeholder' => 'Aucune exclusion',
            'noOptions' => 'Liste vide',
            'noResult' => 'Aucun résultat',
            'both' => 'Dans les deux sens : cliquer pour limiter à un seul sens',
            'oneWay' => 'Un seul sens : cliquer pour appliquer dans les deux sens',
            'derived' => 'Ajoutée depuis la ligne de :name',
            'removeDerived' => 'Ne plus exclure dans ce sens (:name garde son exclusion en sens unique)',
            'remove' => 'Retirer l\'exclusion :name',
            'help' => 'Une exclusion s\'applique dans les deux sens : la flèche de chaque étiquette permet de la limiter à un seul sens (celles importées d\'un fichier gardent le sens du fichier).',
        ],
        'add' => 'Ajouter un(e) participant(e)',
    ],

    'csv' => [
        'title' => 'Importer une liste de participant(e)s depuis un fichier CSV',
        'help' => 'Comment créer un fichier CSV avec :excel Microsoft Office Excel :elink ou :calc Libre Office Calc :elink',
        'format' => 'Afin que votre fichier CSV fonctionne, voici le format attendu :',
        'column1' => 'Nom du/de la participant(e)',
        'column2' => 'Adresse e-mail',
        'column3' => 'Exclusions (noms séparés par une virgule)',
        'warning' => 'Attention, l\'import de ces données supprimera les participant(e)s déjà renseignés.',
        'cancel' => 'Annuler',
        'import' => 'Importer',
        'importError' => [
            'title' => 'Import impossible',
            'body' => 'Le fichier n\'a pas pu être importé. Vérifiez son format, puis réessayez.',
        ],
        'importSuccess' => 'Liste importée',
        'analyzing' => 'Chargement en cours...',
    ],

    'k' => [
        // Why the draw failed (DrawTracking::REASON_*), shown by randomForm.vue
        'failed' => [
            'title' => 'Le tirage n\'a pas pu se faire',
            'no_solution' => 'Aucun tirage ne respecte toutes les exclusions. Retirez-en quelques-unes, puis relancez le tirage.',
            'limit' => 'Ce lien pour un tirage plus grand a déjà été utilisé ou n\'est pas valide. La limite habituelle de participant(e)s s\'applique.',
            'error' => 'Une erreur est survenue de notre côté. Vos participant(e)s sont toujours là : relancez le tirage dans quelques minutes.',
        ],
        'stepsNav' => 'Aller à une étape du formulaire',
        'stepsShort' => [
            'one' => 'Participants',
            'two' => 'Message',
            'three' => 'Jour J',
        ],
        'steps' => [
            'one' => 'Les participant(e)s',
            'two' => 'Le message',
            'three' => 'Le jour J',
        ],
        'you' => 'Vous, l\'organisateur·rice',
        'person' => 'Personne {n}',
        'participate' => [
            'label' => 'Je participe moi aussi au tirage',
            'help' => 'Vous êtes alors tiré(e) au sort comme les autres. Décochez si vous organisez sans participer : vous recevrez seulement le récapitulatif.',
        ],
        'remove' => 'Enlever {name}',
        'removeN' => 'Enlever le participant {n}',
        'eventLabel' => 'Nom de votre événement',
        'eventPlaceholder' => 'ex : Noël en famille chez Martin',
        'messageLabel' => 'Message aux participant(e)s',
        'messagePlaceholder' => 'Salut {SANTA} ! Pour Noël chez Martin, ta cible c\'est {TARGET}. On a hâte de voir vos cadeaux !',
        'insert' => 'Insérer :',
        'insertSanta' => 'le nom de la personne qui reçoit le mail',
        'insertTarget' => 'le nom de sa cible',
        'inserted' => '{word} inséré dans le message',
        'date' => 'Date de l\'évènement',
        'location' => 'Lieu',
        'budget' => 'Budget par cadeau, en €',
        'optional' => '(facultatif)',
        'locationPlaceholder' => 'ex : chez Martin',
        'dayHelp' => 'La date reste modifiable par la suite. Jusqu\'à cette date, une page dédiée vous donne le récapitulatif des participant(e)s. Toutes les données stockées sont supprimées un mois après.',
        'submit' => 'Lancer le tirage !',
        'sending' => 'Tirage en cours…',
        'restart' => 'Recommencer',
        'reset' => 'Réinitialiser le formulaire',
        'resetConfirm' => 'Effacer tout le formulaire (participants, organisateur, message…) ? Cette action est irréversible.',
        'resetDone' => 'Formulaire réinitialisé',
        'newDraw' => 'Organiser un autre tirage',
        'seal' => 'Gardé secret par SecretSanta.fr : vos données sont chiffrées et ne sont jamais partagées.',
        'solving' => 'Tirage en cours… Les e-mails partent dès qu\'il est terminé.',
        'success' => 'C\'est parti ! Chaque participant(e) reçoit son e-mail dans les minutes qui suivent.',
        'organizerEmail' => 'Votre e-mail part à {email}.',
    ],
];
