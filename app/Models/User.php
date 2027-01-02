<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Had maksimum permintaan OTP sehari bagi setiap pengguna (masa Malaysia).
     */
    public const DAILY_OTP_LIMIT = 3;

    /** @var array<int, array{block_id: int, role_name: string}>|null */
    private ?array $memoActiveRoles = null;

    private ?int $memoFamilyExpiredCount = null;

    protected $fillable = [
        'rkat_id',
        'role',
        'name',
        'email',
        'password',
        'military_ic_no',
        'rank_grade',
        'phone_e164',
        'avatar_path',
        'avatar_updated_at',
        'pdpa_accepted_at',
        'last_login_at',
        'last_login_ip',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'avatar_updated_at' => 'datetime',
            'pdpa_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Muat sekali semua jawatan AJK aktif bagi pengguna ini dalam kitaran request semasa.
     *
     * @return array<int, array{block_id: int, role_name: string}>
     */
    private function activeRoleRows(): array
    {
        if ($this->memoActiveRoles !== null) {
            return $this->memoActiveRoles;
        }

        $rows = $this->committeeAssignments()
            ->with('role:id,name')
            ->get(['id', 'block_id', 'committee_role_id', 'user_id', 'is_active'])
            ->map(fn ($a) => [
                'block_id' => (int) $a->block_id,
                'role_name' => mb_strtolower(trim((string) ($a->role?->name ?? '')), 'UTF-8'),
            ])
            ->all();

        return $this->memoActiveRoles = $rows;
    }

    /**
     * Bilangan permintaan OTP yang telah digunakan hari ini (mengikut hari Malaysia UTC+8).
     */
    public function otpRequestsUsedToday(): int
    {
        $dayStartUtc = now('Asia/Kuala_Lumpur')->startOfDay()->utc();

        return OtpChallenge::where('created_at', '>=', $dayStartUtc)
            ->where(function ($q) {
                $q->where('user_id', $this->id);
                if ($this->phone_e164) {
                    $q->orWhere('phone_e164', $this->phone_e164);
                }
            })
            ->count();
    }

    public function otpRequestsRemainingToday(): int
    {
        return max(0, self::DAILY_OTP_LIMIT - $this->otpRequestsUsedToday());
    }

    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class);
    }

    public function currentOccupancy(): HasOne
    {
        return $this->hasOne(UnitOccupancy::class)->where('is_current', true);
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(UnitOccupancy::class)->latest('moved_in_at');
    }

    public function managedBlocks(): BelongsToMany
    {
        return $this->belongsToMany(Block::class, 'manager_blocks')->withTimestamps();
    }

    public function familyMembers(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function committeeAssignments(): HasMany
    {
        return $this->hasMany(CommitteeAssignment::class)->where('is_active', true);
    }

    public function maintenanceTickets(): HasMany
    {
        return $this->hasMany(MaintenanceTicket::class);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['superadmin', 'admin'], true);
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['superadmin', 'admin', 'manager'], true);
    }

    /**
     * Setiausaha atau Penolong Setiausaha bagi blok tertentu.
     */
    public function isSetiausahaForBlock(?int $blockId): bool
    {
        if (! $blockId) {
            return false;
        }

        foreach ($this->activeRoleRows() as $row) {
            if ($row['block_id'] === (int) $blockId && str_contains($row['role_name'], 'setiausaha')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Senarai ID blok di mana pengguna aktif sebagai Setiausaha / Penolong Setiausaha.
     *
     * @return array<int, int>
     */
    public function setiausahaBlockIds(): array
    {
        $ids = [];
        foreach ($this->activeRoleRows() as $row) {
            if (str_contains($row['role_name'], 'setiausaha')) {
                $ids[$row['block_id']] = $row['block_id'];
            }
        }

        return array_values($ids);
    }

    public function isSetiausaha(): bool
    {
        return ! empty($this->setiausahaBlockIds());
    }

    /**
     * Ketua Blok atau Penolong Ketua Blok bagi blok tertentu.
     */
    public function isKetuaBlokForBlock(?int $blockId): bool
    {
        if (! $blockId) {
            return false;
        }

        foreach ($this->activeRoleRows() as $row) {
            if ($row['block_id'] === (int) $blockId && str_contains($row['role_name'], 'ketua blok')) {
                return true;
            }
        }

        return false;
    }

    /**
     * HANYA Ketua Blok sebenar (tidak termasuk Penolong) — digunakan khusus untuk Serah Menyerah jawatan.
     */
    public function isExactKetuaBlokForBlock(?int $blockId): bool
    {
        if (! $blockId) {
            return false;
        }

        foreach ($this->activeRoleRows() as $row) {
            if ($row['block_id'] === (int) $blockId && $row['role_name'] === 'ketua blok') {
                return true;
            }
        }

        return false;
    }

    /**
     * Senarai ID blok di mana pengguna aktif sebagai Ketua Blok sebenar.
     *
     * @return array<int, int>
     */
    public function exactKetuaBlokBlockIds(): array
    {
        $ids = [];
        foreach ($this->activeRoleRows() as $row) {
            if ($row['role_name'] === 'ketua blok') {
                $ids[$row['block_id']] = $row['block_id'];
            }
        }

        return array_values($ids);
    }

    public function isExactKetuaBlok(): bool
    {
        return ! empty($this->exactKetuaBlokBlockIds());
    }

    /**
     * Semak sama ada pengguna memegang jawatan Bendahari bagi blok tertentu.
     */
    public function isBendahariForBlock(?int $blockId): bool
    {
        if (! $blockId) {
            return false;
        }

        foreach ($this->activeRoleRows() as $row) {
            if ($row['block_id'] === (int) $blockId && str_contains($row['role_name'], 'bendahari')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Senarai ID blok di mana pengguna aktif sebagai Bendahari.
     *
     * @return array<int, int>
     */
    public function bendahariBlockIds(): array
    {
        $ids = [];
        foreach ($this->activeRoleRows() as $row) {
            if (str_contains($row['role_name'], 'bendahari')) {
                $ids[$row['block_id']] = $row['block_id'];
            }
        }

        return array_values($ids);
    }

    public function isBendahari(): bool
    {
        return ! empty($this->bendahariBlockIds());
    }

    public function canManageFinanceForBlock(?int $blockId): bool
    {
        if (! $blockId) {
            return false;
        }

        return $this->isBendahariForBlock($blockId) || $this->canManageBlock($blockId);
    }

    /**
     * Ketua Blok dan Setiausaha semasa bagi blok tersebut boleh mengurus undian AJK.
     */
    public function canManageAjkElection(?int $blockId): bool
    {
        return $this->isKetuaBlokForBlock($blockId) || $this->isSetiausahaForBlock($blockId);
    }

    /**
     * Hanya penghuni semasa blok tersebut boleh mengundi dalam undian khas blok.
     */
    public function canVoteInBlock(?int $blockId): bool
    {
        if (! $blockId || $this->isSuperadmin()) {
            return false;
        }

        $unit = $this->currentOccupancy?->unit;

        return $unit !== null && (int) $unit->block_id === (int) $blockId;
    }

    /**
     * Hanya Superadmin dan Setiausaha blok boleh mengubah nama & no. telefon profil.
     */
    public function canEditIdentityOf(User $target): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        $targetBlockId = $target->currentOccupancy?->unit?->block_id;

        return $this->isSetiausahaForBlock($targetBlockId);
    }

    /**
     * Hanya Setiausaha bagi blok tersebut boleh memadam rekod ahli keluarga.
     */
    public function canDeleteFamilyMember(FamilyMember $member): bool
    {
        $blockId = $member->unit?->block_id ?? $member->user?->currentOccupancy?->unit?->block_id;

        return $this->isSetiausahaForBlock($blockId);
    }

    public function canManageBlock(int $blockId): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }
        if ($this->role === 'admin') {
            return Block::where('id', $blockId)->where('rkat_id', $this->rkat_id)->exists();
        }
        if ($this->role === 'manager') {
            return $this->managedBlocks()
                ->where('blocks.id', $blockId)
                ->where('blocks.rkat_id', $this->rkat_id)
                ->exists();
        }
        return false;
    }

    public function canManageRkat(int $rkatId): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }
        if ($this->role === 'admin') {
            return (int) $this->rkat_id === $rkatId;
        }
        return false;
    }

    public function currentUnit(): ?Unit
    {
        return $this->currentOccupancy?->unit;
    }

    public function isResident(): bool
    {
        return $this->currentOccupancy()->exists();
    }

    public function ownPhotoExpired(): bool
    {
        if (! $this->avatar_path || ! $this->avatar_updated_at) {
            return true;
        }
        return $this->avatar_updated_at->lt(now()->subMonths(6));
    }

    public function photoExpiresAt()
    {
        return $this->avatar_updated_at?->copy()->addMonths(6);
    }

    public function familyPhotosExpiredCount(): int
    {
        if ($this->memoFamilyExpiredCount !== null) {
            return $this->memoFamilyExpiredCount;
        }

        $cutoff = now()->subMonths(6);

        return $this->memoFamilyExpiredCount = $this->familyMembers()
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('photo_path')
                    ->orWhereNull('photo_updated_at')
                    ->orWhere('photo_updated_at', '<', $cutoff);
            })
            ->count();
    }

    public function needsPhotoRenewal(): bool
    {
        if ($this->ownPhotoExpired()) {
            return true;
        }

        return $this->familyPhotosExpiredCount() > 0;
    }

    /**
     * Cari akaun penghuni aktif lain yang berkongsi nombor telefon sama
     * (contoh: pengurus yang menetap di unit/RKAT lain).
     */
    public function linkedOtherResidentAccount(): ?self
    {
        if (! $this->phone_e164) {
            return null;
        }

        return self::with(['rkat', 'currentOccupancy.unit.block.rkat'])
            ->where('id', '!=', $this->id)
            ->where('is_active', true)
            ->where('phone_e164', $this->phone_e164)
            ->whereHas('currentOccupancy')
            ->first();
    }

    /**
     * Konteks penghuni bagi akaun semasa (sama ada unit sendiri atau akaun penghuni berpaut).
     *
     * @return array{user: self, unit: Unit, block: Block, rkat: ?Rkat, is_other_account: bool}|null
     */
    public function residentContext(): ?array
    {
        $ownOcc = $this->currentOccupancy()->with('unit.block.rkat')->first();
        if ($ownOcc?->unit && $ownOcc->unit->block) {
            return [
                'user' => $this,
                'unit' => $ownOcc->unit,
                'block' => $ownOcc->unit->block,
                'rkat' => $ownOcc->unit->block->rkat,
                'is_other_account' => false,
            ];
        }

        $linked = $this->linkedOtherResidentAccount();
        $linkedOcc = $linked?->currentOccupancy;
        if ($linked && $linkedOcc?->unit && $linkedOcc->unit->block) {
            return [
                'user' => $linked,
                'unit' => $linkedOcc->unit,
                'block' => $linkedOcc->unit->block,
                'rkat' => $linkedOcc->unit->block->rkat,
                'is_other_account' => true,
            ];
        }

        return null;
    }

    public function managedBlockIds(): array
    {
        if ($this->role === 'manager') {
            return $this->managedBlocks()
                ->where('blocks.rkat_id', $this->rkat_id)
                ->pluck('blocks.id')
                ->all();
        }
        if ($this->role === 'admin') {
            return Block::where('rkat_id', $this->rkat_id)->pluck('id')->all();
        }
        return [];
    }
}
