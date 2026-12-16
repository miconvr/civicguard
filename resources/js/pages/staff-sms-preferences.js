export function registerPage(Alpine) {
    Alpine.data('staffSmsPreferences', () => ({
        pending: false,
        pendingNumber: '',
        phoneNumber: '',
        verified: false,
        verifiedNumber: '',
        smsEnabled: false,
        sending: false,
        verifying: false,
        saving: false,
        status: '',
        phoneError: '',
        codeError: '',
        saveError: '',

        init() {
            this.pending = this.$el.dataset.pending === 'true';
            this.pendingNumber = this.$el.dataset.pendingNumber || '';
            this.phoneNumber = this.normalizePhoneNumber(this.$el.dataset.phoneNumber || '');
            this.verified = this.$el.dataset.verified === 'true';
            this.verifiedNumber = this.$el.dataset.verifiedNumber || '';
            this.smsEnabled = this.$el.dataset.smsEnabled === 'true';
            this.status = this.$el.dataset.status || '';
            this.phoneError = this.$el.dataset.phoneError || '';
            this.codeError = this.$el.dataset.codeError || '';
        },

        normalizePhoneNumber(value) {
            let digits = String(value).replace(/\D/g, '');

            if (digits.startsWith('63')) digits = digits.slice(2);
            if (digits.startsWith('0')) digits = digits.slice(1);

            return digits.slice(0, 10);
        },

        sanitizePhoneNumber(event) {
            this.phoneNumber = this.normalizePhoneNumber(event.target.value);
            event.target.value = this.phoneNumber;
        },

        pastePhoneNumber(event) {
            const pasted = event.clipboardData?.getData('text') || '';
            this.phoneNumber = this.normalizePhoneNumber(pasted);
            event.target.value = this.phoneNumber;
        },

        async sendCode(event) {
            const form = event.currentTarget;
            this.sending = true;
            this.phoneError = '';
            this.codeError = '';
            this.saveError = '';
            this.status = '';

            try {
                const { response, data } = await submitForm(form);

                if (!response.ok || !data.success) {
                    this.phoneError = data.errors?.phone_number?.[0] || data.message || this.$el.dataset.sendError;
                    if (typeof data.pending === 'boolean') this.pending = data.pending;
                    return;
                }

                this.pending = true;
                this.pendingNumber = data.phone_number;
                this.status = data.message;
                this.$nextTick(() => this.$refs.code?.focus({ preventScroll: true }));
            } catch {
                this.phoneError = this.$el.dataset.sendError;
            } finally {
                this.sending = false;
            }
        },

        async verifyCode(event) {
            this.verifying = true;
            this.codeError = '';
            this.phoneError = '';
            this.saveError = '';
            this.status = '';

            try {
                const { response, data } = await submitForm(event.currentTarget);

                if (!response.ok || !data.success) {
                    this.codeError = data.errors?.code?.[0] || data.message || this.$el.dataset.verifyError;
                    if (typeof data.pending === 'boolean') this.pending = data.pending;
                    if (!this.pending) this.phoneError = this.codeError;
                    return;
                }

                this.pending = false;
                this.pendingNumber = '';
                this.verified = true;
                this.verifiedNumber = data.phone_number;
                this.phoneNumber = this.normalizePhoneNumber(data.phone_number);
                this.smsEnabled = false;
                this.status = data.message;
            } catch {
                this.codeError = this.$el.dataset.verifyError;
            } finally {
                this.verifying = false;
            }
        },

        async savePreferences(event) {
            this.saving = true;
            this.saveError = '';
            this.phoneError = '';
            this.codeError = '';
            this.status = '';

            try {
                const { response, data } = await submitForm(event.currentTarget);

                if (!response.ok || !data.success) {
                    this.saveError = data.errors?.sms_case_alerts_enabled?.[0] || data.message || this.$el.dataset.saveError;
                    return;
                }

                this.smsEnabled = data.enabled === true;
                this.status = data.message;
            } catch {
                this.saveError = this.$el.dataset.saveError;
            } finally {
                this.saving = false;
            }
        },
    }));
}

async function submitForm(form) {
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

    return { response, data };
}
