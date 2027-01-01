<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Wasapla Gateway API v2.0 Client (4-Layer Guard).
 *
 * Rujukan dokumentasi: https://demo.wasapla.org/dokumentasi
 *
 * Lapisan keselamatan wajib:
 *  1. Authorization: Bearer wsp_live_... (API Key Pelanggan)
 *  2. Matching Base URL: https://api.wasapla.org/v1/instances/{instance_id}
 *  3. Status langganan aktif (disemak di pelayan Wasapla)
 *  4. Header X-App-Domain: {paired_domain}
 */
class WasaplaService
{
    private string $matchingBaseUrl;

    private ?string $apiKey;

    private ?string $webhookSecret;

    private string $pairedDomain;

    private bool $demoMode;

    private int $timeout;

    public function __construct()
    {
        $this->demoMode = (bool) config('services.wasapla.demo_mode', true);
        $this->matchingBaseUrl = rtrim((string) config('services.wasapla.matching_base_url', ''), '/');
        $this->apiKey = config('services.wasapla.api_key') ?: null;
        $this->webhookSecret = config('services.wasapla.webhook_secret') ?: null;
        $this->pairedDomain = trim((string) config('services.wasapla.paired_domain', ''));
        $this->timeout = max(5, (int) config('services.wasapla.timeout', 15));
    }

    /**
     * Semak sama ada servis berada dalam mod demo (atau kredensial belum lengkap).
     */
    public function isDemoMode(): bool
    {
        return $this->demoMode || empty($this->apiKey);
    }

    /**
     * Ringkasan konfigurasi bukan rahsia untuk paparan dashboard superadmin.
     *
     * @return array{
     *     demo_mode: bool,
     *     effective_demo: bool,
     *     matching_base_url: string,
     *     paired_domain: string,
     *     has_api_key: bool,
     *     has_webhook_secret: bool
     * }
     */
    public function configSummary(): array
    {
        return [
            'demo_mode' => $this->demoMode,
            'effective_demo' => $this->isDemoMode(),
            'matching_base_url' => $this->matchingBaseUrl,
            'paired_domain' => $this->pairedDomain,
            'has_api_key' => ! empty($this->apiKey),
            'has_webhook_secret' => ! empty($this->webhookSecret),
        ];
    }

    /**
     * Sahkan header X-Bot-Token untuk Inbound Webhook secara selamat (timing-safe).
     */
    public function verifyWebhookToken(?string $token): bool
    {
        if (empty($this->webhookSecret) || $token === null || $token === '') {
            return false;
        }

        return hash_equals($this->webhookSecret, $token);
    }

    /**
     * Hantar mesej teks WhatsApp (POST /send).
     *
     * @return array{success: bool, sent: bool, demo: bool, http_code: ?int, data: mixed, error: ?string}
     */
    public function sendMessage(string $phone, string $message): array
    {
        $cleanPhone = PhoneNormalizer::toE164($phone);
        if (! $cleanPhone) {
            return [
                'success' => false,
                'sent' => false,
                'demo' => $this->isDemoMode(),
                'http_code' => 400,
                'data' => null,
                'error' => 'Format nombor telefon tidak sah.',
            ];
        }

        if ($this->isDemoMode()) {
            Log::info('Wasapla (Demo Mode) sendMessage', [
                'phone' => PhoneNormalizer::mask($cleanPhone),
                'length' => mb_strlen($message),
            ]);

            return [
                'success' => true,
                'sent' => true,
                'demo' => true,
                'http_code' => 200,
                'data' => ['demo' => true],
                'error' => null,
            ];
        }

        return $this->request('POST', '/send', [
            'phone' => $cleanPhone,
            'message' => $message,
        ]);
    }

