import purgecss from '@fullhuman/postcss-purgecss';

export default {
    plugins: process.env.NODE_ENV === 'production' ? [
        purgecss({
            content: ['resources/**/*.{php,js,vue}', 'app/**/*.php'],
            // Classes built at runtime ('pg-status--' + kind, 'pq--' + tone, the ts-enter-* of the passing tags' transition), or added by vuejs-dialog, toastify, bootstrap JS states
            safelist: { greedy: [/^pg-status--/, /^pg-ico--/, /^pq--/, /^ts-/, /^dg-/, /^toastify/, /^multiselect/, /^(show|fade|collapsing|modal-backdrop)/] },
        }),
    ] : [],
};
