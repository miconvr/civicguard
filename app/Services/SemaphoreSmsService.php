<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SemaphoreSmsService
{
    public function isConfigured(): bool
    {
        return filled(config('services.semaphore.api_key'));
    }

    public function normalizePhilippineMobileNumber(string $phoneNumber): ?string
    {
        $digits = preg_replace('/[\s().-]+/', '', $phoneNumber);

        if (! is_string($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '+63'.substr($digits, 1);
        } elseif (str_starts_with($digits, '63')) {
            $digits = '+'.$digits;
        } elseif (str_starts_with($digits, '9')) {
            $digits = '+63'.$digits;
        }

        return preg_match('/^\+639\d{9}$/', $digits) ? $digits : null;
    }

    public function sendVerificationCode(string $phoneNumber, string $code, int $userId): bool
    {
        return $this->send(
            [$phoneNumber],
            "CivicGuard verification code: {$code}. Expires in 5 minutes. Huwag ibahagi.",
            ['event' => 'phone_verification', 'user_id' => $userId],
        );
    }

    public function notifyNewReport(int $reportId): ?bool
    {
        $recipients = User::query()
            ->whereIn('role', ['admin', 'official'])
            ->where('sms_case_alerts_enabled', true)
            ->whereNotNull('phone_number_verified_at')
            ->whereNotNull('phone_number')
            ->get(['id', 'phone_number']);

        return $this->notifyStaff($recipients, $reportId, 'new_report');
    }

    public function notifyAssignedTanod(User $tanod, int $reportId): ?bool
    {
        if ($tanod->role !== 'tanod' || ! $tanod->sms_case_alerts_enabled || ! $tanod->phone_number_verified_at) {
            return null;
        }

        return $this->notifyStaff(collect([$tanod]), $reportId, 'assignment');
    }

    private function notifyStaff(iterable $recipients, int $reportId, string $event): ?bool
    {
        $numbers = [];
        $userIds = [];

        foreach ($recipients as $recipient) {
            $number = $this->normalizePhilippineMobileNumber((string) $recipient->phone_number);

            if ($number) {
                $numbers[] = $number;
                $userIds[] = $recipient->id;
            }
        }

        if ($numbers === []) {
            return null;
        }

        $message = $event === 'assignment'
            ? 'CivicGuard: A report was assigned to you. May ulat na itinalaga sa iyo. Sign in/Mag-sign in: '.route('staff.login')
            : 'CivicGuard: A new report needs staff review. May bagong ulat para sa pagsusuri. Sign in/Mag-sign in: '.route('staff.login');

        return $this->send($numbers, $message, [
            'event' => $event,
            'report_id' => $reportId,
            'user_ids' => $userIds,
        ]);
    }

    private function send(array $phoneNumbers, string $message, array $context): bool
    {
        $apiKey = config('services.semaphore.api_key');

        if (! filled($apiKey)) {
            Log::warning('SMS delivery skipped because Semaphore is not configured.', $context);

            return false;
        }

        $payload = [
            'apikey' => $apiKey,
            'number' => implode(',', array_map(fn (string $number) => '0'.substr($number, 3), $phoneNumbers)),
            'message' => $message,
        ];
        $senderName = config('services.semaphore.sender_name');

        if (filled($senderName)) {
            $payload['sendername'] = $senderName;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(5)
                ->post('https://api.semaphore.co/api/v4/messages', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('SMS provider connection failed.', $context + ['error' => $exception->getMessage()]);

            return false;
        }

        $messages = $response->json();
        $messages = is_array($messages) && array_is_list($messages) ? $messages : [$messages];
        $accepted = $response->successful()
            && $messages !== []
            && collect($messages)->every(fn ($message) => is_array($message)
                && in_array(strtolower((string) ($message['status'] ?? '')), ['queued', 'pending', 'sent'], true));

        if (! $accepted) {
            Log::warning('SMS provider rejected a notification.', $context + ['http_status' => $response->status()]);
        }

        return $accepted;
    }
}
