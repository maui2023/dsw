<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AjkElectionCandidate extends Model
{
    protected $fillable = [
        'ajk_election_id',
        'user_id',
        'sort_order',
    ];

    public function election(): BelongsTo
    {
        return $this->belongsTo(AjkElection::class, 'ajk_election_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(AjkElectionVote::class, 'candidate_id');
    }
}
