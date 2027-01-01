<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WasaplaOtpService
{
    /**
     * Send 6-digit OTP via wasapla.org WhatsApp API, or simulate in demo mode.
     *
     * @return array{sent: bool, demo: bool, demo_code: ?string, error: ?string}
     */
    public function sendOtp(string $phoneE164, string $code, string $unitCode, string $rkatName): array
    {
        $demoMode = (bool) config('services.wasapla.demo_mode', true);
        $apiKey = config('services.wasapla.api_key');

        $message = "Kod OTP {$rkatName} ({$unitCode}) anda ialah: *{$code}*\nSah selama 5 minit. Jangan kongsi kod ini dengan sesiapa.";

        if ($demoMode || empty($apiKey)) {
            Log::info('Wasapla OTP (Demo Mode)', [
                'phone' => $phoneE164,
                'unit' => $unitCode,
                'code' => $code,
            ]);

            return [
                'sent' => true,
                'demo' => true,
                'demo_code' => $code,
                'error' => null,
            ];
        }

        try {
            $response = Http::timeout(8)->post(config('services.wasapla.api_url'), [
                'api_key' => $apiKey,
                'device_id' => config('services.wasapla.device_id'),
                'phone' => $phoneE164,
                'message' => $message,
            ]);

            if ($response->successful()) {
                return [
                    'sent' => true,
                    'demo' => false,
                    'demo_code' => null,
                    'error' => null,
                ];
            }

            Log::warning('Wasapla OTP API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'sent' => false,
                'demo' => false,
                'demo_code' => null,
                'error' => 'Gagal menghantar OTP melalui WhatsApp. Sila cuba sebentar lagi.',
            ];
        } catch (\Throwable $e) {
            Log::error('Wasapla OTP exception', ['message' => $e->getMessage()]);

            return [
                'sent' => false,
                'demo' => false,
                'demo_code' => null,
                'error' => 'Sambungan ke pelayan WhatsApp terganggu.',
            ];
        }
    }
}
