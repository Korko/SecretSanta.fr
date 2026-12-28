<script>

    import fetch from '../partials/fetch.js';

    import { failed } from '../partials/notify.js';

    export default {
        props: {
            action: {
                type: String,
                default: ''
            },
            headers: {
                type: Object,
                default: null
            },
            button: {
                type: Boolean,
                default: true
            },
            buttonSend: {
                type: String,
                default: ''
            },
            buttonSending: {
                type: String,
                default: ''
            },
            buttonSent: {
                type: String,
                default: ''
            },
            buttonReset: {
                type: String,
                default: ''
            },
            validator: {
                type: Object,
                default: null
            },
            sendIcon: {
                type: String,
                default: 'paper-plane'
            },
            autoReset: {
                type: Boolean,
                default: false
            }
        },
        data: () => {
            return {
                fieldErrors: [],
                sending: false,
                sent: false
            };
        },
        watch: {
            sending() {
                this.$emit('change', this.sending);
            }
        },
        methods: {
            fieldError(field) {
                return this.fieldErrors[field] ? this.fieldErrors[field][0] : null;
            },
            call(url, options) {
                if (!this.sending && !this.sent) {
                    this.validator && this.validator.$touch();

                    if (this.validator && this.validator.$invalid) {
                        this.showErrors();
                        return false;
                    }

                    this.sending = true;

                    return fetch(url, 'POST', options.data, this.headers)
                        .then(response => {
                            this.fieldErrors = [];
                            this.sending = false;

                            if(!this.autoReset) {
                                this.sent = true;
                            }

                            (options.success || options.then || function() {})(response);
                            (options.complete || options.finally || function() {})();

                            this.$emit('success', response);

                            if(this.autoReset) {
                                this.onReset();
                            }
                        })
                        .catch(response => {
                            if (response && response.errors) {
                                this.fieldErrors = response.errors;
                                this.showErrors();
                            }

                            this.sending = false;

                            var callback;
                            if(callback = (options.error || options.catch)) {
                                callback(response);
                            }

                            var callback2;
                            if(callback2 = (options.complete || options.finally)) {
                                callback2();
                            }

                            // The server's own message (validation...); a network failure or an HTML error page
                            // rejects with a JS Error whose message ("Failed to fetch", "Unexpected token <") means nothing to users
                            // The field to fix, once showErrors() marked it
                            this.$nextTick(() => failed(this, response && response.message && !(response instanceof Error) ? response.message : null,
                                response && response.errors ? this.$el.querySelector('.is-invalid') : null));

                            this.$emit('error');
                        });
                }
            },
            // Screen readers: each invalid field is described by its error, and the first one gets the focus
            showErrors() {
                this.$nextTick(() => {
                    this.$el.querySelectorAll('[data-error-described]').forEach(input => {
                        input.removeAttribute('aria-describedby');
                        input.removeAttribute('data-error-described');
                    });

                    const invalids = [...this.$el.querySelectorAll('.is-invalid')];
                    invalids.forEach((input, i) => {
                        const tooltip = input.parentElement.querySelector('.invalid-tooltip');
                        if (tooltip) {
                            tooltip.id ||= `${this.$el.id || 'form'}-error-${i}`;
                            input.setAttribute('aria-describedby', tooltip.id);
                            input.setAttribute('data-error-described', '');
                        }
                    });

                    invalids[0]?.focus();
                });
            },
            onSubmit() {
                this.submit();
            },
            onReset() {
                this.$emit('reset');
                this.fieldErrors = [];
                this.validator && this.validator.$reset();
                this.sending = false;
                this.sent = false;
            },
            // async: lets beforeSubmit listeners change the form (e.g. drop rows) before it is read
            async submit(postData, options) {
                this.$emit('beforeSubmit');
                await this.$nextTick();
                postData = postData || new URLSearchParams(new FormData(this.$el)).toString();
                var ajax = this.call(this.action, Object.assign({ data: postData }, options));
                this.$emit('afterSubmit');
                return ajax;
            }
        }
    };
</script>

<template>
    <form :action="action" method="post" autocomplete="off" @submit.prevent="onSubmit" @reset.prevent="onReset">
        <fieldset :disabled="sending || sent">
            <slot v-bind="{ sending, sent, submit, onSubmit, onReset, fieldError }" />
        </fieldset>
        <!-- A page with its own buttons (home page: the green tag); outside the disabled fieldset for "reset" to stay usable -->
        <slot v-if="$slots.buttons" name="buttons" v-bind="{ sending, sent, onReset }" />
        <fieldset v-else-if="button">
            <button type="submit" class="btn btn-primary btn-lg" :disabled="sent || sending">
                <span v-if="sent"><span class="fas fa-check-circle" /> {{ buttonSent || $t('common.form.sent') }}</span>
                <span v-else-if="sending"><span class="fas fa-spinner" /> {{ buttonSending || $t('common.form.sending') }}</span>
                <span v-else><span :class="'fas fa-'+sendIcon" /> {{ buttonSend || $t('common.form.send') }}</span>
            </button>
            <button v-if="sent" type="reset" class="btn btn-primary btn-lg">
                <span><span class="fas fa-backward" /> {{ buttonReset || $t('common.form.reset') }}</span>
            </button>
        </fieldset>
    </form>
</template>
