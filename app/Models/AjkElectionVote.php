<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AjkElectionVote extends Model
{
    protected $fillable = [
        'ajk_election_id',
        'position_id',
        'candidate_id',
        'voter_user_id',
        'unit_id',
    ];

    public function election(): BelongsTo
    {
        return $this->belongsTo(AjkElection::class, 'ajk_election_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(AjkElectionPosition::class, 'position_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(AjkElectionCandidate::class, 'candidate_id');
    }

    public function voter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voter_user_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
