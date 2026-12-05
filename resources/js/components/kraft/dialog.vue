<script>
    import Icon from './icon.vue';

    let uid = 0;

    // "e-mail(s)" is never cut at its hyphen, and **values** (addresses, names) are in bold: plain text parts, no HTML
    const unbreakable = /(e-mails?|E-Mails?)/;
    export function richText(text) {
        return String(text ?? '').split(/\*\*(.+?)\*\*/s).flatMap((part, i) => i % 2
            ? [{ text: part, strong: true }]
            : part.split(unbreakable).map((piece, j) => ({ text: piece, nowrap: j % 2 === 1 })).filter(piece => piece.text));
    }

    /**
     * Confirmations and small forms of the participant and organizer pages:
     * open({ title, body, warning, word, fields, ok, danger }) resolves with the fields' values, rejects when cancelled.
     * A modal dialog: the focus stays in it (Tab wraps), Escape cancels, the focus goes back to what opened it.
     * - word: to type before the action is allowed (revealing, deleting everything, withdrawing)
     * - danger: the red tag, for what cannot be undone
     * With a tone (success, error, info): the popups of partials/notify.js, "le paquet noué". A single tag, no cancel:
     * Escape and the cross do what the tag does, and the promise resolves on close. The focus then goes to `focus`
     * (the field to fix) when given, back to what opened it otherwise.
     */
    export default {
        components: { Icon },
        data: () => ({
            visible: false,
            options: {},
            values: {},
            typed: '',
            id: 'k-dialog-' + (++uid),
            opener: null,
            settle: null,
        }),
        computed: {
            tone() {
                return this.options.tone || null;
            },
            toneIcon() {
                return { success: 'check', error: 'warning', info: 'info' }[this.tone];
            },
            paragraphs() {
                return String(this.options.body ?? '').split(/\n{2,}/).filter(Boolean).map(richText);
            },
            // Typed without minding the case, accents and the spaces around it
            wordOk() {
                const normalize = s => (s || '').trim().toLocaleLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');
                return !this.options.word || normalize(this.typed) === normalize(this.options.word);
            },
            fieldsOk() {
                return (this.options.fields || []).every(field => !field.required || (this.values[field.name] || '').trim() !== '');
            },
        },
        methods: {
            open(options) {
                // One window at a time: a popup that was showing counts as read, and its opener keeps the focus to get back
                const replacing = this.visible && this.tone;
                if (replacing) {
                    this.settle?.resolve({});
                    this.settle = null;
                }
                this.close(false);
                this.options = options;
                this.values = Object.fromEntries((options.fields || []).map(field => [field.name, field.value || '']));
                this.typed = '';
                this.opener = replacing ? this.opener : document.activeElement;
                this.visible = true;
                this.$nextTick(() => (options.tone
                    ? this.$refs.dialog?.querySelector('.k-dlg-ok')
                    : this.$refs.dialog?.querySelector('input, textarea') || this.$refs.dialog?.querySelector('.k-dlg-cancel'))?.focus());

                return new Promise((resolve, reject) => this.settle = { resolve, reject });
            },
            confirm() {
                if (!this.wordOk || !this.fieldsOk) {
                    return;
                }
                const values = { ...this.values };
                this.settle?.resolve(values);
                this.settle = null;
                this.close();
            },
            cancel() {
                // A popup has nothing to cancel: closing it is reading it
                if (this.tone) {
                    return this.confirm();
                }
                this.settle?.reject(new Error('cancelled'));
                this.settle = null;
                this.close();
            },
            close(restoreFocus = true) {
                if (!this.visible) {
                    return;
                }
                this.visible = false;
                if (restoreFocus) {
                    const target = this.options.focus;
                    this.$nextTick(() => {
                        const field = typeof target === 'function' ? target() : target;
                        (field?.isConnected ? field : this.opener)?.focus?.();
                    });
                }
            },
            // Tab and Shift+Tab go round the dialog
            trap(event) {
                const focusables = [...this.$refs.dialog.querySelectorAll('button:not([disabled]), input, textarea, select, a[href]')];
                if (!focusables.length) {
                    return;
                }
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },
        },
    };
</script>

