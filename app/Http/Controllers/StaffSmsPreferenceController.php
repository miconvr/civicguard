<?php

namespace App\Http\Controllers;

use App\Services\TextBeeSmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class StaffSmsPreferenceController extends Controller
{
    public function sendVerificationCode(Request $request, TextBeeSmsService $sms): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isStaff(), 403);

        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'regex:/^9[0-9]{9}$/'],
        ], [
            'phone_number.regex' => __('Enter exactly 10 digits after +63, starting with 9.'),
        ]);
        $phoneNumber = $sms->normalizePhilippineMobileNumber($validated['phone_number']);

        if (! $phoneNumber) {
            $message = __('Enter a valid Philippine mobile number.');

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'errors' => ['phone_number' => [$message]]], 422);
            }

            return back()->withErrors(['phone_number' => $message])->withInput();
        }

        if (! $sms->isConfigured()) {
            $message = __('SMS verification is not configured. Please contact an administrator.');

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'errors' => ['phone_number' => [$message]]], 422);
            }

            return back()->withErrors(['phone_number' => $message])->withInput();
        }

        $code = (string) random_int(100000, 999999);

        if (! $sms->sendVerificationCode($phoneNumber, $code, $user->id)) {
            $message = __('We could not send a verification code. Please try again later.');

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'errors' => ['phone_number' => [$message]]], 502);
            }

            return back()->withErrors(['phone_number' => $message])->withInput();
        }

        $expiresAt = now()->addMinutes(5);

        Cache::put($this->challengeKey($user->id), [
            'phone_number' => $phoneNumber,
            'code_hash' => Hash::make($code),
            'expires_at' => $expiresAt->timestamp,
            'attempts' => 0,
        ], $expiresAt);
        session()->put([
            'sms_verification_pending' => true,
            'sms_phone_number' => $phoneNumber,
            'sms_verification_expires_at' => $expiresAt->timestamp,
        ]);
        session()->forget(['sms_cooldown_message', 'sms_code_expired']);

        $message = __('TextBee accepted the request. The code expires in 5 minutes. If it does not arrive, check the TextBee message and gateway status.');

        if ($request->expectsJson()) {
            session()->flash('sms_status', $message);

            return response()->json([
                'success' => true,
                'pending' => true,
                'phone_number' => $phoneNumber,
                'expires_at' => $expiresAt->timestamp,
                'message' => $message,
            ]);
        }

        return back()->with('sms_status', $message);
    }

    public function verify(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isStaff(), 403);

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $key = $this->challengeKey($user->id);
        $challenge = Cache::get($key);
        $validChallenge = is_array($challenge)
            && isset($challenge['phone_number'], $challenge['code_hash'], $challenge['expires_at'], $challenge['attempts'])
            && is_string($challenge['phone_number'])
            && is_string($challenge['code_hash'])
            && is_int($challenge['expires_at'])
            && is_int($challenge['attempts']);

        if (! $validChallenge || $challenge['expires_at'] <= now()->timestamp) {
            Cache::forget($key);
            session()->forget(['sms_verification_pending', 'sms_phone_number', 'sms_verification_expires_at']);
            $message = __('That verification code expired. Request a new one.');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'pending' => false,
                    'code_expired' => true,
                    'errors' => ['code' => [$message]],
                ], 422);
            }

            return back()->withErrors(['code' => $message])->with('sms_code_expired', $message);
        }

        if ($challenge['attempts'] >= 5) {
            Cache::forget($key);
            session()->forget(['sms_verification_pending', 'sms_phone_number', 'sms_verification_expires_at']);
            $message = __('Too many incorrect codes. Request a new one.');

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'pending' => false, 'errors' => ['code' => [$message]]], 422);
            }

            return back()->withErrors(['code' => $message]);
        }

        if (! Hash::check($validated['code'], $challenge['code_hash'])) {
            $challenge['attempts']++;
            $remainingSeconds = max(1, $challenge['expires_at'] - now()->timestamp);
            $pending = $challenge['attempts'] < 5;

            if (! $pending) {
                Cache::forget($key);
                session()->forget(['sms_verification_pending', 'sms_phone_number', 'sms_verification_expires_at']);
            } else {
                Cache::put($key, $challenge, $remainingSeconds);
            }

            $message = __('That verification code is incorrect.');

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'pending' => $pending, 'errors' => ['code' => [$message]]], 422);
            }

            return back()->withErrors(['code' => $message]);
        }

        $user->forceFill([
            'phone_number' => $challenge['phone_number'],
            'phone_number_verified_at' => now(),
            'sms_case_alerts_enabled' => false,
        ])->save();
        Cache::forget($key);
        session()->forget(['sms_verification_pending', 'sms_phone_number', 'sms_verification_expires_at']);
        $message = __('Phone number verified. Save your SMS preference to enable case alerts.');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'verified' => true,
                'phone_number' => $challenge['phone_number'],
                'message' => $message,
            ]);
        }

        return back()->with('sms_status', $message);
    }

    public function update(Request $request, TextBeeSmsService $sms): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isStaff(), 403);

        $validated = $request->validate([
            'sms_case_alerts_enabled' => ['nullable', 'boolean'],
        ]);
        $enabled = (bool) ($validated['sms_case_alerts_enabled'] ?? false);

        if ($enabled && (! $user->phone_number || ! $user->phone_number_verified_at)) {
            $message = __('Verify a phone number before enabling SMS alerts.');

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'errors' => ['sms_case_alerts_enabled' => [$message]]], 422);
            }

            return back()->withErrors(['sms_case_alerts_enabled' => $message]);
        }

        if ($enabled && ! $sms->isConfigured()) {
            $message = __('SMS alerts are not configured. Please contact an administrator.');

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'errors' => ['sms_case_alerts_enabled' => [$message]]], 422);
            }

            return back()->withErrors(['sms_case_alerts_enabled' => $message]);
        }

        $user->forceFill(['sms_case_alerts_enabled' => $enabled])->save();

        $message = $enabled
            ? __('SMS case alerts enabled.')
            : __('SMS case alerts disabled.');

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'enabled' => $enabled, 'message' => $message]);
        }

        return back()->with('sms_status', $message);
    }

    private function challengeKey(int $userId): string
    {
        return 'staff-sms-verification:'.$userId;
    }
}
