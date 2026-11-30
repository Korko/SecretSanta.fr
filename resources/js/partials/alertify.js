import alertify from 'alertifyjs';

alertify.defaults.transition = "slide";
alertify.defaults.theme.ok = "tag-action tag-action--petit";
alertify.defaults.theme.cancel = "pg-link pg-link--ink";
alertify.defaults.theme.input = "field";

// Same line icons as components/kraft/icon.vue
const icon = (paths, cls) => `<svg aria-hidden="true" focusable="false" class="k-icon ${cls}" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">${paths}</svg>`;

alertify.defaults.notifier.position = 'bottom-right'

// The dialog headers, in the page's language: set by mount() (partials/app.js) once it is loaded
const labels = { internal: '', success: '' };
export function setLabels(common) {
    Object.assign(labels, common);
}

// Extend existing 'alert' dialog
if (!alertify.errorAlert) {
    //define a new errorAlert base on alert
    alertify.dialog('errorAlert', function() {
        return {
            setup() {
                return {
                    options: {
                        frameless: false,
                        movable: false,
                        closableByDimmer: false,
                        maximizable: false,
                        resizable: false
                    },
                    // Buttons and Focus copied from the source for alert dialog
                    buttons: [
                        {
                            text: alertify.defaults.glossary.ok,
                            key: 27, // Escape
                            invokeOnClose: true,
                            className: alertify.defaults.theme.ok,
                        }
                    ],
                    focus: {
                        element: 0,
                        select: false
                    }
                };
            },
            build() {
                var errorHeader = icon('<path d="M6 6l12 12M18 6L6 18"/>', 'ajs-icon--error') + ' ' + labels.internal;
                this.setHeader(errorHeader);
            }
        };
    }, true, 'alert');
}

// Extend existing 'alert' dialog
if (!alertify.confirmAlert) {
    //define a new confirmAlert base on alert
    alertify.dialog('confirmAlert', function() {
        return {
            setup() {
                return {
                    options: {
                        frameless: false,
                        movable: false,
                        closableByDimmer: false,
                        maximizable: false,
                        resizable: false
                    },
                    // Buttons and Focus copied from the source for alert dialog
                    buttons: [
                        {
                            text: alertify.defaults.glossary.ok,
                            key: 27, // Escape
                            invokeOnClose: true,
                            className: alertify.defaults.theme.ok,
                        }
                    ],
                    focus: {
                        element: 0,
                        select: false
                    }
                };
            },
            build() {
                var successHeader = icon('<path d="M5 12.5l4.5 4.5L19 7"/>', 'ajs-icon--success') + ' ' + labels.success;
                this.setHeader(successHeader);
            }
        };
    }, true, 'alert');
}


export default alertify;
// Confirmation where the user must type `word` (replaces vuejs-dialog "hard" confirm)
export const hardConfirm = ({ title, body, word, help, ok, cancel }) => new Promise(resolve => {
    alertify.prompt(title, body + '<div class="mt-2">' + help.replace('[+:verification]', word) + '</div>', '', (event, value) => {
        if (value.trim() === word) {
            resolve();
        } else {
            event.cancel = true;
        }
    }, () => {}).set('labels', { ok, cancel });
});