<template>
    <teleport to="body">
        <div v-if="visible && tone" class="k-dlg-mask k-dlg-mask--popup">
            <div
                ref="dialog"
                class="pg-dlg pq"
                :class="'pq--' + tone"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="id + '-title'"
                :aria-describedby="id + '-body'"
                @keydown.esc.prevent="cancel"
                @keydown.tab="trap"
            >
                <div class="ruban pq-ruban" aria-hidden="true"></div>
                <div class="pq-noeud" aria-hidden="true">
                    <svg v-if="tone === 'error'" focusable="false" viewBox="-36 -14 72 78" width="58">
                        <path d="M-4 0L-28 54L-18 50L-12 60L6 4Z" fill="#8E1B1E" />
                        <path d="M4 0L26 52L16 48L10 58L-6 4Z" fill="#D9393E" />
                        <rect x="-8" y="-8" width="16" height="14" rx="5" fill="#D9393E" /><rect x="-8" y="-8" width="16" height="14" rx="5" fill="#000" opacity=".12" />
                    </svg>
                    <svg v-else focusable="false" viewBox="-70 -48 140 118" width="96">
                        <path d="M-4 2L-30 54L-20 50L-14 60L4 6Z" fill="#8E1B1E" />
                        <path d="M4 2L30 54L20 50L14 60L-4 6Z" fill="#D9393E" />
                        <path d="M0 0C-8 -42 -70 -52 -64 -10C-61 16 -24 12 0 0Z" fill="#D9393E" stroke="#8E1B1E" stroke-width="2.5" />
                        <path d="M0 0C-12 -20 -42 -26 -44 -10C-45 -2 -22 3 0 0Z" fill="#8E1B1E" opacity=".45" />
                        <path d="M0 0C8 -42 70 -52 64 -10C61 16 24 12 0 0Z" fill="#D9393E" stroke="#8E1B1E" stroke-width="2.5" />
                        <path d="M0 0C12 -20 42 -26 44 -10C45 -2 22 3 0 0Z" fill="#8E1B1E" opacity=".45" />
                        <rect x="-9" y="-9" width="18" height="17" rx="5" fill="#D9393E" /><rect x="-9" y="-9" width="18" height="17" rx="5" fill="#000" opacity=".12" />
                    </svg>
                </div>
                <button type="button" class="pg-iconbtn pq-x" :aria-label="$t('common.modal.close')" @click="cancel"><icon name="close" /></button>
                <div class="pq-corps">
                    <h2 :id="id + '-title'" class="pq-titre"><span class="pq-pastille"><icon :name="toneIcon" :size="20" :stroke="2.4" /></span><span>{{ options.title }}</span></h2>
                    <div :id="id + '-body'" class="pq-texte">
                        <p v-for="(parts, i) in paragraphs" :key="i"><template v-for="(part, j) in parts" :key="j"><strong v-if="part.strong">{{ part.text }}</strong><span v-else-if="part.nowrap" class="insecable">{{ part.text }}</span><template v-else>{{ part.text }}</template></template></p>
                    </div>
                </div>
                <div class="pq-actions">
                    <span class="tag-wrap" style="--hole: var(--color-papier)">
                        <button type="button" class="tag-action k-dlg-ok" @click="confirm">{{ options.ok }}</button>
                    </span>
                </div>
            </div>
        </div>
        <div v-else-if="visible" class="k-dlg-mask" @mousedown.self="cancel">
            <div
                ref="dialog"
                class="pg-dlg"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="id + '-title'"
                :aria-describedby="id + '-body'"
                @keydown.esc.prevent="cancel"
                @keydown.tab="trap"
            >
                <h2 :id="id + '-title'">{{ options.title }}</h2>
                <button type="button" class="pg-iconbtn pg-dlg-x" :aria-label="$t('common.modal.close')" @click="cancel"><icon name="close" /></button>
                <form class="k-dlg-form" @submit.prevent="confirm">
                    <div :id="id + '-body'" class="k-dlg-body">
                        <p v-if="options.body" class="pg-p">{{ options.body }}</p>
                        <p v-if="options.warning" class="k-dlg-warning"><icon name="warning" /><span>{{ options.warning }}</span></p>
                    </div>
                    <div v-for="field in options.fields || []" :key="field.name" class="pg-field">
                        <label :for="id + '-' + field.name">{{ field.label }}</label>
                        <input
                            :id="id + '-' + field.name"
                            v-model="values[field.name]"
                            class="field"
                            :type="field.type || 'text'"
                            :required="field.required"
                            :autocomplete="field.autocomplete || 'off'"
                            :inputmode="field.inputmode"
                        />
                    </div>
                    <div v-if="options.word" class="pg-field">
                        <label :for="id + '-word'">{{ $t('common.confirm.type', { word: options.word }) }}</label>
                        <input :id="id + '-word'" v-model="typed" class="field k-dlg-word" type="text" autocomplete="off" spellcheck="false" />
                    </div>
                    <div class="pg-dlg-actions">
                        <button type="button" class="pg-link pg-link--ink k-dlg-cancel" @click="cancel">{{ options.cancel || $t('common.confirm.cancel') }}</button>
                        <span class="tag-wrap" :class="{ 'tag-wrap--danger': options.danger }" style="--hole: var(--color-papier)">
                            <button type="submit" class="tag-action k-dlg-ok" :class="{ 'tag-action--danger': options.danger }" :disabled="!wordOk || !fieldsOk">{{ options.ok }}</button>
                        </span>
                    </div>
                </form>
            </div>
        </div>
    </teleport>
</template>
