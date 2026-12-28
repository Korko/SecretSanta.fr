export default {
    "fr": {
        "common": {
            "internal": "Une erreur est survenue",
            "form": {
                "send": "Envoyer",
                "sending": "Envoi en cours",
                "sent": "Envoyé",
                "reset": "Commencer un nouveau tirage"
            },
            "modal": {
                "close": "Fermer"
            },
            "email": {
                "recent": "Vous ne pouvez pas relancer un même email trop rapidement",
                "bounce": {
                    "address": "Adresse inexistante : à corriger",
                    "full": "Boîte de réception pleine : à renvoyer plus tard",
                    "refused": "Refusé par le serveur du destinataire, l'adresse n'est pas en cause"
                }
            },
            "csv": {
                "generated": "Fichier généré le {date} sur {app} ({url})",
                "usage": "Ce fichier peut être utilisé pour préremplir les participants ainsi que les exclusions associées"
            },
            "confirm": {
                "type": "Pour confirmer, tapez « {word} »",
                "cancel": "Annuler"
            },
            "notify": {
                "noted": "C'est noté",
                "home": "Revenir à l'accueil",
                "close": "Fermer",
                "fix": "Corriger",
                "understood": "Compris",
                "enter_code": "Saisir le code",
                "fixed_organizer": "Adresse corrigée",
                "resent_organizer": "E-mail renvoyé",
                "code_sent": "Code envoyé",
                "email_changed": "Adresse modifiée",
                "idea_sent": "Votre idée est partie",
                "withdrawn": "Vous ne participez plus",
                "deleted": "Données supprimées",
                "edited": "Modifications enregistrées",
                "link_used": "Ce lien a déjà servi",
                "good_to_know": "Bon à savoir",
                "error": {
                    "title": "Ça n'a pas marché",
                    "body": "Une erreur est survenue de notre côté. Réessayez dans quelques minutes."
                }
            }
        },
        "dearsanta": {
            "report": {
                "question": "Un problème ?",
                "not_participating": "Je n'ai jamais demandé à participer",
                "cancel": "Annuler le signalement",
                "sent": {
                    "not_me": "{organizer} a été prévenu(e) par email que cet email ne vous était pas destiné, pour corriger l'adresse.",
                    "not_participating": "{organizer} a été prévenu(e) par email que vous ne participez pas."
                }
            },
            "email": {
                "open": "Changer d'adresse",
                "new": "Nouvelle adresse",
                "send_code": "Recevoir un code",
                "code": "Code reçu à {email} :",
                "confirm": "Confirmer",
                "code_sent": "Un code vient d'être envoyé à **{email}**. Saisissez-le ici pour confirmer le changement.",
                "changed": "Vos e-mails arriveront désormais à **{email}**. Le nom de votre cible vient d'y être renvoyé.",
                "wrong_code": "Ce code n'est pas le bon.",
                "expired": "Ce code n'est plus valable, demandez-en un nouveau.",
                "same": "C'est déjà votre adresse."
            },
            "withdraw": {
                "button": "Je ne veux plus participer",
                "done": "Votre Secret Santa a reçu une nouvelle cible et **{organizer}**, qui organise, a été prévenu(e). Cette page ne fonctionnera plus.",
                "blocked": "Votre désistement donnerait à quelqu'un une personne qu'il ou elle a exclue. Demandez à {organizer} de vous retirer depuis sa page d'organisation."
            },
            "suggestion": {
                "recipient": "Pour qui ?",
                "choose": "Choisir un(e) participant(e)",
                "content": "Votre idée",
                "placeholder": "Elle adore les jeux de société...",
                "send": "Envoyer l'idée",
                "list": "Idées envoyées"
            }
        },
        "faq": {
            "categories": {
                "general": "Générales",
                "technical": "Techniques"
            }
        },
        "form": {
            "organizer": {
                "email": "Adresse e-mail de l'organisateur/organisatrice"
            },
            "participants": {
                "import": "Importer depuis un fichier",
                "importing": "Import en cours"
            },
            "participant": {
                "name": {
                    "label": "Nom ou pseudonyme",
                    "placeholder": "exemple : Paul ou Korko"
                },
                "email": {
                    "label": "Adresse e-mail",
                    "placeholder": "exemple : guillaume@example.fr",
                    "suggest": "Vouliez-vous dire {email} ?"
                },
                "exclusions": {
                    "label": "Exclusions",
                    "placeholder": "Aucune exclusion",
                    "noOptions": "Liste vide",
                    "noResult": "Aucun résultat",
                    "both": "Dans les deux sens : cliquer pour limiter à un seul sens",
                    "oneWay": "Un seul sens : cliquer pour appliquer dans les deux sens",
                    "derived": "Ajoutée depuis la ligne de {name}",
                    "removeDerived": "Ne plus exclure dans ce sens ({name} garde son exclusion en sens unique)",
                    "remove": "Retirer l'exclusion {name}",
                    "help": "Une exclusion s'applique dans les deux sens : la flèche de chaque étiquette permet de la limiter à un seul sens (celles importées d'un fichier gardent le sens du fichier)."
                },
                "add": "Ajouter un(e) participant(e)"
            },
            "csv": {
                "title": "Importer une liste de participant(e)s depuis un fichier CSV",
                "help": "Comment créer un fichier CSV avec {excel} Microsoft Office Excel {elink} ou {calc} Libre Office Calc {elink}",
                "format": "Afin que votre fichier CSV fonctionne, voici le format attendu :",
                "column1": "Nom du/de la participant(e)",
                "column2": "Adresse e-mail",
                "column3": "Exclusions (noms séparés par une virgule)",
                "warning": "Attention, l'import de ces données supprimera les participant(e)s déjà renseignés.",
                "cancel": "Annuler",
                "import": "Importer",
                "importError": {
                    "title": "Import impossible",
                    "body": "Le fichier n'a pas pu être importé. Vérifiez son format, puis réessayez."
                },
                "importSuccess": "Liste importée",
                "analyzing": "Chargement en cours..."
            },
            "k": {
                "failed": {
                    "title": "Le tirage n'a pas pu se faire",
                    "no_solution": "Aucun tirage ne respecte toutes les exclusions. Retirez-en quelques-unes, puis relancez le tirage.",
                    "limit": "Le tirage a pris trop de temps avec autant de participant(e)s et d'exclusions. Retirez quelques exclusions, puis relancez le tirage.",
                    "error": "Une erreur est survenue de notre côté. Vos participant(e)s sont toujours là : relancez le tirage dans quelques minutes."
                },
                "stepsNav": "Aller à une étape du formulaire",
                "stepsShort": {
                    "one": "Participants",
                    "two": "Message",
                    "three": "Jour J"
                },
                "steps": {
                    "one": "Les participant(e)s",
                    "two": "Le message",
                    "three": "Le jour J"
                },
                "you": "Vous, l'organisateur·rice",
                "person": "Personne {n}",
                "participate": {
                    "label": "Je participe moi aussi au tirage",
                    "help": "Vous êtes alors tiré(e) au sort comme les autres. Décochez si vous organisez sans participer : vous recevrez seulement le récapitulatif."
                },
                "remove": "Enlever {name}",
                "removeN": "Enlever le participant {n}",
                "eventLabel": "Nom de votre événement",
                "eventPlaceholder": "ex : Noël en famille chez Martin",
                "messageLabel": "Message aux participant(e)s",
                "messagePlaceholder": "Salut {SANTA} ! Pour Noël chez Martin, ta cible c'est {TARGET}. On a hâte de voir vos cadeaux !",
                "insert": "Insérer :",
                "insertSanta": "le nom de la personne qui reçoit le mail",
                "insertTarget": "le nom de sa cible",
                "inserted": "{word} inséré dans le message",
                "date": "Date de l'évènement",
                "location": "Lieu",
                "budget": "Budget par cadeau, en €",
                "optional": "(facultatif)",
                "locationPlaceholder": "ex : chez Martin",
                "dayHelp": "La date reste modifiable par la suite. Jusqu'à cette date, une page dédiée vous donne le récapitulatif des participant(e)s. Toutes les données stockées sont supprimées un mois après.",
                "submit": "Lancer le tirage !",
                "sending": "Tirage en cours…",
                "restart": "Recommencer",
                "reset": "Réinitialiser le formulaire",
                "resetConfirm": "Effacer tout le formulaire (participants, organisateur, message…) ? Cette action est irréversible.",
                "resetDone": "Formulaire réinitialisé",
                "newDraw": "Organiser un autre tirage",
                "seal": "Gardé secret par SecretSanta.fr : vos données sont chiffrées et ne sont jamais partagées.",
                "solving": "Tirage en cours… Les e-mails partent dès qu'il est terminé.",
                "success": "C'est parti ! Chaque participant(e) reçoit son e-mail dans les minutes qui suivent."
            }
        },
        "organizer": {
            "url": "Lien reçu par un participant par email",
            "fix": "Corriger",
            "fix_title": "Corriger l'adresse de l'organisateur",
            "eventDetails": {
                "locationPlaceholder": "Par exemple : chez Mamie",
                "saved": "Infos du jour J enregistrées"
            },
            "date": {
                "label": "Date de l'évènement"
            },
            "reveal": {
                "done": "Cibles révélées à vous seul(e) le {date}. Les participant(e)s voient seulement que vous les avez consultées.",
                "expired": "Évènement terminé : la cible de chaque participant(e) est maintenant visible.",
                "show": "Réafficher les cibles",
                "hide": "Masquer les cibles"
            },
            "list": {
                "target": "Cible",
                "name": "Nom",
                "email": "Adresse Email",
                "caption": "Liste des participant(e)s",
                "resend_failed": "Renvoyer les emails en échec ({count})"
            },
            "up_and_sent": "Modifié avec succès !",
            "renamed": "Nom modifié, son ou sa Santa a été prévenu(e)",
            "rename": {
                "title": "Renommer {name}",
                "body": "Son ou sa Santa sera prévenu(e) par e-mail du nouveau nom. Les cibles ne changent pas.",
                "ok": "Renommer",
                "done": "Renommé en {name}"
            },
            "cannot_withdraw": "Impossible de retirer {name} sans donner à quelqu'un une personne qu'il ou elle a exclue",
            "cannot_restore": "Impossible de réintégrer {name} sans donner à quelqu'un une personne qu'il ou elle a exclue",
            "withdrawn": {
                "title": "Désistements",
                "button": "Réintégrer",
                "prompt_title": "Réintégrer {name} ?",
                "prompt_body": "{name} reviendra dans le tirage avec ses exclusions et recevra sa cible à cette adresse (corrigez-la si quelqu'un d'autre avait reçu son email). Une autre personne changera de cible.",
                "ok": "Réintégrer",
                "done": "{name} participe de nouveau"
            },
            "deleted": "Toutes les données de l'évènement ont été supprimées.",
            "download": {
                "computing": "Calcul en cours : le récapitulatif complété sera proposé ici s'il est possible."
            },
            "purge": {
                "button": "Supprimer tout"
            },
            "report": {
                "refused_email": "Cette adresse a signalé ne pas participer à cet évènement : saisissez-en une autre.",
                "not_me": "Mauvais destinataire",
                "not_participating": "Ne participe pas",
                "help": {
                    "not_me": "La personne qui a reçu cet email indique qu'il ne lui était pas destiné : corrigez l'adresse (sa cible lui a été révélée, vous pouvez aussi la retirer et l'ajouter à nouveau).",
                    "not_participating": "Cette personne indique ne pas participer : vous pouvez la retirer de l'évènement."
                }
            },
            "edit": {
                "warning": "Un(e) participant(e) choisi(e) au hasard pourra voir sa cible changer. Le tirage a eu lieu {when} : plus il est ancien, plus c'est gênant pour cette personne, qui a peut-être déjà acheté son cadeau.",
                "add": "Ajouter",
                "new": "nouveau",
                "undo": "Annuler",
                "multi": "Modifier plusieurs participant(e)s à la fois",
                "validate": "Valider ({add} ajout(s), {remove} retrait(s))",
                "cancel": "Abandonner les modifications",
                "done": "Les participant(e)s concerné(e)s ont été prévenu(e)s par e-mail.",
                "confirm_multi": {
                    "title": "Valider les modifications ?",
                    "body": "{add} ajout(s) et {remove} retrait(s). Chaque personne dont la cible change recevra un seul email. Cette action ne peut être annulée."
                }
            },
            "withdraw": {
                "button": "Retirer"
            },
            "expired": "Votre évènement est passé ({expires_at}). Certaines actions ne sont plus disponibles, comme réenvoyer le nom de la cible à un(e) participant(e).",
            "force": {
                "title": "Forcer le retrait ?",
                "body": "Vous pouvez le forcer : les exclusions seront ignorées pour ce changement, et un(e) père/mère noël pourra recevoir une personne qu'il ou elle avait exclue."
            }
        },
        "pages": {
            "on": "le {date}",
            "send": "Envoyer",
            "aside": "À côté",
            "status": {
                "waiting": "En attente",
                "sent": "Envoyé",
                "received": "Reçu",
                "read": "Lu",
                "error": "En échec",
                "error_unknown": "Adresse à vérifier",
                "delayed": "Retardé",
                "delayed_help": "Le serveur du destinataire a différé la livraison et réessaie : rien à faire pour l'instant."
            },
            "gift": {
                "for": "Pour :",
                "anonymous": "De : anonyme"
            },
            "event": {
                "label": "Le jour J",
                "budget": "{budget} par cadeau",
                "today": "C'est aujourd'hui !",
                "left": "Plus que {n} jour | Plus que {n} jours",
                "left_long": "Plus que {n} jour avant le jour J | Plus que {n} jours avant le jour J",
                "count_before": "Plus que",
                "count_after": "jour | jours"
            },
            "participant": {
                "eyebrow": "Bonjour {name}, voici votre page Secret Santa",
                "you": "Vous",
                "target": {
                    "title": "Vous offrez un cadeau à…",
                    "show": "Afficher ma cible",
                    "hide": "Masquer",
                    "hidden_label": "Pour : cible masquée",
                    "text": "C'est à {name} que vous offrez un cadeau. Cette personne ne sait pas que c'est vous.",
                    "text_hidden": "Votre cible est masquée sur cet appareil.",
                    "thread": "Ce que {name} vous a écrit",
                    "thread_hidden": "Ce que votre cible vous a écrit",
                    "someone": "Votre cible",
                    "empty": "{name} ne vous a pas encore écrit. Ses messages arrivent ici et par e-mail.",
                    "empty_hidden": "Votre cible ne vous a pas encore écrit. Ses messages arrivent ici et par e-mail.",
                    "resend": "Recevoir cette conversation par e-mail"
                },
                "ideas": {
                    "title": "Des idées pour {name}",
                    "text": "Les autres participant(e)s vous soufflent des idées, sans savoir que c'est vous qui offrez.",
                    "empty": "Pas encore d'idée des autres participant(e)s."
                },
                "santa": {
                    "title": "Votre Secret Santa",
                    "tag_label": "Pour : votre Secret Santa, anonyme",
                    "surprise": "Quelqu'un vous a tiré(e) au sort. Surprise le {date} !",
                    "text": "Donnez-lui des pistes : une envie, une taille, une allergie. Vos messages lui arrivent par e-mail.",
                    "empty": "Vous ne lui avez pas encore écrit.",
                    "write": "Écrire à votre Secret Santa",
                    "placeholder": "Une envie, une taille, une allergie…",
                    "hint": "Votre Secret Santa voit votre nom : il ou elle sait déjà à qui offrir."
                },
                "suggest": {
                    "title": "Une idée pour quelqu'un d'autre ?",
                    "text": "Elle part au Secret Santa de la personne choisie, sans que vous sachiez qui c'est.",
                    "for": "Pour {name}"
                },
                "secret": {
                    "secret": "Le secret est bien gardé",
                    "secret_text": "{organizer}, qui organise, n'a pas consulté la liste des cibles. Si c'était le cas, vous le verriez ici.",
                    "revealed": "La liste a été consultée",
                    "revealed_text": "{organizer}, qui organise, a consulté la liste des cibles.",
                    "ended": "L'évènement est terminé",
                    "ended_text": "La liste des cibles est maintenant visible par {organizer}, qui organise."
                },
                "address": {
                    "title": "Votre adresse",
                    "current": "Vos e-mails arrivent à {email}."
                },
                "problem": {
                    "not_me": "Cet e-mail ne m'était pas destiné"
                }
            },
            "withdraw": {
                "title": "Vous désister ?",
                "body": "Vous quitterez le tirage : votre Secret Santa recevra une nouvelle cible, {organizer} sera prévenu(e) par e-mail et cette page ne fonctionnera plus.",
                "warning": "Seul(e) {organizer}, qui organise, pourra vous réintégrer. Si cet e-mail ne vous était pas destiné, choisissez plutôt « Cet e-mail ne m'était pas destiné ».",
                "ok": "Me désister"
            },
            "organizer": {
                "eyebrow": "Votre tableau de bord d'organisateur·rice",
                "received": "a lu son e-mail | ont lu leur e-mail",
                "received_label": "E-mails lus",
                "received_help": "Reçu = aucune erreur 15 min après l'envoi. Lu = une réponse, une visite de sa page ou un accusé de réception.",
                "tabs": "Vos deux rôles",
                "tab_organization": "Organisation",
                "tab_organization_sub": "Gérer le tirage : {received} / {total} e-mails lus",
                "tab_participation": "Ma participation",
                "tab_participation_sub": "Ma cible, mes messages, mon Secret Santa",
                "todo": "À traiter",
                "todo_error": "L'e-mail de {name} n'a pas pu être remis à {email} : {reason}",
                "todo_not_me": "{name} : la personne qui a reçu l'e-mail indique qu'il ne lui était pas destiné. Vérifiez son adresse.",
                "todo_not_participating": "{name} indique ne pas participer. Vous pouvez la retirer du tirage.",
                "todo_withdrawn": "{name} s'est désisté(e) {date}. Son Secret Santa a déjà reçu une nouvelle cible.",
                "participants": "Les participant(e)s",
                "targets_secret": "Les cibles restent secrètes tant que vous ne les révélez pas.",
                "targets_shown": "Les cibles sont visibles : la liste a été révélée, ou l'évènement est passé.",
                "targets_hidden": "Les cibles sont masquées sur cet écran (elles restent considérées comme consultées).",
                "number": "Numéro",
                "email": "Adresse e-mail",
                "reception": "Réception",
                "actions": "Actions",
                "actions_for": "Actions pour {name}",
                "you": "(vous)",
                "secret": "Secret",
                "change_help": "Ajouter, retirer ou réintégrer quelqu'un change la cible d'une personne tirée au hasard, prévenue par e-mail. Plus le tirage est ancien, plus c'est gênant : son cadeau est peut-être déjà acheté.",
                "multi_help": "Plusieurs modifications à la fois : ajoutez et retirez, puis validez. Chaque personne dont la cible change ne reçoit qu'un e-mail.",
                "aside": "Réglages de l'évènement"
            },
            "menu": {
                "rename": "Renommer",
                "resend": "Renvoyer l'e-mail",
                "resent": "E-mail renvoyé à {name}",
                "remove": "Retirer du tirage"
            },
            "fix": {
                "button": "Corriger l'adresse",
                "title": "Corriger l'adresse de {name}",
                "body": "L'e-mail du tirage repart vers la nouvelle adresse dans les minutes qui suivent.",
                "ok": "Corriger et renvoyer"
            },
            "add": {
                "title": "Ajouter un(e) participant(e)",
                "body": "Cette personne recevra sa cible par e-mail, sans exclusion, et une autre personne changera de cible (elle sera prévenue).",
                "body_multi": "Ajouté à la liste des modifications, envoyées quand vous validez."
            },
            "remove": {
                "title": "Retirer {name} du tirage ?",
                "body": "Son Secret Santa recevra une nouvelle cible, choisie au hasard, et sera prévenu par e-mail. La cible de {name} aura un nouveau Secret Santa, qui recevra les messages déjà écrits.",
                "warning": "Une personne tirée au hasard change de cible. Le tirage date du {date} : son cadeau est peut-être déjà acheté.",
                "ok": "Retirer {name}"
            },
            "force": {
                "ok": "Forcer"
            },
            "reveal": {
                "title": "Révéler qui offre à qui ?",
                "body": "Vous verrez la cible de chaque participant(e) : utile en cas de souci de réception, ou pour organiser d'autres évènements avec les mêmes personnes.",
                "warning": "C'est définitif. Chacun verra sur sa page que la liste a été consultée.",
                "word": "révéler",
                "ok": "Révéler les cibles"
            },
            "purge": {
                "title": "Supprimer toutes les données ?",
                "body": "L'évènement, les participant(e)s et tous les messages seront effacés tout de suite, avant le nettoyage automatique du {deletion}.",
                "warning": "Irréversible. Vous ne pourrez plus télécharger les récapitulatifs et personne ne pourra plus écrire à son Secret Santa.",
                "warning_expired": "Irréversible. Vous ne pourrez plus télécharger les récapitulatifs.",
                "word": "supprimer",
                "ok": "Tout supprimer",
                "card": "Tout supprimer",
                "card_text": "Efface l'évènement et toutes ses données avant le nettoyage automatique du {date}. Les participant(e)s ne pourront plus écrire à leur Secret Santa.",
                "card_text_expired": "Efface l'évènement et toutes ses données avant le nettoyage automatique du {date}.",
                "button": "Supprimer toutes les données…"
            },
            "day": {
                "title": "Le jour J",
                "location": "Lieu",
                "budget": "Budget par cadeau, en €",
                "save": "Enregistrer",
                "help": "Les participant(e)s voient ces informations sur leur page. Toutes les données seront supprimées le {date}.",
                "deletion": "Toutes les données seront supprimées le {date}."
            },
            "recaps": {
                "title": "Récapitulatifs",
                "init": "Liste des participant(e)s (CSV)",
                "init_help": "Telle que remplie au lancement, avec les adresses corrigées depuis.",
                "final": "Récapitulatif pour l'an prochain",
                "final_help": "La cible de chacun y est ajoutée à ses exclusions, pour ne pas retomber sur les mêmes duos. Disponible après le {date}, ou dès que vous révélez les cibles."
            },
            "secret": {
                "title": "Le secret",
                "text": "Personne, pas même vous, ne sait qui offre à qui. En cas de souci, vous pouvez révéler la liste : c'est définitif, et chacun le verra sur sa page.",
                "button": "Révéler les cibles…"
            }
        },
        "validation": {
            "custom": {
                "randomform": {
                    "participant-organizer": {
                        "required": "Vous devez spécifier si l'organisateur participe ou non à l'évènement."
                    },
                    "title": {
                        "required": "Le titre de l'email est requis."
                    },
                    "content": {
                        "required": "Le contenu de l'email est requis.",
                        "contains_text": "Le contenu de l'email doit contenir le mot {TARGET} pour indiquer la cible."
                    },
                    "location": {
                        "max": "Le lieu ne peut pas dépasser 255 caractères."
                    },
                    "budget": {
                        "format": "Le budget doit être un montant en euros, par exemple 20.",
                        "max": "Le budget ne peut pas dépasser 100 000 €."
                    },
                    "expiration": {
                        "required": "La date d'expiration est requise.",
                        "min": "La date d'expiration ne peut pas précéder demain.",
                        "max": "La date d'expiration ne peut pas dépasser un an.",
                        "format": "La date d'expiration doit respecter le format année-mois-jour exemple: 2022-02-05."
                    },
                    "participants": {
                        "length": "Il faut au moins 3 participant(e)s",
                        "max": "Le nombre de participant(e)s est limité à {max}. Pour un tirage plus grand, contactez l'administrateur : {email}"
                    },
                    "organizer": {
                        "name": {
                            "required": "Le nom de l'organisateur/organisatrice est requis."
                        },
                        "email": {
                            "required": "Cette adresse email est requise.",
                            "format": "Le format de cette adresse est invalide."
                        }
                    },
                    "participant": {
                        "name": {
                            "required": "Ce/Cette participant(e) est requis (au moins 3 personnes).",
                            "distinct": "Ce/Cette participant(e) n'a pas un nom unique."
                        },
                        "email": {
                            "required": "Cette adresse email est requise.",
                            "format": "Le format de cette adresse est invalide."
                        }
                    }
                },
                "dearSanta": {
                    "content": {
                        "required": "Le contenu du message est requis."
                    },
                    "email": {
                        "required": "La nouvelle adresse est requise.",
                        "format": "Le format de l'adresse n'est pas valide."
                    },
                    "code": {
                        "required": "Le code est requis."
                    },
                    "recipient": {
                        "required": "Choisissez la personne à qui l'idée est destinée."
                    }
                },
                "organizer": {
                    "email": {
                        "required": "La nouvelle adresse est requise.",
                        "format": "Le format de l'adresse n'est pas valide."
                    }
                },
                "fixOrganizer": {
                    "url": {
                        "required": "L'URL est requise.",
                        "format": "L'URL n'est pas valide."
                    },
                    "email": {
                        "required": "L'adresse email est requise.",
                        "format": "Le format de l'adresse n'est pas valide."
                    }
                }
            }
        }
    }
}