    /**
     * Hantar kod pengesahan OTP 6-digit untuk log masuk penghuni.
     *
     * @return array{sent: bool, demo: bool, demo_code: ?string, error: ?string}
     */
    public function sendOtp(string $phoneE164, string $code, string $unitCode, string $rkatName): array
    {
        $message = "🔐 *KOD PENGESAHAN KESELAMATAN (OTP)*\n\n"
            ."Kod OTP *{$rkatName}* ({$unitCode}) anda ialah:\n\n"
            ."👉 *{$code}*\n\n"
            .'⚠️ *Peringatan:* Sah selama 5 minit. Jangan sesekali kongsi kod ini dengan sesiapa.';

        $result = $this->sendMessage($phoneE164, $message);

        return [
            'sent' => $result['sent'],
            'demo' => $result['demo'],
            'demo_code' => $result['demo'] ? $code : null,
            'error' => $result['error'],
        ];
    }

    /**
     * Hantar pengumuman komuniti (cth: Gotong Royong, Notis Blok, Mesyuarat).
     *
     * @return array{success: bool, sent: bool, demo: bool, http_code: ?int, data: mixed, error: ?string}
     */
    public function sendAnnouncement(
        string $phone,
        string $title,
        string $body,
        string $rkatName,
        ?string $senderName = null
    ): array {
        $text = "📢 *PENGUMUMAN: {$title}*\n"
            ."_{$rkatName}_\n\n"
            .trim($body)."\n\n"
            .'— '.($senderName ?: 'Pengurusan RKAT');

        return $this->sendMessage($phone, $text);
    }

    /**
     * Hantar notis pembayaran kutipan (yuran / sumbangan / aktiviti) daripada bendahari.
     *
     * @param  array{
     *     resident_name?: string,
     *     unit_code?: string,
     *     title: string,
     *     amount: float|int|string,
     *     due_date?: string,
     *     reference?: string,
     *     payment_info?: string,
     *     rkat_name?: string,
     *     treasurer_name?: string
     * }  $payment
     * @return array{success: bool, sent: bool, demo: bool, http_code: ?int, data: mixed, error: ?string}
     */
    public function sendPaymentNotice(string $phone, array $payment): array
    {
        $rkatName = $payment['rkat_name'] ?? config('app.name', 'RKAT');
        $name = $payment['resident_name'] ?? 'Penghuni';
        $unit = $payment['unit_code'] ?? '-';
        $title = $payment['title'] ?? 'Kutipan Bayaran';
        $amount = number_format((float) ($payment['amount'] ?? 0), 2);
        $dueDate = $payment['due_date'] ?? null;
        $reference = $payment['reference'] ?? null;
        $paymentInfo = $payment['payment_info'] ?? null;
        $treasurer = $payment['treasurer_name'] ?? 'Bendahari RKAT';

        $text = "💳 *NOTIS KUTIPAN BAYARAN*\n"
            ."_{$rkatName}_\n\n"
            ."Assalamualaikum / Salam Sejahtera *{$name}* ({$unit}),\n\n"
            ."📌 *Perkara:* {$title}\n"
            ."💰 *Jumlah:* RM {$amount}\n";

        if ($dueDate) {
            $text .= "📅 *Tarikh Akhir:* {$dueDate}\n";
        }
        if ($reference) {
            $text .= "🔖 *Rujukan:* {$reference}\n";
        }
        if ($paymentInfo) {
            $text .= "\n*Maklumat Pembayaran:*\n{$paymentInfo}\n";
        }

        $text .= "\nSila hantar bukti bayaran kepada bendahari setelah transaksi selesai.\n"
            ."— {$treasurer}";

        return $this->sendMessage($phone, $text);
    }

