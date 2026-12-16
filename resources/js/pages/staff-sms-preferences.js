export function registerPage(Alpine) {
    Alpine.data('staffSmsPreferences', () => ({
        pending: false,
        sending: false,
        status: '',
        phoneError: '',
        codeError: '',

        init() {
            this.pending = this.$el.dataset.pending === 'true';
            this.status = this.$el.dataset.status || '';
            this.phoneError = this.$el.dataset.phoneError || '';
            this.codeError = this.$el.dataset.codeError || '';
        },

        async sendCode(event) {
            const form = event.currentTarget;
            this.sending = true;
            this.phoneError = '';
            this.status = '';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.success) {
                    this.phoneError = data.errors?.phone_number?.[0] || data.message || this.$el.dataset.sendError;
                    this.pending = data.pending === true || this.pending;
                    return;
                }

                this.pending = true;
                this.status = data.message;
                this.$nextTick(() => this.$refs.code?.focus({ preventScroll: true }));
            } catch {
                this.phoneError = this.$el.dataset.sendError;
            } finally {
                this.sending = false;
            }
        },
    }));
}
