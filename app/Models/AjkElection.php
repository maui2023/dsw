<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AjkElection extends Model
{
    protected $fillable = [
        'rkat_id',
        'block_id',
        'title',
        'description',
        'year',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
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

    public function positions(): HasMany
    {
        return $this->hasMany(AjkElectionPosition::class)->orderBy('sort_order')->orderBy('id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(AjkElectionCandidate::class)->orderBy('sort_order')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(AjkElectionVote::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function uniqueVotersCount(): int
    {
        return (int) $this->votes()->distinct('voter_user_id')->count('voter_user_id');
    }
}
