<script>
    import useVuelidate from '@vuelidate/core';


    import { required, requiredIf, email } from '@vuelidate/validators'

    import { madeDraw } from '../partials/madeDraw.js';
    import { success } from '../partials/notify.js';
    import DefaultForm from './form.vue';

    export default {
        setup: () => ({ v$: useVuelidate() }),
        extends: DefaultForm,
        props: {
            action: {
                type: String,
                required: true
            }
        },
        data() {
            return {
                // Made from this browser: corrected without the link of a participant
                draw: madeDraw(),
                url: '',
                email: ''
            };
        },
        validations() {
            return {
                url: {
                    required: requiredIf(() => !this.draw),
                    // return /^(https?:\/\/)?([\da-z.-]+)\.([a-z.]{2,6})([/\w .-]*)*\/?(\?[;&a-z\d%_.~+=-]*)?#?([\w .-=]*)*\/?$/.test(value);
                    format: value => !!this.draw || /^(https?:\/\/)?([\da-z.-]+)\.([a-z.]{2,})\/dearSanta\/[0-9a-zA-Z]{5}\?(v=\d+&)?signature=[a-f\d]+#[A-Za-z0-9.-=+]+$/.test(value)
                },
                email: {
                    required,
                    format: email
                }
            };
        },
        computed: {
            request() {
                return this.draw
                    ? { action: `/tracking/${this.draw.id}/organizer`, headers: { 'X-TRACKING-TOKEN': this.draw.token, 'X-DRAW-SECRET': this.draw.secret } }
                    : { action: this.action };
            },
            drawnAt() {
                return new Date(this.draw.at).toLocaleString(this.$i18n.locale, { dateStyle: 'long', timeStyle: 'short' });
            }
        },
        methods: {
            success(response) {
                success({ title: response.title, body: response.message, ok: this.$t('common.notify.noted') });
            },
            reset() {
                this.url = '';
                this.email = '';
            }
        }
    };
</script>

<template>
    <ajax-form v-bind="request" :validator="v$" @success="success" @reset="reset" :autoReset="true" class="pg-form">
        <template #default="{ fieldError }">
            <p v-if="draw" class="pg-p">{{ $t('organizer.fix_same_browser', { date: drawnAt }) }} {{ $t('pages.fix.body') }} {{ $t('pages.fix.link') }}</p>
            <div v-else class="champ">
                <label for="url" class="champ__label">{{ $t('organizer.url') }}</label>
                <input id="url" name="url" type="url" class="field" :class="{'is-invalid': v$.url.$error || fieldError('url')}" :aria-invalid="v$.url.$error || !!fieldError('url')" v-model.trim="v$.url.$model" placeholder="https://secretsanta.fr/dearSanta/..." />
                <div class="invalid-tooltip" v-if="v$.url.$error || fieldError('url')">
                    <div v-if="v$.url.required.$invalid">{{ $t('validation.custom.fixOrganizer.url.required') }}</div>
                    <div v-else-if="v$.url.format.$invalid">{{ $t('validation.custom.fixOrganizer.url.format') }}</div>
                    <div v-else-if="fieldError('url')">{{ fieldError('url') }}</div>
                </div>
            </div>
            <div class="champ">
                <label for="email" class="champ__label">{{ $t('form.organizer.email') }}</label>
                <input id="email" name="email" type="email" class="field" :class="{'is-invalid': v$.email.$error || fieldError('email')}" :aria-invalid="v$.email.$error || !!fieldError('email')" v-model.trim="v$.email.$model" placeholder="moi@gmail.com" />
                <div class="invalid-tooltip" v-if="v$.email.$error || fieldError('email')">
                    <div v-if="v$.email.required.$invalid">{{ $t('validation.custom.fixOrganizer.email.required') }}</div>
                    <div v-else-if="v$.email.format.$invalid">{{ $t('validation.custom.organizer.email.format') }}</div>
                    <div v-else-if="fieldError('email')">{{ fieldError('email') }}</div>
                </div>
            </div>
        </template>
        <template #buttons="{ sending, sent, onReset }">
            <span class="tag-wrap pg-form__send">
                <button v-if="sent" type="button" class="tag-action tag-action--petit" @click="onReset">{{ $t('common.form.reset') }}</button>
                <button v-else type="submit" class="tag-action tag-action--petit" :disabled="sending">{{ sending ? $t('common.form.sending') : $t('organizer.fix') }}</button>
            </span>
            <button v-if="draw" type="button" class="pg-link other-draw" @click="draw = null">{{ $t('organizer.fix_other_draw') }}</button>
        </template>
    </ajax-form>
</template>
