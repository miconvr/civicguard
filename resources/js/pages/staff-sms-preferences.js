export function registerPage(Alpine) {
    Alpine.data('staffSmsPreferences', () => ({
        pending: false,
        pendingNumber: '',
        verificationCode: '',
        phoneNumber: '',
        verified: false,
        verifiedNumber: '',
        codeExpiresAt: 0,
        codeExpired: false,
        codeExpiredMessage: '',
        codeExpiryTimer: null,
        smsAutofillController: null,
        smsEnabled: false,
        sending: false,
        verifying: false,
        saving: false,
        status: '',
        rateLimitMessage: '',
        phoneError: '',
        codeError: '',
        saveError: '',

        init() {
            this.pending = this.$el.dataset.pending === 'true';
            this.pendingNumber = this.$el.dataset.pendingNumber || '';
            this.codeExpiresAt = Number(this.$el.dataset.codeExpiresAt) || 0;
            this.codeExpired = this.$el.dataset.codeExpired === 'true';
            this.codeExpiredMessage = this.$el.dataset.codeExpiredMessage || '';
            this.phoneNumber = this.normalizePhoneNumber(this.$el.dataset.phoneNumber || '');
            this.verified = this.$el.dataset.verified === 'true';
            this.verifiedNumber = this.$el.dataset.verifiedNumber || '';
            this.smsEnabled = this.$el.dataset.smsEnabled === 'true';
            this.status = this.$el.dataset.status || '';
            this.rateLimitMessage = this.$el.dataset.rateLimitMessage || '';
            this.phoneError = this.$el.dataset.phoneError || '';
            this.codeError = this.$el.dataset.codeError || '';
            if (this.pending) this.scheduleCodeExpiry();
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
            if (!this.pending) this.verificationCode = '';
            this.startSmsAutofill();
            this.phoneError = '';
            this.codeError = '';
            this.saveError = '';
            this.status = '';
            this.rateLimitMessage = '';

            try {
                const { response, data } = await submitForm(form);

                if (!response.ok || !data.success) {
                    if (response.status === 429) {
                        this.rateLimitMessage = data.message || this.$el.dataset.rateLimitMessage || '';
                    } else {
                        this.phoneError = data.errors?.phone_number?.[0] || data.message || this.$el.dataset.sendError;
                    }
                    if (typeof data.pending === 'boolean') this.pending = data.pending;
                    if (data.code_expired === true) this.expireCode();
                    if (!this.pending) this.cancelSmsAutofill();
                    return;
                }

                this.pending = true;
                this.pendingNumber = data.phone_number;
                this.codeExpiresAt = Number(data.expires_at) || 0;
                this.codeExpired = false;
                this.status = data.message;
                this.scheduleCodeExpiry();
                this.$nextTick(() => this.$refs.code?.focus({ preventScroll: true }));
            } catch {
                this.phoneError = this.$el.dataset.sendError;
                if (!this.pending) this.cancelSmsAutofill();
            } finally {
                this.sending = false;
            }
        },

        async verifyCode(event) {
            this.verifying = true;
            this.cancelSmsAutofill();
            this.codeError = '';
            this.phoneError = '';
            this.saveError = '';
            this.status = '';

            try {
                const { response, data } = await submitForm(event.currentTarget);

                if (!response.ok || !data.success) {
                    this.codeError = data.errors?.code?.[0] || data.message || this.$el.dataset.verifyError;
                    if (typeof data.pending === 'boolean') {
                        this.pending = data.pending;

                        if (!this.pending) {
                            this.pendingNumber = '';
                            this.codeExpiresAt = 0;
                            this.clearCodeExpiryTimer();
                        }
                    }
                    if (data.code_expired === true) this.codeExpired = true;
                    if (!this.pending && data.code_expired !== true) this.phoneError = this.codeError;
                    return;
                }

                this.pending = false;
                this.pendingNumber = '';
                this.verificationCode = '';
                this.codeExpiresAt = 0;
                this.codeExpired = false;
                this.clearCodeExpiryTimer();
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

        scheduleCodeExpiry() {
            this.clearCodeExpiryTimer();

            if (!this.pending) return;

            const delay = this.codeExpiresAt * 1000 - Date.now();

            if (delay <= 0) {
                this.expireCode();
                return;
            }

            this.codeExpiryTimer = window.setTimeout(() => this.expireCode(), delay);
        },

        expireCode() {
            this.clearCodeExpiryTimer();
            this.cancelSmsAutofill();
            this.pending = false;
            this.pendingNumber = '';
            this.verificationCode = '';
            this.codeExpiresAt = 0;
            this.codeExpired = true;
            this.codeError = '';
        },

        startSmsAutofill() {
            if (!window.isSecureContext || !('OTPCredential' in window) || typeof navigator.credentials?.get !== 'function') {
                return;
            }

            this.cancelSmsAutofill();
            this.smsAutofillController = new AbortController();

            navigator.credentials.get({
                otp: { transport: ['sms'] },
                signal: this.smsAutofillController.signal,
            }).then(credential => {
                if (!credential || !/^\d{6}$/.test(credential.code) || (!this.sending && !this.pending) || this.verificationCode) {
                    return;
                }

                this.verificationCode = credential.code;
                this.$nextTick(() => this.$refs.code?.focus({ preventScroll: true }));
            }).catch(error => {
                if (error?.name !== 'AbortError' && error?.name !== 'NotAllowedError') {
                    console.warn('SMS code autofill failed; enter the code manually.');
                }
            });
        },

        cancelSmsAutofill() {
            this.smsAutofillController?.abort();
            this.smsAutofillController = null;
        },

        clearCodeExpiryTimer() {
            if (this.codeExpiryTimer !== null) {
                window.clearTimeout(this.codeExpiryTimer);
                this.codeExpiryTimer = null;
            }
        },

        destroy() {
            this.clearCodeExpiryTimer();
            this.cancelSmsAutofill();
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
