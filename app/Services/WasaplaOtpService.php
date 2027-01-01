<?php

namespace App\Services;

/**
 * Wrapper serasi ke belakang untuk penghantaran OTP melalui WasaplaService (API v2.0).
 */
class WasaplaOtpService
{
    public function __construct(private readonly WasaplaService $wasapla)
    {
    }

    /**
     * Send 6-digit OTP via Wasapla API v2.0, or simulate in demo mode.
     *
     * @return array{sent: bool, demo: bool, demo_code: ?string, error: ?string}
     */
    public function sendOtp(string $phoneE164, string $code, string $unitCode, string $rkatName): array
    {
        return $this->wasapla->sendOtp($phoneE164, $code, $unitCode, $rkatName);
    }
}
