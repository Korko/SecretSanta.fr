export default {
    "en": {
        "common": {
            "internal": "An error occurred",
            "form": {
                "send": "Send",
                "sending": "Sending",
                "sent": "Sent",
                "reset": "Start a new draw"
            },
            "modal": {
                "close": "Close"
            },
            "email": {
                "recent": "You cannot resend the same email so quickly",
                "bounce": {
                    "address": "This address doesn't exist: fix it",
                    "full": "Mailbox full: send it again later",
                    "refused": "Refused by the recipient's server, the address isn't the problem"
                }
            },
            "csv": {
                "generated": "File generated on {date} on {app} ({url})",
                "usage": "This file can be used to prefill the participants and their exclusions"
            },
            "confirm": {
                "type": "To confirm, type “{word}”",
                "cancel": "Cancel"
            },
            "notify": {
                "noted": "Got it",
                "home": "Back to the home page",
                "close": "Close",
                "fix": "Fix it",
                "understood": "Understood",
                "enter_code": "Enter the code",
                "fixed_organizer": "Address fixed",
                "resent_organizer": "Email sent again",
                "code_sent": "Code sent",
                "email_changed": "Address changed",
                "idea_sent": "Your idea is on its way",
                "withdrawn": "You no longer take part",
                "deleted": "Data deleted",
                "edited": "Changes saved",
                "link_used": "This link was already used",
                "good_to_know": "Good to know",
                "error": {
                    "title": "That didn't work",
                    "body": "Something went wrong on our side. Please try again in a few minutes."
                }
            }
        },
        "dearsanta": {
            "report": {
                "question": "A problem?",
                "not_participating": "I never asked to take part",
                "cancel": "Cancel the report",
                "sent": {
                    "not_me": "{organizer} was told by email that this email wasn't for you, to fix the address.",
                    "not_participating": "{organizer} was told by email that you are not taking part."
                }
            },
            "email": {
                "open": "Change address",
                "new": "New address",
                "send_code": "Get a code",
                "code": "Code sent to {email}:",
                "confirm": "Confirm",
                "code_sent": "A code has just been sent to **{email}**. Type it here to confirm the change.",
                "changed": "Your emails will now go to **{email}**. Your target's name has just been sent there again.",
                "wrong_code": "This code is not the right one.",
                "expired": "This code is no longer valid, ask for a new one.",
                "same": "This is already your address."
            },
            "withdraw": {
                "button": "I no longer want to take part",
                "done": "Your Secret Santa got a new target and **{organizer}**, who organizes the event, has been told. This page will no longer work.",
                "blocked": "Your withdrawal would give someone a person they excluded. Ask {organizer} to remove you from their organizer page."
            },
            "suggestion": {
                "recipient": "For whom?",
                "choose": "Choose a participant",
                "content": "Your idea",
                "placeholder": "She loves board games...",
                "send": "Send the idea",
                "list": "Ideas sent"
            }
        },
        "faq": {
            "categories": {
                "general": "General",
                "technical": "Technical"
            }
        },
        "form": {
            "organizer": {
                "email": "Organizer email address"
            },
            "participants": {
                "import": "Import from a file",
                "importing": "Importing"
            },
            "participant": {
                "name": {
                    "label": "Name or nickname",
                    "placeholder": "e.g. Paul or Korko"
                },
                "email": {
                    "label": "Email address",
                    "placeholder": "e.g. michael@aol.com",
                    "suggest": "Did you mean {email}?"
                },
                "exclusions": {
                    "label": "Exclusions",
                    "placeholder": "No exclusion",
                    "noOptions": "Empty list",
                    "noResult": "No result",
                    "both": "Both ways: click to apply one way only",
                    "oneWay": "One way only: click to apply both ways",
                    "derived": "Added from {name}'s row",
                    "removeDerived": "Stop excluding this way ({name} keeps a one-way exclusion)",
                    "remove": "Remove the exclusion {name}",
                    "help": "An exclusion applies both ways: the arrow on each tag limits it to one way (imported ones keep the file's direction)."
                },
                "add": "Add a participant"
            },
            "csv": {
                "title": "Import a list of participants from a CSV file",
                "help": "How to create a CSV file with {excel} Microsoft Office Excel {elink} or {calc} LibreOffice Calc {elink}",
                "format": "For your CSV file to work, here is the expected format:",
                "column1": "Participant name",
                "column2": "Email address",
                "column3": "Exclusions (comma-separated names)",
                "warning": "Warning, importing this data will remove the participants already entered.",
                "cancel": "Cancel",
                "import": "Import",
                "importError": {
                    "title": "Import failed",
                    "body": "The file could not be imported. Check its format, then try again."
                },
                "importSuccess": "List imported",
                "analyzing": "Loading..."
            },
            "k": {
                "failed": {
                    "title": "The draw could not be made",
                    "no_solution": "No draw fits all the exclusions. Remove a few of them, then run the draw again.",
                    "limit": "The draw took too long with that many participants and exclusions. Remove a few exclusions, then run the draw again.",
                    "error": "Something went wrong on our side. Your participants are still here: run the draw again in a few minutes."
                },
                "stepsNav": "Go to a step of the form",
                "stepsShort": {
                    "one": "Participants",
                    "two": "Message",
                    "three": "Big day"
                },
                "steps": {
                    "one": "The participants",
                    "two": "The message",
                    "three": "The big day"
                },
                "you": "You, the organizer",
                "person": "Person {n}",
                "participate": {
                    "label": "I take part in the draw too",
                    "help": "You are then drawn like everyone else. Uncheck if you organize without taking part: you will only get the summary."
                },
                "remove": "Remove {name}",
                "removeN": "Remove participant {n}",
                "eventLabel": "Name of your event",
                "eventPlaceholder": "e.g. Family Christmas at Martin's",
                "messageLabel": "Message to the participants",
                "messagePlaceholder": "Hi {SANTA}! For Christmas at Martin's, your target is {TARGET}. Can't wait to see your gifts!",
                "insert": "Insert:",
                "insertSanta": "the name of the person receiving the email",
                "insertTarget": "the name of their target",
                "inserted": "{word} inserted in the message",
                "date": "Date of the event",
                "location": "Location",
                "budget": "Budget per gift, in €",
                "optional": "(optional)",
                "locationPlaceholder": "e.g. at Martin's",
                "dayHelp": "The date can be changed later. Until then, a dedicated page gives you the summary of the participants. All stored data is deleted one month later.",
                "submit": "Start the draw!",
                "sending": "Drawing…",
                "restart": "Start over",
                "reset": "Reset the form",
                "resetConfirm": "Clear the whole form (participants, organizer, message…)? This cannot be undone.",
                "resetDone": "Form reset",
                "newDraw": "Organize another draw",
                "seal": "Kept secret by SecretSanta.fr: your data is encrypted and never shared.",
                "solving": "Drawing in progress… Emails go out as soon as it is done.",
                "success": "Here we go! Every participant gets their email within the next few minutes."
            }
        },
        "organizer": {
            "url": "Link received by a participant by email",
            "fix": "Fix",
            "fix_title": "Fix the organizer's address",
            "eventDetails": {
                "locationPlaceholder": "E.g. at Grandma's",
                "saved": "Event day details saved"
            },
            "date": {
                "label": "Event date"
            },
            "reveal": {
                "done": "Targets revealed to you only on {date}. Participants only see that you viewed them.",
                "expired": "The event is over: every participant's target is now visible.",
                "show": "Show targets",
                "hide": "Hide targets"
            },
            "list": {
                "target": "Target",
                "name": "Name",
                "email": "Email address",
                "caption": "List of participants",
                "resend_failed": "Resend failed emails ({count})"
            },
            "up_and_sent": "Successfully updated!",
            "renamed": "Name changed, their Santa was told",
            "rename": {
                "title": "Rename {name}",
                "body": "Their Santa will be told the new name by email. Targets do not change.",
                "ok": "Rename",
                "done": "Renamed to {name}"
            },
            "cannot_withdraw": "Unable to remove {name} without giving someone a person they excluded",
            "cannot_restore": "Unable to bring {name} back without giving someone a person they excluded",
            "withdrawn": {
                "title": "Withdrawals",
                "button": "Bring back",
                "prompt_title": "Bring {name} back?",
                "prompt_body": "{name} will be back in the draw with their exclusions and get their target at this address (fix it if someone else had got their email). Another person will change target.",
                "ok": "Bring back",
                "done": "{name} takes part again"
            },
            "deleted": "All the event's data has been deleted.",
            "download": {
                "computing": "Computing: the completed summary will be offered here if possible."
            },
            "purge": {
                "button": "Delete everything"
            },
            "report": {
                "refused_email": "This address reported not taking part in this event: enter another one.",
                "not_me": "Wrong recipient",
                "not_participating": "Not taking part",
                "help": {
                    "not_me": "Whoever received this email says it wasn't for them: fix the address (they saw the target, you can also remove and add them again).",
                    "not_participating": "This person says they are not taking part: you can remove them from the event."
                }
            },
            "edit": {
                "warning": "A randomly chosen participant may get a new target. The draw took place {when}: the older it is, the more inconvenient for that person, who may already have bought their gift.",
                "add": "Add",
                "new": "new",
                "undo": "Undo",
                "multi": "Change several participants at once",
                "validate": "Confirm ({add} added, {remove} removed)",
                "cancel": "Discard changes",
                "done": "The participants concerned have been notified by email.",
                "confirm_multi": {
                    "title": "Confirm the changes?",
                    "body": "{add} added and {remove} removed. Each person whose target changes will receive a single email. This action cannot be undone."
                }
            },
            "withdraw": {
                "button": "Remove"
            },
            "expired": "Your event is over ({expires_at}). Some actions are no longer available, such as resending the target name to a participant.",
            "force": {
                "title": "Force the removal?",
                "body": "You can force it: the exclusions will be ignored for this change, and a secret santa may get a person they had excluded."
            }
        },
        "pages": {
            "on": "on {date}",
            "send": "Send",
            "aside": "Alongside",
            "status": {
                "waiting": "Waiting",
                "sent": "Sent",
                "received": "Received",
                "read": "Read",
                "error": "Failed",
                "error_unknown": "Address to check",
                "delayed": "Delayed",
                "delayed_help": "The recipient's server postponed the delivery and is retrying: nothing to do for now."
            },
            "gift": {
                "for": "For:",
                "anonymous": "From: anonymous"
            },
            "event": {
                "label": "The big day",
                "budget": "{budget} per gift",
                "today": "It's today!",
                "left": "{n} day left | {n} days left",
                "left_long": "{n} day left before the big day | {n} days left before the big day",
                "count_before": "Only",
                "count_after": "day left | days left"
            },
            "participant": {
                "eyebrow": "Hello {name}, here is your Secret Santa page",
                "you": "You",
                "target": {
                    "title": "You are giving a gift to…",
                    "show": "Show my target",
                    "hide": "Hide",
                    "hidden_label": "For: hidden target",
                    "text": "You are giving a gift to {name}. They do not know it is you.",
                    "text_hidden": "Your target is hidden on this device.",
                    "thread": "What {name} wrote to you",
                    "thread_hidden": "What your target wrote to you",
                    "someone": "Your target",
                    "empty": "{name} has not written to you yet. Their messages arrive here and by email.",
                    "empty_hidden": "Your target has not written to you yet. Their messages arrive here and by email.",
                    "resend": "Get this conversation by email"
                },
                "ideas": {
                    "title": "Ideas for {name}",
                    "text": "The other participants give you ideas, without knowing you are the one giving.",
                    "empty": "No idea from the other participants yet."
                },
                "santa": {
                    "title": "Your Secret Santa",
                    "tag_label": "To: your Secret Santa, anonymous",
                    "surprise": "Someone drew you. Surprise on {date}!",
                    "text": "Give them hints: a wish, a size, an allergy. Your messages reach them by email.",
                    "empty": "You have not written to them yet.",
                    "write": "Write to your Secret Santa",
                    "placeholder": "A wish, a size, an allergy…",
                    "hint": "Your Secret Santa sees your name: they already know who to give to."
                },
                "suggest": {
                    "title": "An idea for someone else?",
                    "text": "It goes to the Secret Santa of the chosen person, without you knowing who that is.",
                    "for": "For {name}"
                },
                "secret": {
                    "secret": "The secret is well kept",
                    "secret_text": "{organizer}, the organizer, has not looked at the list of targets. If they had, you would see it here.",
                    "revealed": "The list was looked at",
                    "revealed_text": "{organizer}, the organizer, looked at the list of targets.",
                    "ended": "The event is over",
                    "ended_text": "The list of targets is now visible to {organizer}, the organizer."
                },
                "address": {
                    "title": "Your address",
                    "current": "Your emails arrive at {email}."
                },
                "problem": {
                    "not_me": "This email was not meant for me"
                }
            },
            "withdraw": {
                "title": "Withdraw?",
                "body": "You will leave the draw: your Secret Santa will get a new target, {organizer} will be told by email and this page will stop working.",
                "warning": "Only {organizer}, the organizer, can bring you back. If this email was not meant for you, choose “This email was not meant for me” instead.",
                "ok": "Withdraw"
            },
            "organizer": {
                "eyebrow": "Your organizer dashboard",
                "received": "read their email | read their email",
                "received_label": "Emails read",
                "received_help": "Received = no error 15 min after sending. Read = a reply, a visit to their page or a delivery receipt.",
                "tabs": "Your two roles",
                "tab_organization": "Organization",
                "tab_organization_sub": "Manage the draw: {received} / {total} emails read",
                "tab_participation": "My participation",
                "tab_participation_sub": "My target, my messages, my Secret Santa",
                "todo": "To do",
                "todo_error": "The email to {name} could not be delivered to {email}: {reason}",
                "todo_not_me": "{name}: the person who got the email says it was not meant for them. Check the address.",
                "todo_not_participating": "{name} says they are not taking part. You can remove them from the draw.",
                "todo_withdrawn": "{name} withdrew {date}. Their Secret Santa already got a new target.",
                "participants": "The participants",
                "targets_secret": "The targets stay secret as long as you do not reveal them.",
                "targets_shown": "The targets are visible: the list was revealed, or the event is over.",
                "targets_hidden": "Targets are hidden on this screen (they still count as viewed).",
                "number": "Number",
                "email": "Email address",
                "reception": "Delivery",
                "actions": "Actions",
                "actions_for": "Actions for {name}",
                "you": "(you)",
                "secret": "Secret",
                "change_help": "Adding, removing or bringing someone back changes the target of a randomly drawn person, told by email. The older the draw, the more awkward: their gift may already be bought.",
                "multi_help": "Several changes at once: add and remove, then validate. Each person whose target changes gets a single email.",
                "aside": "Event settings"
            },
            "menu": {
                "rename": "Rename",
                "resend": "Send the email again",
                "resent": "Email sent again to {name}",
                "remove": "Remove from the draw"
            },
            "fix": {
                "button": "Fix the address",
                "title": "Fix the address of {name}",
                "body": "The draw email goes to the new address within the next few minutes.",
                "ok": "Fix and send again"
            },
            "add": {
                "title": "Add a participant",
                "body": "This person will get their target by email, with no exclusion, and someone else will get a new target (they will be told).",
                "body_multi": "Added to the list of changes, sent when you validate."
            },
            "remove": {
                "title": "Remove {name} from the draw?",
                "body": "Their Secret Santa will get a new target, drawn at random, and will be told by email. The target of {name} will get a new Secret Santa, who will receive the messages already written.",
                "warning": "A randomly drawn person changes target. The draw dates from {date}: their gift may already be bought.",
                "ok": "Remove {name}"
            },
            "force": {
                "ok": "Force it"
            },
            "reveal": {
                "title": "Reveal who gives to whom?",
                "body": "You will see the target of each participant: useful for a delivery problem, or to organize other events with the same people.",
                "warning": "This is final. Everyone will see on their page that the list was looked at.",
                "word": "reveal",
                "ok": "Reveal the targets"
            },
            "purge": {
                "title": "Delete all the data?",
                "body": "The event, the participants and all the messages will be erased right now, before the automatic cleanup on {deletion}.",
                "warning": "Irreversible. You will no longer be able to download the summaries and nobody will be able to write to their Secret Santa.",
                "warning_expired": "Irreversible. You will no longer be able to download the summaries.",
                "word": "delete",
                "ok": "Delete everything",
                "card": "Delete everything",
                "card_text": "Erases the event and all its data before the automatic cleanup on {date}. The participants will no longer be able to write to their Secret Santa.",
                "card_text_expired": "Erases the event and all its data before the automatic cleanup on {date}.",
                "button": "Delete all the data…"
            },
            "day": {
                "title": "The big day",
                "location": "Location",
                "budget": "Budget per gift, in €",
                "save": "Save",
                "help": "The participants see this information on their page. All the data will be deleted on {date}.",
                "deletion": "All the data will be deleted on {date}."
            },
            "recaps": {
                "title": "Summaries",
                "init": "List of participants (CSV)",
                "init_help": "As filled in at the start, with the addresses fixed since.",
                "final": "Summary for next year",
                "final_help": "Everyone's target is added to their exclusions, so as not to get the same pairs again. Available after {date}, or as soon as you reveal the targets."
            },
            "secret": {
                "title": "The secret",
                "text": "Nobody, not even you, knows who gives to whom. If needed, you can reveal the list: it is final, and everyone will see it on their page.",
                "button": "Reveal the targets…"
            }
        },
        "validation": {
            "custom": {
                "randomform": {
                    "participant-organizer": {
                        "required": "You must specify whether the organizer takes part in the event."
                    },
                    "title": {
                        "required": "The email title is required."
                    },
                    "content": {
                        "required": "The email content is required.",
                        "contains_text": "The email content must contain the word {TARGET} to indicate the target."
                    },
                    "location": {
                        "max": "The location cannot exceed 255 characters."
                    },
                    "budget": {
                        "format": "The budget must be an amount in euros, e.g. 20.",
                        "max": "The budget cannot exceed €100,000."
                    },
                    "expiration": {
                        "required": "The expiration date is required.",
                        "min": "The expiration date cannot be before tomorrow.",
                        "max": "The expiration date cannot be more than a year away.",
                        "format": "The expiration date must use the year-month-day format, e.g. 2022-02-05."
                    },
                    "participants": {
                        "length": "At least 3 participants are required",
                        "max": "The number of participants is limited to {max}. For a bigger draw, contact the administrator: {email}"
                    },
                    "organizer": {
                        "name": {
                            "required": "The organizer name is required."
                        },
                        "email": {
                            "required": "This email address is required.",
                            "format": "The format of this address is invalid."
                        }
                    },
                    "participant": {
                        "name": {
                            "required": "This participant is required (at least 3 people).",
                            "distinct": "This participant does not have a unique name."
                        },
                        "email": {
                            "required": "This email address is required.",
                            "format": "The format of this address is invalid."
                        }
                    }
                },
                "dearSanta": {
                    "content": {
                        "required": "The message content is required."
                    },
                    "email": {
                        "required": "The new address is required.",
                        "format": "The address format is not valid."
                    },
                    "code": {
                        "required": "The code is required."
                    },
                    "recipient": {
                        "required": "Choose who the idea is for."
                    }
                },
                "organizer": {
                    "email": {
                        "required": "The new address is required.",
                        "format": "The address format is invalid."
                    }
                },
                "fixOrganizer": {
                    "url": {
                        "required": "The URL is required.",
                        "format": "The URL is invalid."
                    },
                    "email": {
                        "required": "The email address is required.",
                        "format": "The address format is invalid."
                    }
                }
            }
        }
    }
}
