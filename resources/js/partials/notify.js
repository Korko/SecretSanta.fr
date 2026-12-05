// The site's popups and passing tags, shown by the single components/kraft/notifier.vue that mount() (partials/app.js)
// puts on each page. Calls made before it is mounted (common.js) wait for it.
//
// success / error / info({ title, body, ok, focus }) resolve once the popup is closed, whichever way:
// - body: plain text, **values** in bold, paragraphs split by a blank line
// - ok: the tag's label, saying what it does
// - focus: the field to give the focus to on close (an element, or a function returning one)
// toast(text, { error }) shows a tag that goes by on its own and asks nothing.
let host = null;
const waiting = [];

export function setHost(component) {
    host = component;
    waiting.splice(0).forEach(call => call(host));
}

const withHost = call => host ? call(host) : new Promise(resolve => waiting.push(h => resolve(call(h))));

const popup = tone => options => withHost(h => h.popup({ ...options, tone }));

export const success = popup('success');
export const error = popup('error');
export const info = popup('info');

export function toast(text, options = {}) {
    withHost(h => h.toast(text, options));
}

// The first field the server's validation errors point at, if the page shows it: the one to fix
export function invalidField(root) {
    return () => (root || document).querySelector('.is-invalid, [aria-invalid="true"]');
}

// "Ça n'a pas marché": the server's message as it is, or ours when it said nothing (network failure, HTML error page).
// With a field to fix, the tag says so and leads to it
export function failed(vm, message, field = null) {
    const t = (key, params) => vm.$t(key, params);
    return error({
        title: t('common.notify.error.title'),
        body: message || t('common.notify.error.body'),
        ok: field ? t('common.notify.fix') : t('common.notify.close'),
        focus: field,
    });
}
