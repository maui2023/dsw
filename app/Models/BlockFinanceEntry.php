<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockFinanceEntry extends Model
{
    protected $fillable = [
        'rkat_id',
        'block_id',
        'type',
        'category',
        'title',
        'description',
        'amount',
        'entry_date',
        'payment_method',
        'reference_no',
        'receipt_path',
        'collection_payment_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'entry_date' => 'date',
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

    public function payment(): BelongsTo
    {
        return $this->belongsTo(BlockFeePayment::class, 'collection_payment_id');
    }

    public function isIn(): bool
    {
        return $this->type === 'in';
    }
}
