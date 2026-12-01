import { info } from './partials/notify.js';

// A message from the server for this page (an invalid participant limit link...): shown once the page is mounted
if (window.global && window.global.alert) {
    info({ title: window.global.alertTitle, body: window.global.alert, ok: window.global.alertOk });
}
