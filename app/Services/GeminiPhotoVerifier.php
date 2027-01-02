<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Semakan automatik gambar profil & ahli keluarga menggunakan Gemini Decisions API.
 *
 * Rujukan rasmi: POST https://generativelanguage.googleapis.com/v1beta/decisions
 * Model lalai: gemini-decision-2 (0 token output, pantas & berkalibrasi)
 */
class GeminiPhotoVerifier
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/decisions';

    private ?string $apiKey;

    private bool $enabled;

    private string $model;

    private int $timeout;

    public function __construct()
    {
        $apiKey = config('services.gemini.api_key');
        $this->apiKey = is_string($apiKey) && trim($apiKey) !== '' ? trim($apiKey) : null;
        $this->enabled = (bool) config('services.gemini.photo_check_enabled', true);
        $this->model = trim((string) config('services.gemini.decision_model', 'gemini-decision-2')) ?: 'gemini-decision-2';
        $this->timeout = max(5, (int) config('services.gemini.timeout', 20));
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== null;
    }

    public function isActive(): bool
    {
        return $this->enabled && $this->isConfigured();
    }

    /**
     * Ringkasan konfigurasi bukan rahsia untuk dashboard superadmin.
     *
     * @return array{
     *     enabled: bool,
     *     has_api_key: bool,
     *     active: bool,
     *     model: string
     * }
     */
    public function configSummary(): array
    {
        return [
            'enabled' => $this->enabled,
            'has_api_key' => $this->isConfigured(),
            'active' => $this->isActive(),
            'model' => $this->model,
        ];
    }

    /**
     * Semak fail gambar yang dimuat naik (UploadedFile).
     *
     * @return array{
     *     ok: bool,
     *     checked: bool,
     *     skipped: bool,
     *     fallback: bool,
     *     code: string,
     *     reason: ?string,
     *     latency_ms: ?int,
     *     details: array<string, mixed>
     * }
     */
    public function verifyUploadedFile(UploadedFile $file, bool $strict = false): array
    {
        $path = $file->getRealPath();
        if (! $path || ! is_file($path)) {
            return $this->reject('invalid_file', 'Fail gambar tidak dapat dibaca. Sila cuba lagi.');
        }

        $binary = file_get_contents($path);
        if ($binary === false || $binary === '') {
            return $this->reject('invalid_file', 'Fail gambar kosong atau rosak. Sila pilih gambar lain.');
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';

        return $this->verifyBinary($binary, $mime, $strict);
    }

    /**
     * Semak gambar dalam format data URL base64.
     *
     * @return array{
     *     ok: bool,
     *     checked: bool,
     *     skipped: bool,
     *     fallback: bool,
     *     code: string,
     *     reason: ?string,
     *     latency_ms: ?int,
     *     details: array<string, mixed>
     * }
     */
    public function verifyBase64DataUrl(string $dataUrl, bool $strict = false): array
    {
        if (! preg_match('/^data:(image\/(?:png|jpe?g|webp));base64,(.+)$/i', $dataUrl, $matches)) {
            return $this->reject('invalid_file', 'Format gambar tidak disokong. Sila guna JPG, PNG atau WebP.');
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            return $this->reject('invalid_file', 'Data gambar tidak sah atau rosak.');
        }

        $mime = strtolower($matches[1]);
        if ($mime === 'image/jpg') {
            $mime = 'image/jpeg';
        }

        return $this->verifyBinary($binary, $mime, $strict);
    }

    /**
     * Semak bytes gambar menggunakan Gemini Decisions API.
     *
     * @param  bool  $strict  Jika true (untuk ujian superadmin), ralat API dianggap gagal dan tidak fallback.
     * @return array{
     *     ok: bool,
     *     checked: bool,
     *     skipped: bool,
     *     fallback: bool,
     *     code: string,
     *     reason: ?string,
     *     latency_ms: ?int,
     *     details: array<string, mixed>
     * }
     */
    public function verifyBinary(string $binary, string $mimeType = 'image/jpeg', bool $strict = false): array
    {
        if (! $this->isActive()) {
            return [
                'ok' => true,
                'checked' => false,
                'skipped' => true,
                'fallback' => false,
                'code' => $this->enabled ? 'not_configured' : 'disabled',
                'reason' => null,
                'latency_ms' => null,
                'details' => [],
            ];
        }

        // Kecilkan gambar sementara kepada <= 768px JPEG supaya panggilan API pantas & jimat kuota
        [$payloadBytes, $payloadMime] = $this->downscaleForCheck($binary, $mimeType);
        $base64 = base64_encode($payloadBytes);

        $startedAt = microtime(true);

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])
                ->timeout($this->timeout)
                ->post(self::ENDPOINT, [
                    'model' => $this->model,
                    'input' => [
                        [
                            'type' => 'text',
                            'text' => 'Verify whether this image is a valid single-person identification profile selfie/portrait photograph for a residential housing portal.',
                        ],
                        [
                            'type' => 'image',
                            'data' => $base64,
                            'mime_type' => $payloadMime,
                            'resolution' => 'medium',
                        ],
                    ],
                    'questions' => [
                        'person_count' => [
                            'type' => 'choice',
                            'instructions' => 'How many real human people/faces are clearly present in this photo?',
                            'criteria' => [
                                'none' => 'No real human person or face is visible (blank screen, darkness, wall, floor, ceiling, object, pet, vehicle, food, document, meme, or cartoon/illustration).',
                                'one' => 'Exactly one real human person is the main subject with their face clearly visible (selfie or portrait).',
                                'multiple' => 'Two or more real human people or faces are visible in the photo (couple, group, family photo, or another person prominently in frame).',
                            ],
                        ],
                        'is_real_photo' => [
                            'type' => 'noul',
                            'instructions' => 'Is this a real live camera photograph of a real human being (not a cartoon, anime, AI-generated avatar, drawing, blank/solid image, or photo of a screen/paper)?',
                            'criteria' => [
                                'true_description' => 'Authentic photograph of a real living human being.',
                                'false_description' => 'Cartoon, illustration, anime, AI avatar, blank/solid frame, screenshot, meme, object, or animal.',
                            ],
                        ],
                        'face_clear' => [
                            'type' => 'noul',
                            'instructions' => 'Is the main person\'s face clearly visible, reasonably lit, in focus, and unobstructed?',
                            'criteria' => [
                                'true_description' => 'Eyes, nose, and mouth are visible, reasonably sharp, and not heavily darkened, cropped, or covered.',
                                'false_description' => 'Face is extremely blurry, pitch dark, turned completely away, cut off, covered by hand/mask/object, or too tiny/far away to recognize.',
                            ],
                        ],
                        'is_blank_or_unusable' => [
                            'type' => 'noul',
                            'instructions' => 'Is the image blank, solid color, pitch black, washed-out white, accidentally snapped floor/ceiling/pocket, or completely unusable as a profile photo?',
                            'criteria' => [
                                'true_description' => 'Blank, solid color, pitch black, overexposed white, accidental shot, or severely corrupted/unusable.',
                                'false_description' => 'Normal usable photograph with visible subject.',
                            ],
                        ],
                    ],
                ]);

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            if (! $response->successful()) {
                $status = $response->status();
                Log::warning('GeminiPhotoVerifier HTTP error', [
                    'status' => $status,
                    'model' => $this->model,
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                if ($strict) {
                    return [
                        'ok' => false,
                        'checked' => false,
                        'skipped' => false,
                        'fallback' => false,
                        'code' => 'api_error',
                        'reason' => "Ralat Gemini API (HTTP {$status}). Sila semak GEMINI_API_KEY dan model {$this->model}.",
                        'latency_ms' => $latencyMs,
                        'details' => ['http_code' => $status],
                    ];
                }

                return $this->fallbackAllow($latencyMs, "http_{$status}");
            }

            $answers = $response->json('answers', []);
            if (! is_array($answers) || empty($answers)) {
                Log::warning('GeminiPhotoVerifier empty answers', [
                    'model' => $this->model,
                    'body' => mb_substr($response->body(), 0, 500),
                ]);

                return $strict
                    ? $this->reject('api_error', 'Respons Gemini API tidak mengandungi medan answers.', $latencyMs)
                    : $this->fallbackAllow($latencyMs, 'empty_answers');
            }

            $personChoice = data_get($answers, 'person_count.choice');
            $personProbs = data_get($answers, 'person_count.probabilities', []);
            $isRealProb = (float) data_get($answers, 'is_real_photo.noul', 0.0);
            $faceClearProb = (float) data_get($answers, 'face_clear.noul', 0.0);
            $isBlankProb = (float) data_get($answers, 'is_blank_or_unusable.noul', 0.0);

            $details = [
                'person_count' => $personChoice,
                'person_probs' => $personProbs,
                'is_real_photo' => round($isRealProb, 3),
                'face_clear' => round($faceClearProb, 3),
                'is_blank_or_unusable' => round($isBlankProb, 3),
                'model' => $this->model,
            ];

            if ($isBlankProb >= 0.60) {
                return $this->reject(
                    'blank_or_unusable',
                    'Gambar kelihatan kosong (blank), terlalu gelap, atau tidak jelas. Sila ambil gambar selfie wajah yang terang dan jelas.',
                    $latencyMs,
                    $details
                );
            }

            if ($isRealProb < 0.50) {
                return $this->reject(
                    'not_real_human',
                    'Gambar tidak sah. Sila muat naik gambar manusia sebenar (bukan objek, haiwan, kartun, avatar AI, atau gambar skrin).',
                    $latencyMs,
                    $details
                );
            }

            if ($personChoice === 'none') {
                return $this->reject(
                    'no_person',
                    'Tiada wajah manusia dikesan dalam gambar ini. Sila ambil gambar selfie wajah seorang sahaja.',
                    $latencyMs,
                    $details
                );
            }

            if ($personChoice === 'multiple') {
                return $this->reject(
                    'multiple_people',
                    'Gambar mengesan lebih daripada seorang. Sila ambil gambar berseorangan (seorang sahaja) untuk gambar profil.',
                    $latencyMs,
                    $details
                );
            }

            if ($faceClearProb < 0.50) {
                return $this->reject(
                    'face_unclear',
                    'Wajah tidak kelihatan jelas (kabur, terlalu jauh, gelap, atau terlindung). Sila ambil gambar hadapan yang jelas.',
                    $latencyMs,
                    $details
                );
            }

            return [
                'ok' => true,
                'checked' => true,
                'skipped' => false,
                'fallback' => false,
                'code' => 'approved',
                'reason' => null,
                'latency_ms' => $latencyMs,
                'details' => $details,
            ];
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            Log::error('GeminiPhotoVerifier exception', [
                'message' => $e->getMessage(),
                'model' => $this->model,
            ]);

            if ($strict) {
                return [
                    'ok' => false,
                    'checked' => false,
                    'skipped' => false,
                    'fallback' => false,
                    'code' => 'exception',
                    'reason' => 'Sambungan ke Gemini API terganggu: '.$e->getMessage(),
                    'latency_ms' => $latencyMs,
                    'details' => [],
                ];
            }

            return $this->fallbackAllow($latencyMs, 'exception');
        }
    }

    /**
     * Ujian pantas sambungan Gemini API (untuk Dashboard Superadmin).
     *
     * @return array{
     *     checked_at: string,
     *     success: bool,
     *     model: string,
     *     http_code: ?int,
     *     latency_ms: ?int,
     *     error: ?string
     * }
     */
    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return [
                'checked_at' => now()->format('d/m/Y H:i:s'),
                'success' => false,
                'model' => $this->model,
                'http_code' => null,
                'latency_ms' => null,
                'error' => 'GEMINI_API_KEY belum ditetapkan dalam fail .env.',
            ];
        }

        $startedAt = microtime(true);

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])
                ->timeout($this->timeout)
                ->post(self::ENDPOINT, [
                    'model' => $this->model,
                    'input' => 'Health check ping from RKAT portal.',
                    'questions' => [
                        'is_ping' => [
                            'type' => 'noul',
                            'instructions' => 'Is this a health check ping message?',
                        ],
                    ],
                ]);

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status = $response->status();

            if ($response->successful() && is_array($response->json('answers'))) {
                return [
                    'checked_at' => now()->format('d/m/Y H:i:s'),
                    'success' => true,
                    'model' => $this->model,
                    'http_code' => $status,
                    'latency_ms' => $latencyMs,
                    'error' => null,
                ];
            }

            Log::warning('GeminiPhotoVerifier health check failed', [
                'status' => $status,
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            $apiMsg = data_get($response->json(), 'error.message');

            return [
                'checked_at' => now()->format('d/m/Y H:i:s'),
                'success' => false,
                'model' => $this->model,
                'http_code' => $status,
                'latency_ms' => $latencyMs,
                'error' => $apiMsg ? "HTTP {$status}: {$apiMsg}" : "Sambungan Gemini API gagal (HTTP {$status}).",
            ];
        } catch (\Throwable $e) {
            return [
                'checked_at' => now()->format('d/m/Y H:i:s'),
                'success' => false,
                'model' => $this->model,
                'http_code' => null,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'error' => 'Sambungan ke Gemini API terganggu.',
            ];
        }
    }

    /**
     * Kecilkan resolusi imej dengan GD (jika tersedia) supaya semakan pantas.
     *
     * @return array{0: string, 1: string}
     */
    private function downscaleForCheck(string $binary, string $mimeType): array
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return [$binary, $mimeType];
        }

        $src = @imagecreatefromstring($binary);
        if (! $src) {
            return [$binary, $mimeType];
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $maxDim = 768;

        if ($w <= $maxDim && $h <= $maxDim && $mimeType === 'image/jpeg' && strlen($binary) <= 250 * 1024) {
            imagedestroy($src);
            return [$binary, 'image/jpeg'];
        }

        $scale = min(1.0, $maxDim / max(1, max($w, $h)));
        $newW = max(1, (int) round($w * $scale));
        $newH = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

        ob_start();
        imagejpeg($dst, null, 82);
        $jpeg = ob_get_clean();

        imagedestroy($dst);
        imagedestroy($src);

        if (is_string($jpeg) && $jpeg !== '') {
            return [$jpeg, 'image/jpeg'];
        }

        return [$binary, $mimeType];
    }

    /**
     * @param  array<string, mixed>  $details
     * @return array{
     *     ok: bool,
     *     checked: bool,
     *     skipped: bool,
     *     fallback: bool,
     *     code: string,
     *     reason: ?string,
     *     latency_ms: ?int,
     *     details: array<string, mixed>
     * }
     */
    private function reject(string $code, string $reason, ?int $latencyMs = null, array $details = []): array
    {
        return [
            'ok' => false,
            'checked' => $latencyMs !== null,
            'skipped' => false,
            'fallback' => false,
            'code' => $code,
            'reason' => $reason,
            'latency_ms' => $latencyMs,
            'details' => $details,
        ];
    }

    /**
     * @return array{
     *     ok: bool,
     *     checked: bool,
     *     skipped: bool,
     *     fallback: bool,
     *     code: string,
     *     reason: ?string,
     *     latency_ms: ?int,
     *     details: array<string, mixed>
     * }
     */
    private function fallbackAllow(?int $latencyMs, string $code): array
    {
        return [
            'ok' => true,
            'checked' => false,
            'skipped' => false,
            'fallback' => true,
            'code' => $code,
            'reason' => null,
            'latency_ms' => $latencyMs,
            'details' => [],
        ];
    }
}
