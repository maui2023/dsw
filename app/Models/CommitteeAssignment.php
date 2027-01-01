<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeAssignment extends Model
{
    protected $fillable = [
        'block_id',
        'committee_role_id',
        'user_id',
        'started_at',
        'ended_at',
        'is_active',
        'change_reason',
        'reason_letter_path',
        'changed_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'ended_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(CommitteeRole::class, 'committee_role_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
