<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Unit extends Model
{
    protected $fillable = [
        'block_id',
        'floor',
        'door',
        'unit_code',
        'status',
    ];

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(UnitOccupancy::class)->latest('moved_in_at');
    }

    public function currentOccupancy(): HasOne
    {
        return $this->hasOne(UnitOccupancy::class)->where('is_current', true);
    }
}
