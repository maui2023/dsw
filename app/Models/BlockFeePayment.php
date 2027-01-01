<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BlockFeePayment extends Model
{
    protected $fillable = [
        'collection_id',
        'unit_id',
        'user_id',
        'amount_paid',
        'payment_method',
        'paid_at',
        'receipt_path',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_paid' => 'decimal:2',
            'paid_at' => 'date',
        ];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(BlockFeeCollection::class, 'collection_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function ledgerEntry(): HasOne
    {
        return $this->hasOne(BlockFinanceEntry::class, 'collection_payment_id');
    }
}
