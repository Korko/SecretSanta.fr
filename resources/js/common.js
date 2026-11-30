import alertify from './partials/alertify.js';
if (window.global && window.global.alert) {
    alertify.alert(window.global.alert);
}
