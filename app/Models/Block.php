<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Block extends Model
{
    protected $fillable = [
        'rkat_id',
        'code',
        'name',
        'total_floors',
        'doors_per_floor',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->orderBy('floor')->orderBy('door');
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'manager_blocks')->withTimestamps();
    }

    public function committeeAssignments(): HasMany
    {
        return $this->hasMany(CommitteeAssignment::class);
    }

    public function committeeRoles(): HasMany
    {
        return $this->hasMany(CommitteeRole::class)->orderBy('sort_order');
    }
}
