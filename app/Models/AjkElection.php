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
        'handed_over_at',
        'handed_over_by',
        'handover_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'handed_over_at' => 'datetime',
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

    public function handedOverBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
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

    public function isHandedOver(): bool
    {
        return $this->handed_over_at !== null;
    }

    public function uniqueVotersCount(): int
    {
        return (int) $this->votes()->distinct('voter_user_id')->count('voter_user_id');
    }

    /**
     * Kira keputusan mengikut turutan jawatan dengan logik pemenang unik (1 calon = 1 jawatan).
     * Satu sumber kebenaran untuk paparan keputusan & serah menyerah automatik Ketua Blok.
     */
    public function buildResultsByPosition(): array
    {
        $this->loadMissing(['positions', 'candidates.user.currentOccupancy.unit']);

        $voteCounts = AjkElectionVote::where('ajk_election_id', $this->id)
            ->selectRaw('position_id, candidate_id, COUNT(*) as total')
            ->groupBy('position_id', 'candidate_id')
            ->get()
            ->groupBy('position_id');

        $candidatesById = $this->candidates->keyBy('id');
        $assignedWinners = []; // candidate_id => position name already won
        $resultsByPosition = [];

        foreach ($this->positions as $pos) {
            $rows = $voteCounts->get($pos->id, collect());
            $posTotal = (int) $rows->sum('total');

            $ranked = $rows
                ->map(function ($r) use ($candidatesById, $posTotal) {
                    $cand = $candidatesById->get($r->candidate_id);
                    if (! $cand || ! $cand->user) {
                        return null;
                    }
                    $cnt = (int) $r->total;

                    return [
                        'candidate' => $cand,
                        'user' => $cand->user,
                        'votes' => $cnt,
                        'pct' => $posTotal > 0 ? round(($cnt / $posTotal) * 100, 1) : 0,
                        'raw_rank' => 0,
                        'is_winner' => false,
                        'is_skipped' => false,
                        'won_position_name' => null,
                    ];
                })
                ->filter()
                ->sort(function ($a, $b) {
                    if ($b['votes'] !== $a['votes']) {
                        return $b['votes'] <=> $a['votes'];
                    }
                    if ($a['candidate']->sort_order !== $b['candidate']->sort_order) {
                        return $a['candidate']->sort_order <=> $b['candidate']->sort_order;
                    }

                    return $a['candidate']->id <=> $b['candidate']->id;
                })
                ->values()
                ->all();

            $winner = null;
            $winnerIndex = null;
            $skippedAboveCount = 0;

            foreach ($ranked as $idx => &$entry) {
                $entry['raw_rank'] = $idx + 1;
                $candId = $entry['candidate']->id;

                if ($winner === null && $entry['votes'] > 0) {
                    if (isset($assignedWinners[$candId])) {
                        $entry['is_skipped'] = true;
                        $entry['won_position_name'] = $assignedWinners[$candId];
                        $skippedAboveCount++;
                    } else {
                        $entry['is_winner'] = true;
                        $assignedWinners[$candId] = $pos->name;
                        $winner = $entry;
                        $winnerIndex = $idx;
                    }
                } elseif (isset($assignedWinners[$candId])) {
                    $entry['is_skipped'] = true;
                    $entry['won_position_name'] = $assignedWinners[$candId];
                }
            }
            unset($entry);

            $resultsByPosition[] = [
                'position' => $pos,
                'total_votes' => $posTotal,
                'ranked' => $ranked,
                'winner' => $winner,
                'winner_raw_rank' => $winner ? $winner['raw_rank'] : null,
                'winner_index' => $winnerIndex,
                'is_shifted' => $skippedAboveCount > 0,
                'skipped_above_count' => $skippedAboveCount,
            ];
        }

        return $resultsByPosition;
    }
}