    /**
     * Hantar resit bayaran rasmi daripada bendahari kepada penghuni.
     *
     * @param  array{
     *     receipt_no: string,
     *     resident_name?: string,
     *     unit_code?: string,
     *     purpose: string,
     *     amount: float|int|string,
     *     payment_method?: string,
     *     paid_at?: string,
     *     rkat_name?: string,
     *     treasurer_name?: string
     * }  $receipt
     * @return array{success: bool, sent: bool, demo: bool, http_code: ?int, data: mixed, error: ?string}
     */
    public function sendPaymentReceipt(string $phone, array $receipt): array
    {
        $rkatName = $receipt['rkat_name'] ?? config('app.name', 'RKAT');
        $receiptNo = $receipt['receipt_no'] ?? ('RES-'.time());
        $name = $receipt['resident_name'] ?? 'Penghuni';
        $unit = $receipt['unit_code'] ?? '-';
        $purpose = $receipt['purpose'] ?? 'Bayaran Kutipan';
        $amount = number_format((float) ($receipt['amount'] ?? 0), 2);
        $method = $receipt['payment_method'] ?? 'Pindahan Bank';
        $paidAt = $receipt['paid_at'] ?? now()->format('d/m/Y H:i');
        $treasurer = $receipt['treasurer_name'] ?? 'Bendahari RKAT';

        $text = "🧾 *RESIT BAYARAN RASMI: #{$receiptNo}*\n"
            ."_{$rkatName}_\n\n"
            ."Terima kasih *{$name}* ({$unit}). Bayaran anda telah diterima dan direkodkan.\n\n"
            ."📌 *Perkara:* {$purpose}\n"
            ."💰 *Jumlah Dibayar:* RM {$amount}\n"
            ."💳 *Kaedah Bayaran:* {$method}\n"
            ."📅 *Tarikh:* {$paidAt}\n\n"
            ."Sila simpan mesej ini sebagai bukti pembayaran rasmi.\n"
            ."— {$treasurer}";

        return $this->sendMessage($phone, $text);
    }

    /**
     * Hantar mesej secara pukal (blast) kepada senarai penghuni.
     *
     * @param  iterable<int, array<string, mixed>|string>  $recipients  Senarai nombor telefon atau tatasusunan penerima (mesti ada kunci 'phone')
     * @param  callable(array<string, mixed>|string): string|string  $message
     * @param  int  $delayMs  Sela masa (milisaat) antara mesej untuk elak sekatan spam
     * @return array{total: int, sent: int, failed: int, demo: bool, results: array<int, array<string, mixed>>}
     */
    public function blast(iterable $recipients, callable|string $message, int $delayMs = 0): array
    {
        $total = 0;
        $sent = 0;
        $failed = 0;
        $results = [];

        foreach ($recipients as $recipient) {
            $total++;
            $phone = is_array($recipient) ? (string) ($recipient['phone'] ?? '') : (string) $recipient;
            $text = is_callable($message) ? (string) $message($recipient) : $message;

            $res = $this->sendMessage($phone, $text);
            if ($res['sent']) {
                $sent++;
            } else {
                $failed++;
            }

            $results[] = [
                'phone' => PhoneNormalizer::mask(PhoneNormalizer::toE164($phone)),
                'sent' => $res['sent'],
                'error' => $res['error'],
                'http_code' => $res['http_code'],
            ];

            if ($delayMs > 0 && ! $this->isDemoMode()) {
                usleep($delayMs * 1000);
            }
        }

        return [
            'total' => $total,
            'sent' => $sent,
            'failed' => $failed,
            'demo' => $this->isDemoMode(),
            'results' => $results,
        ];
    }

    /**
     * Semak status sambungan WhatsApp (GET /status).
     */
    public function checkStatus(): array
    {
        if ($this->isDemoMode()) {
            return [
                'success' => true,
                'sent' => false,
                'demo' => true,
                'http_code' => 200,
                'data' => ['status' => 'demo'],
                'error' => null,
            ];
        }

        return $this->request('GET', '/status');
    }

    /**
     * Ambil kod QR Base64 untuk dipautkan (GET /qr).
     */
    public function getQrCode(): array
    {
        if ($this->isDemoMode()) {
            return [
                'success' => false,
                'sent' => false,
                'demo' => true,
                'http_code' => 200,
                'data' => null,
                'error' => 'Kod QR tidak tersedia dalam mod demo.',
            ];
        }

        return $this->request('GET', '/qr');
    }

