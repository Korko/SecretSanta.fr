<?php

declare(strict_types=1);

return [
    'inputEdit' => [
        'update' => 'Modifier',
        'updating' => 'Sauvegarde en cours',
        'updated' => 'Changement effectué',
        'submit' => 'Valider',
        'cancel' => 'Annuler',
        'error' => 'Erreur : :error',
        'redo' => 'Tenter à nouveau',
    ],

    'nav' => [
        'what' => 'Qu\'est-ce que c\'est ?',
        'how' => 'Comment faire ?',
        'go' => 'Allez, c\'est parti !',
        'faq' => 'Foire Aux Questions',
    ],

    'title' => 'Secret Santa .fr',
    'subtitle' => 'Offrez-vous des cadeaux... secrètement !',

    'fyi' => 'Pour votre information',

    'section' => [
        'what' => [
            'title' => 'Qu\'est-ce que c\'est ?',
            'subtitle' => 'Description du Secret Santa',
            'heading1' => 'Le principe',
            'content1' => "On le nomme Père Noël Secret, Noël Canadien, Secret Santa est un moyen drôle et original de s'offrir anonymement des cadeaux entre amis, collègues...
Le déroulement est simple : chaque participant reçoit, de façon aléatoire, le nom de la personne à qui il devra faire un cadeau.
Le montant du cadeau est généralement fixé au préalable (2€, 5€, 10€...)
Le but n'est pas forcément de faire un beau cadeau mais d'être créatif !",
            'notice' => 'secretsanta.fr est entièrement gratuit et sans publicité.
Tout est payé par le développeur lui-même.
Si cet outil vous plait, pensez à faire un don.
:button',
        ],
        'how' => [
            'title' => 'Comment faire ?',
            'subtitle' => 'Vous allez voir, c\'est très simple !',
            'heading1' => 'Première étape : lister les participant(e)s',
            'content1' => "Grâce aux boutons \"Ajouter un(e) participant(e)\" et \"Enlever un(e) participant(e)\", il est possible d'ajuster le nombre de personnes.
Pour chaque personne, indiquez un nom/prénom ou un pseudonyme, et une adresse email.
Deux participant(e)s ne peuvent avoir le même nom, sinon il est impossible de les différencier.
A noter que secretsanta.fr est conçu de façon à ce qu'une personne ne puisse pas se piocher elle-même.",
            'heading2' => 'Deuxième étape : préciser les exclusions',
            'content2' => "Ajoutez des exclusions. Si vous ne voulez pas que deux participant(e)s puissent se piocher l'un l'autre, remplissez le champ \"Exclusions\".",
            'heading3' => 'Troisième étape : préparer l\'e-mail',
            'content3' => "Il ne vous reste plus qu'à remplir le titre et le corps du courriel que les participant(e)s recevront.
Le mot clef \"{TARGET}\" est obligatoire dans le corps du message, il sera automatiquement replacé par le nom de la \"cible\" de chaque participant.
(Optionel) Vous pouvez aussi utiliser le mot clef \"{SANTA}\" qui sera remplacé par le nom du destinataire du message.
Vous pourriez inclure par exemple la phrase \"Bonjour {SANTA}, tu devras faire un cadeau à {TARGET}\".",
            'notice' => 'secretsanta.fr ne sauvegarde vos données que lorsque cela est requis.
Celles-ci sont chiffrées pour être inutilisables sans action de votre part.
Aucune de ces données ne seront partagées et vous avez le contrôle total sur celles-ci.
Le code source est disponible sur :link',
            'heading4' => 'Et après ?',
            'content4' => "Jusqu'au jour de l'évènement spécifiée à la fin, les participant(e)s peuvent écrire un mot à leur Santa depuis un lien qu'ils reçoivent par email.
Celui-ci ne peut, en revanche, pas répondre, au risque de dévoiler son identité.
L'organisateur/organisatrice dispose aussi d'une interface dédiée pour retrouver le récapitulatif des participant(e)s et des exclusions.",
            'notice' => 'secretsanta.fr ne sauvegarde vos données que lorsque cela est requis.
Celles-ci sont chiffrées pour être inutilisables sans action de votre part.
Aucune de ces données ne seront partagées et vous avez le contrôle total sur celles-ci.
Le code source est disponible sur :link',
        ],
        'go' => [
            'title' => 'À vous de jouer !',
            'subtitle' => 'Remplissez, cliquez et c\'est parti !',
        ],
    ],

    'waiting' => 'Formulaire en cours de création. Si ce message reste affiché, essayez de rafraichir la page, sinon contactez moi par mail (<a href="mailto:&#x6a;&#x65;&#x72;&#x65;&#x6d;&#x79;&#x2e;&#x6c;&#x65;&#x6d;&#x65;&#x73;&#x6c;&#x65;&#x40;&#x6b;&#x6f;&#x72;&#x6b;&#x6f;&#x2e;&#x66;&#x72;">&#x6a;&#x65;&#x72;&#x65;&#x6d;&#x79;&#x2e;&#x6c;&#x65;&#x6d;&#x65;&#x73;&#x6c;&#x65;&#x40;&#x6b;&#x6f;&#x72;&#x6b;&#x6f;&#x2e;&#x66;&#x72;</a>) ou via <a href="https://github.com/Korko">GitHub</a>. Merci.',

    'success' => 'Envoyé avec succès !',

    'organizerIn' => 'L\'organisateur/organisatrice participe',
    'organizerOut' => 'L\'organisateur/organisatrice ne participe pas',

    'organizer' => [
        'title' => 'Détails de l\'organisateur/organisatrice',
        'name' => 'Nom ou pseudonyme de l\'organisateur/organisatrice',
        'email' => 'Adresse e-mail de l\'organisateur/organisatrice',
    ],

    'participants' => [
        'title' => 'Détails des participant(e)s',
        'import' => 'Importer depuis un fichier',
        'importing' => 'Import en cours',
        'caption' => 'Liste des participats',
    ],

    'participant' => [
        'organizer' => 'Organisateur·rice',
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
            'remove' => 'Retirer l\'exclusion :name',
            'help' => 'Une exclusion s\'applique dans les deux sens : la flèche de chaque étiquette permet de la limiter à un seul sens (celles importées d\'un fichier gardent le sens du fichier).',
        ],
        'remove' => 'Enlever',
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

    'mail' => [
        'title' => [
            'label' => 'Titre du mail',
            'placeholder' => 'ex : Soirée secretsanta du 23 décembre chez Martin, {SANTA} ta cible est...',
        ],
        'content' => [
            'label' => 'Contenu du mail',
            'placeholder' => 'ex : Salut {SANTA}, pour la soirée secret santa, ta cible c\'est {TARGET}. Pour rappel, le montant du cadeau est de 3€ !',
            'tip1' => 'Utilisez ":santa" pour le nom de celui qui recevra le mail et ":target" pour le nom de sa cible.',
            'tip2' => 'Conseil : Pensez à rappeler la date, le lieu ainsi que le montant du cadeau.',
        ],
        'post' => '----
Pour écrire à votre Secret Santa, allez sur la page suivante : :link
via SecretSanta.fr',
    ],

    'data-expiration' => 'Date de l\'évènement : ',
    'data-expiration-tooltip' => [
        'title' => 'Date de l\'évènement',
        'interface' => 'Une interface dédiée vous permettra d\'accéder à un récapitulatif des participant(e)s jusqu\'au jour de l\'évènement.',
        'deletion' => 'Toutes les données stockées seront supprimées une semaine après.',
    ],

    'submit' => 'Lancez l\'aléatoire !',

    'paypal' => [
        'alt' => 'PayPal, le réflexe sécurité pour payer en ligne',
    ],

    'k' => [
        // Why the draw failed (DrawTracking::REASON_*), shown by randomForm.vue
        'failed' => [
            'title' => 'Le tirage n\'a pas pu se faire',
            'no_solution' => 'Aucun tirage ne respecte toutes les exclusions. Retirez-en quelques-unes, puis relancez le tirage.',
            'limit' => 'Le tirage a pris trop de temps avec autant de participant(e)s et d\'exclusions. Retirez quelques exclusions, puis relancez le tirage.',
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
        'nameOf' => 'Nom ou pseudonyme du participant {n}',
        'emailOf' => 'Adresse e-mail du participant {n}',
        'exclusionsOf' => 'Exclusions du participant {n}',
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
        'newDraw' => 'Organiser un autre tirage',
        'seal' => 'Gardé secret par SecretSanta.fr : vos données sont chiffrées et ne sont jamais partagées.',
        'solving' => 'Tirage en cours… Les e-mails partent dès qu\'il est terminé.',
        'failed' => [
            'no_solution' => 'Les exclusions que vous avez choisies ne permettent pas d\'attribuer une cible par participant.',
            'limit' => 'Ce lien pour un tirage plus grand a déjà été utilisé ou n\'est pas valide. La limite habituelle de participant(e)s s\'applique.',
            'error' => 'Une erreur interne est survenue. Veuillez réessayer plus tard.',
        ],
        'success' => 'C\'est parti ! Chaque participant(e) reçoit son e-mail dans les minutes qui suivent.',
    ],
];
