<section
    x-data="staffSmsPreferences"
    data-pending="{{ session('sms_verification_pending') ? 'true' : 'false' }}"
    data-status="{{ session('sms_status') }}"
    data-phone-error="{{ $errors->first('phone_number') }}"
    data-code-error="{{ $errors->first('code') }}"
    data-send-error="{{ __('We could not send a verification code. Please try again later.') }}">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ __('SMS case alerts') }}</h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Verify your mobile number to receive limited case alerts. Messages contain no report details. SMS charges may apply.') }}
        </p>
    </header>

    <p x-show="status" @if (! session('sms_status')) x-cloak @endif role="status" class="mt-4 text-sm text-green-700 dark:text-green-300" x-text="status">{{ session('sms_status') }}</p>

    <form x-show="pending" @if (! session('sms_verification_pending')) x-cloak @endif method="POST" action="{{ route('profile.sms.verify') }}" class="mt-5 space-y-3">
        @csrf
        <div>
            <label for="sms-verification-code" class="cg-label">{{ __('Six-digit verification code') }}</label>
            <input id="sms-verification-code" x-ref="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                pattern="[0-9]{6}" maxlength="6" class="cg-input" required>
            <p x-show="codeError" @if (! $errors->has('code')) x-cloak @endif role="alert" class="cg-error" x-text="codeError">{{ $errors->first('code') }}</p>
        </div>
        <button type="submit" class="cg-btn">{{ __('Verify number') }}</button>
    </form>

    <details x-show="pending" @if (! session('sms_verification_pending')) x-cloak @endif class="mt-4 border-t border-gray-200 pt-3 dark:border-gray-700">
        <summary class="cursor-pointer text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Change number or resend code') }}</summary>

    <form method="POST" action="{{ route('profile.sms.send-code') }}" @submit.prevent="sendCode($event)" class="mt-6 space-y-3">
        @csrf
        <div>
            <label for="sms-phone-number" class="cg-label">{{ __('Philippine mobile number') }}</label>
            <input id="sms-phone-number" name="phone_number" type="tel" inputmode="tel" autocomplete="tel"
                value="{{ old('phone_number', $user->phone_number) }}" placeholder="09XXXXXXXXX"
                class="cg-input" required>
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ __('Use 09XXXXXXXXX or +639XXXXXXXXX.') }}</p>
            <p x-show="phoneError" @if (! $errors->has('phone_number')) x-cloak @endif role="alert" class="cg-error" x-text="phoneError">{{ $errors->first('phone_number') }}</p>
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

    <form method="POST" action="{{ route('profile.sms.update') }}" class="mt-6 space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
        @csrf
        @method('PATCH')
        <label class="flex items-start gap-3 text-sm text-gray-700 dark:text-gray-300">
            <input type="checkbox" name="sms_case_alerts_enabled" value="1"
                @checked($user->sms_case_alerts_enabled)
                @disabled(! $user->phone_number_verified_at)
                class="mt-1 rounded border-gray-300 text-maroon-700 focus:ring-maroon-600 disabled:opacity-50 dark:border-gray-600">
            <span>
                {{ __('I agree to receive SMS alerts for new staff-review cases or reports assigned to me.') }}
                @if ($user->phone_number_verified_at)
                    <span class="mt-1 block text-xs text-green-700 dark:text-green-300">{{ __('Verified number: :number', ['number' => $user->phone_number]) }}</span>
                @else
                    <span class="mt-1 block text-xs text-gray-600 dark:text-gray-400">{{ __('Verify your number before enabling alerts.') }}</span>
                @endif
            </span>
        </label>
        @error('sms_case_alerts_enabled') <p class="cg-error">{{ $message }}</p> @enderror
        <button type="submit" class="cg-btn">{{ __('Save SMS preference') }}</button>
    </form>
</section>