    /**
     * Baiki fail sesi enkripsi WhatsApp yang rosak (POST /repair-sessions).
     */
    public function repairSessions(): array
    {
        return $this->request('POST', '/repair-sessions');
    }

    /**
     * Putuskan pautan sesi WhatsApp (POST /logout).
     */
    public function logout(): array
    {
        return $this->request('POST', '/logout');
    }

    /**
     * Panggilan HTTP ke Wasapla Gateway v2.0 dengan 4-Layer Guard.
     *
     * @param  array<string, mixed>|null  $payload
     * @return array{success: bool, sent: bool, demo: bool, http_code: ?int, data: mixed, error: ?string}
     */
    private function request(string $method, string $path, ?array $payload = null): array
    {
        if (empty($this->matchingBaseUrl) || empty($this->apiKey) || empty($this->pairedDomain)) {
            Log::warning('Wasapla API v2.0 kredensial tidak lengkap', [
                'has_matching_base_url' => ! empty($this->matchingBaseUrl),
                'has_api_key' => ! empty($this->apiKey),
                'has_paired_domain' => ! empty($this->pairedDomain),
            ]);

            return [
                'success' => false,
                'sent' => false,
                'demo' => false,
                'http_code' => 400,
                'data' => null,
                'error' => 'Konfigurasi Wasapla tidak lengkap. Sila semak WASAPLA_MATCHING_BASE_URL, WASAPLA_API_KEY, dan WASAPLA_PAIRED_DOMAIN.',
            ];
        }

        $url = $this->matchingBaseUrl.'/'.ltrim($path, '/');
        $startedAt = microtime(true);

        try {
            $client = Http::withToken($this->apiKey)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-App-Domain' => $this->pairedDomain,
                ])
                ->timeout($this->timeout);

            /** @var Response $response */
            $response = strtoupper($method) === 'GET'
                ? $client->get($url)
                : $client->post($url, $payload ?? []);

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = $response->status();
            $data = $response->json();

            if ($response->successful()) {
                return [
                    'success' => true,
                    'sent' => true,
                    'demo' => false,
                    'http_code' => $status,
                    'latency_ms' => $latencyMs,
                    'data' => $data,
                    'error' => null,
                ];
            }

            $errorMessage = $this->mapHttpError($status);
            Log::warning('Wasapla API v2.0 error', [
                'path' => $path,
                'status' => $status,
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'sent' => false,
                'demo' => false,
                'http_code' => $status,
                'latency_ms' => $latencyMs,
                'data' => $data,
                'error' => $errorMessage,
            ];
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            Log::error('Wasapla API v2.0 exception', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'sent' => false,
                'demo' => false,
                'http_code' => 500,
                'latency_ms' => $latencyMs,
                'data' => null,
                'error' => 'Sambungan ke pelayan WhatsApp Wasapla terganggu.',
            ];
        }
    }

    /**
     * Terjemahkan kod status HTTP berdasarkan dokumentasi rasmi Wasapla v2.0.
     */
    private function mapHttpError(int $status): string
    {
        return match ($status) {
            400 => 'Data mesej atau nombor telefon tidak lengkap (400).',
            401 => 'API Key Pelanggan (Bearer Token) tidak sah atau telah tamat (401).',
            403 => 'Akses ditolak: Paired Domain (X-App-Domain) tidak sepadan atau langganan tidak aktif (403).',
            404 => 'Matching Base URL / Instance ID tidak dijumpai di pelayan Wasapla (404).',
            503 => 'Peranti WhatsApp belum diimbas QR atau sedang luar talian (503).',
            default => "Gagal menghantar permintaan ke Wasapla (HTTP {$status}).",
        };
    }
}
