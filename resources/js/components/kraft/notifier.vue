<script>
    import KDialog from './dialog.vue';
    import Icon from './icon.vue';

    const MAX_TOASTS = 3;
    let uid = 0;

    /**
     * The page's single host of partials/notify.js: one popup at a time (a new one replaces the previous one),
     * and the tags that go by at the bottom of the screen, three at most.
     * Tags never take the focus; their timer stops while hovered or focused.
     */
    export default {
        components: { KDialog, Icon },
        data: () => ({
            toasts: [],
        }),
        methods: {
            popup(options) {
                return this.$refs.dialog.open(options);
            },
            toast(text, { error = false } = {}) {
                const toast = { id: ++uid, text, error, left: error ? 6000 : 4000, started: null, timer: null };
                this.toasts.push(toast);
                while (this.toasts.length > MAX_TOASTS) {
                    this.remove(this.toasts[0]);
                }
                this.resume(toast);
            },
            pause(toast) {
                if (toast.timer) {
                    clearTimeout(toast.timer);
                    toast.timer = null;
                    toast.left -= Date.now() - toast.started;
                }
            },
            resume(toast) {
                if (!toast.timer) {
                    toast.started = Date.now();
                    toast.timer = setTimeout(() => this.remove(toast), Math.max(toast.left, 1000));
                }
            },
            remove(toast) {
                clearTimeout(toast.timer);
                this.toasts = this.toasts.filter(t => t.id !== toast.id);
            },
        },
    };
</script>

<template>
    <k-dialog ref="dialog" />
    <teleport to="body">
        <div class="ts-pile">
            <transition-group name="ts">
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    class="ts"
                    :class="{ 'ts--err': toast.error }"
                    :role="toast.error ? 'alert' : 'status'"
                    @mouseenter="pause(toast)"
                    @mouseleave="resume(toast)"
                    @focusin="pause(toast)"
                    @focusout="resume(toast)"
                >
                    <p class="ts-in"><icon :name="toast.error ? 'close' : 'check'" :size="18" :stroke="2.6" /><span>{{ toast.text }}</span></p>
                </div>
            </transition-group>
        </div>
    </teleport>
</template>
