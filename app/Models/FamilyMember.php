<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyMember extends Model
{
    protected $fillable = [
        'user_id',
        'unit_id',
        'name',
        'relationship',
        'date_of_birth',
        'age',
        'ic_number',
        'occupation',
        'phone_e164',
        'notes',
        'photo_path',
        'photo_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'photo_updated_at' => 'datetime',
        ];
    }

    /**
     * Auto-kira umur berdasarkan tarikh lahir; jika tiada, guna nilai umur lama.
     */
    public function calculatedAge(): ?int
    {
        if ($this->date_of_birth) {
            return $this->date_of_birth->age;
        }

        return $this->age;
    }

    public function needsPhotoRenewal(): bool
    {
        if (! $this->photo_path || ! $this->photo_updated_at) {
            return true;
        }
        return $this->photo_updated_at->lt(now()->subMonths(6));
    }

    public function photoExpiresAt()
    {
        return $this->photo_updated_at?->copy()->addMonths(6);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
