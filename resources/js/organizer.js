import { mountFetched } from './partials/app.js';
import { forgetDraw, madeDraw } from './partials/madeDraw.js';
import OrganizerForm from './components/organizerForm.vue';

// Their address is changed from here: the browser that made the draw has nothing left to keep
if (madeDraw()?.secret === window.location.hash.substr(1)) {
    forgetDraw();
}

mountFetched('#form', OrganizerForm);
