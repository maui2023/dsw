<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AjkElectionPosition extends Model
{
    protected $fillable = [
        'ajk_election_id',
        'name',
        'sort_order',
    ];

    public function election(): BelongsTo
    {
        return $this->belongsTo(AjkElection::class, 'ajk_election_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(AjkElectionVote::class, 'position_id');
    }
}
