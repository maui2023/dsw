<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommitteeRole extends Model
{
    protected $fillable = [
        'rkat_id',
        'block_id',
        'name',
        'sort_order',
    ];

    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CommitteeAssignment::class);
    }
}
