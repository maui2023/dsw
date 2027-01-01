<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitOccupancy extends Model
{
    protected $fillable = [
        'unit_id',
        'user_id',
        'moved_in_at',
        'moved_out_at',
        'tmr_date',
        'tkr_date',
        'is_current',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'moved_in_at' => 'datetime',
            'moved_out_at' => 'datetime',
            'tmr_date' => 'date',
            'tkr_date' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function isTkrExpired(): bool
    {
        return $this->tkr_date !== null && $this->tkr_date->lt(now()->startOfDay());
    }

    public function isTkrThisYear(): bool
    {
        return $this->tkr_date !== null && (int) $this->tkr_date->year === (int) now()->year;
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
