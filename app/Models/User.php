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
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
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

    public function isSetiausahaForBlock(?int $blockId): bool
    {
        if (! $blockId) {
            return false;
        }

        return $this->committeeAssignments()
            ->where('block_id', $blockId)
            ->whereHas('role', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', ['setiausaha']))
            ->exists();
    }

    public function isKetuaBlokForBlock(?int $blockId): bool
    {
        if (! $blockId) {
            return false;
        }

        return $this->committeeAssignments()
            ->where('block_id', $blockId)
            ->whereHas('role', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', ['ketua blok']))
            ->exists();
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
        return $this->familyMembers()
            ->get()
            ->filter(fn (FamilyMember $m) => $m->needsPhotoRenewal())
            ->count();
    }

    public function needsPhotoRenewal(): bool
    {
        if ($this->role !== 'member') {
            return false;
        }

        if ($this->ownPhotoExpired()) {
            return true;
        }

        return $this->familyPhotosExpiredCount() > 0;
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
