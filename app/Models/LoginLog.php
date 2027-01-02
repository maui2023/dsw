<?php

namespace App\Models;

use App\Services\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class LoginLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'rkat_id',
        'block_id',
        'role',
        'login_type',
        'event',
        'identifier',
        'phone_masked',
        'ip_address',
        'user_agent',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public static function record(
        Request $request,
        string $event,
        ?User $user = null,
        string $loginType = 'resident',
        ?string $identifier = null,
        ?string $phoneE164 = null,
        ?int $blockId = null,
        ?string $notes = null,
        ?int $rkatId = null
    ): self {
        return self::create([
            'user_id' => $user?->id,
            'rkat_id' => $rkatId ?? $user?->rkat_id,
            'block_id' => $blockId,
            'role' => $user?->role,
            'login_type' => $loginType,
            'event' => $event,
            'identifier' => $identifier ? mb_substr($identifier, 0, 64) : null,
            'phone_masked' => $phoneE164 ? PhoneNormalizer::mask($phoneE164) : ($user?->phone_e164 ? PhoneNormalizer::mask($user->phone_e164) : null),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? mb_substr($request->userAgent(), 0, 255) : null,
            'notes' => $notes ? mb_substr($notes, 0, 255) : null,
            'created_at' => now(),
        ]);
    }

    public function eventLabel(): string
    {
        return match ($this->event) {
            'login_success' => 'Log Masuk Berjaya',
            'otp_requested' => 'OTP Diminta',
            'otp_failed' => 'OTP Gagal',
            'otp_blocked_daily_limit' => 'Disekat Had 3x/Hari',
            'logout' => 'Log Keluar',
            default => strtoupper($this->event),
        };
    }

    public function eventBadgeClasses(): string
    {
        return match ($this->event) {
            'login_success' => 'bg-emerald-100 text-emerald-800',
            'otp_requested' => 'bg-sky-100 text-sky-800',
            'otp_failed' => 'bg-amber-100 text-amber-800',
            'otp_blocked_daily_limit' => 'bg-rose-100 text-rose-800',
            'logout' => 'bg-slate-200 text-slate-700',
            default => 'bg-slate-100 text-slate-700',
        };
    }
}
