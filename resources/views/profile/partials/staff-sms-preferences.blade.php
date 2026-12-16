@php
    $phoneNumberInput = preg_replace('/\D+/', '', (string) old('phone_number', session('sms_phone_number', $user->phone_number))) ?? '';

    if (str_starts_with($phoneNumberInput, '63')) {
        $phoneNumberInput = substr($phoneNumberInput, 2);
    }

    if (str_starts_with($phoneNumberInput, '0')) {
        $phoneNumberInput = substr($phoneNumberInput, 1);
    }

    $phoneNumberInput = substr($phoneNumberInput, 0, 10);
@endphp

<section
    id="sms-alerts"
    x-data="staffSmsPreferences"
    data-pending="{{ session('sms_verification_pending') ? 'true' : 'false' }}"
    data-pending-number="{{ session('sms_phone_number') }}"
    data-code-expires-at="{{ session('sms_verification_expires_at', '') }}"
    data-rate-limit-message="{{ session('sms_cooldown_message', '') }}"
    data-code-expired="{{ session('sms_code_expired') ? 'true' : 'false' }}"
    data-phone-number="{{ $phoneNumberInput }}"
    data-verified="{{ $user->phone_number_verified_at ? 'true' : 'false' }}"
    data-verified-number="{{ $user->phone_number }}"
    data-sms-enabled="{{ $user->sms_case_alerts_enabled ? 'true' : 'false' }}"
    data-status="{{ session('sms_status') }}"
    data-phone-error="{{ $errors->first('phone_number') }}"
    data-code-error="{{ $errors->first('code') }}"
    data-save-error="{{ __('We could not save your SMS preference. Please try again.') }}"
    data-send-error="{{ __('We could not send a verification code. Please try again later.') }}"
    data-verify-error="{{ __('We could not verify the code. Check your connection and try again.') }}"
    data-code-expired-message="{{ __('That verification code expired. Request a new one.') }}">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ __('SMS case alerts') }}</h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Verify your mobile number to receive limited case alerts. Messages contain no report details. SMS charges may apply.') }}
        </p>
    </header>

    <p x-show="status" @if (! session('sms_status')) x-cloak @endif role="status" class="mt-3 text-sm text-green-700 dark:text-green-300" x-text="status">{{ session('sms_status') }}</p>
    <p x-show="rateLimitMessage" @if (! session('sms_cooldown_message')) x-cloak @endif role="status" class="mt-3 border-l-2 border-amber-600 pl-3 text-sm text-amber-800 dark:text-amber-300" x-text="rateLimitMessage">{{ session('sms_cooldown_message') }}</p>
    <p x-show="codeExpired" @if (! session('sms_code_expired')) x-cloak @endif role="status" class="mt-3 text-sm text-amber-800 dark:text-amber-300" x-text="codeExpiredMessage">{{ session('sms_code_expired') }}</p>
    <p id="sms-phone-error" x-show="phoneError" @if (! $errors->has('phone_number')) x-cloak @endif role="alert" class="mt-3 text-sm text-red-700 dark:text-red-400" x-text="phoneError">{{ $errors->first('phone_number') }}</p>

    <p x-show="pending && pendingNumber" @if (! session('sms_phone_number')) x-cloak @endif class="mt-3 text-sm text-gray-700 dark:text-gray-300">
        {{ __('Verification code requested for') }} <span x-text="pendingNumber">{{ session('sms_phone_number') }}</span>.
    </p>

    <form x-show="pending && !codeExpired" @if (! session('sms_verification_pending')) x-cloak @endif method="POST" action="{{ route('profile.sms.verify') }}" @submit.prevent="verifyCode($event)" class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
        @csrf
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label for="sms-verification-code" class="cg-label">{{ __('Verification code') }}</label>
                <input id="sms-verification-code" x-ref="code" x-model="verificationCode" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                    pattern="[0-9]{6}" maxlength="6" class="cg-input mt-1" required>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('Your phone may offer to fill the code automatically.') }}</p>
            </div>
            <button type="submit" class="cg-btn w-full sm:w-auto" :disabled="verifying">
                <span x-show="!verifying">{{ __('Verify number') }}</span>
                <span x-show="verifying" x-cloak>{{ __('Verifying...') }}</span>
            </button>
        </div>
        <p x-show="codeError" @if (! $errors->has('code')) x-cloak @endif role="alert" class="cg-error mt-2" x-text="codeError">{{ $errors->first('code') }}</p>
    </form>

    <details x-show="pending || verified" @if (! session('sms_verification_pending') && ! $user->phone_number_verified_at) x-cloak @endif class="mt-3 border-t border-gray-200 pt-3 dark:border-gray-700">
        <summary class="cursor-pointer text-sm font-medium text-gray-700 dark:text-gray-300">
            <span x-show="pending" @if (! session('sms_verification_pending')) x-cloak @endif>{{ __('Change phone number or resend code') }}</span>
            <span x-show="!pending && verified" @if (session('sms_verification_pending') || ! $user->phone_number_verified_at) x-cloak @endif>{{ __('Change verified phone number') }}</span>
        </summary>

        <form method="POST" action="{{ route('profile.sms.send-code') }}" @submit.prevent="sendCode($event)" class="mt-6 space-y-3">
            @csrf
            <div>
                <label for="sms-phone-number-change" class="cg-label">{{ __('Philippine mobile number') }}</label>
                <div class="mt-1 flex">
                    <span aria-hidden="true" class="inline-flex min-h-11 items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-700 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300">+63</span>
                    <input id="sms-phone-number-change" x-model="phoneNumber" x-on:input="sanitizePhoneNumber($event)" x-on:paste.prevent="pastePhoneNumber($event)" name="phone_number" type="tel" inputmode="numeric" autocomplete="off"
                        value="{{ $phoneNumberInput }}" placeholder="9XXXXXXXXX" maxlength="10" pattern="9[0-9]{9}"
                        aria-describedby="sms-phone-help-change sms-phone-error" class="cg-input min-w-0 flex-1 rounded-l-none" required>
                </div>
                <p id="sms-phone-help-change" class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('Enter the 10-digit number beginning with 9. The +63 prefix is already included.') }}</p>
            </div>
            @if (filled(config('services.textbee.api_key')))
                <button type="submit" class="cg-btn" :disabled="sending">
                    <span x-show="!sending">{{ __('Send verification code') }}</span>
                    <span x-show="sending" x-cloak>{{ __('Sending verification code...') }}</span>
                </button>
            @else
                <p class="text-sm text-amber-800 dark:text-amber-300">{{ __('SMS verification is not configured. Please contact an administrator.') }}</p>
            @endif
        </form>

    </details>

    <form x-show="!pending && !verified" @if (session('sms_verification_pending') || $user->phone_number_verified_at) x-cloak @endif method="POST" action="{{ route('profile.sms.send-code') }}" @submit.prevent="sendCode($event)" class="mt-6 space-y-3">
        @csrf
        <div>
            <label for="sms-phone-number" class="cg-label">{{ __('Philippine mobile number') }}</label>
            <div class="mt-1 flex">
                <span aria-hidden="true" class="inline-flex min-h-11 items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-700 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300">+63</span>
                <input id="sms-phone-number" x-model="phoneNumber" x-on:input="sanitizePhoneNumber($event)" x-on:paste.prevent="pastePhoneNumber($event)" name="phone_number" type="tel" inputmode="numeric" autocomplete="off"
                    value="{{ $phoneNumberInput }}" placeholder="9XXXXXXXXX" maxlength="10" pattern="9[0-9]{9}"
                    aria-describedby="sms-phone-help sms-phone-error" class="cg-input min-w-0 flex-1 rounded-l-none" required>
            </div>
            <p id="sms-phone-help" class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('Enter the 10-digit number beginning with 9. The +63 prefix is already included.') }}</p>
        </div>
        @if (filled(config('services.textbee.api_key')))
            <button type="submit" class="cg-btn" :disabled="sending">
                <span x-show="!sending">{{ __('Send verification code') }}</span>
                <span x-show="sending" x-cloak>{{ __('Sending verification code...') }}</span>
            </button>
        @else
            <p class="text-sm text-amber-800 dark:text-amber-300">{{ __('SMS verification is not configured. Please contact an administrator.') }}</p>
        @endif
    </form>

    <form method="POST" action="{{ route('profile.sms.update') }}" @submit.prevent="savePreferences($event)" class="mt-6 space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
        @csrf
        @method('PATCH')
        <label class="flex items-start gap-3 text-sm text-gray-700 dark:text-gray-300">
            <input type="checkbox" name="sms_case_alerts_enabled" value="1"
                @checked($user->sms_case_alerts_enabled)
                @disabled(! $user->phone_number_verified_at)
                x-model="smsEnabled"
                :disabled="!verified"
                class="mt-1 rounded border-gray-300 text-maroon-700 focus:ring-maroon-600 disabled:opacity-50 dark:border-gray-600">
            <span>
                {{ __('I agree to receive SMS alerts for new staff-review cases or reports assigned to me.') }}
                <span x-show="verified" @if (! $user->phone_number_verified_at) x-cloak @endif class="mt-1 block text-xs text-green-700 dark:text-green-300">
                    {{ __('Verified number:') }} <span x-text="verifiedNumber">{{ $user->phone_number }}</span>
                </span>
                <span x-show="!verified" @if ($user->phone_number_verified_at) x-cloak @endif class="mt-1 block text-xs text-gray-600 dark:text-gray-400">{{ __('Verify your number before enabling alerts.') }}</span>
            </span>
        </label>
        <p x-show="saveError" @if (! $errors->has('sms_case_alerts_enabled')) x-cloak @endif role="alert" class="cg-error" x-text="saveError">{{ $errors->first('sms_case_alerts_enabled') }}</p>
        <button type="submit" class="cg-btn" :disabled="saving">
            <span x-show="!saving">{{ __('Save SMS preference') }}</span>
            <span x-show="saving" x-cloak>{{ __('Saving...') }}</span>
        </button>
    </form>
</section>
