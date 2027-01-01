<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlockFeeCollection extends Model
{
    protected $fillable = [
        'rkat_id',
        'block_id',
        'title',
        'amount_per_unit',
        'due_date',
        'notes',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_per_unit' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function rkat(): BelongsTo
    {
        return $this->belongsTo(Rkat::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BlockFeePayment::class, 'collection_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
