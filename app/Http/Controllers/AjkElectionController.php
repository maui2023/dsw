<?php

namespace App\Http\Controllers;

use App\Models\AjkElection;
use App\Models\AjkElectionCandidate;
use App\Models\AjkElectionPosition;
use App\Models\AjkElectionVote;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AjkElectionController extends Controller
{
    private function currentElection($user): ?AjkElection
    {
        return AjkElection::when(! $user->isSuperadmin(), fn ($q) => $q->where('rkat_id', $user->rkat_id))
            ->with(['block', 'positions', 'candidates.user.currentOccupancy.unit'])
            ->latest('year')
            ->latest('id')
            ->first();
    }

    private function canViewElection($user, AjkElection $election): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }
        if ((int) $election->rkat_id !== (int) $user->rkat_id) {
            return false;
        }
        if ($user->role === 'admin' || $user->canManageBlock($election->block_id)) {
            return true;
        }

        return $user->canVoteInBlock($election->block_id);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $election = $this->currentElection($user);

        if (! $election || ! $this->canViewElection($user, $election)) {
            return view('polls.index', [
                'user' => $user,
                'election' => null,
                'notEligible' => $election !== null,
                'canVote' => false,
                'canManage' => false,
                'canSeeResults' => false,
                'myVotes' => collect(),
                'votedPositionIds' => [],
                'nextPosition' => null,
                'totalPositions' => 0,
                'completedCount' => 0,
                'isCompleted' => false,
                'uniqueVoters' => 0,
                'resultsByPosition' => [],
            ]);
        }

        $canVote = $user->canVoteInBlock($election->block_id);
        $canManage = $user->canManageAjkElection($election->block_id);

        $positions = $election->positions;
        $totalPositions = $positions->count();

        $myVotes = AjkElectionVote::where('ajk_election_id', $election->id)
            ->where('voter_user_id', $user->id)
            ->with(['position', 'candidate.user.currentOccupancy.unit'])
            ->get()
            ->keyBy('position_id');

        $votedPositionIds = $myVotes->keys()->all();
        $nextPosition = $positions->first(fn ($p) => ! in_array($p->id, $votedPositionIds, true));
        $completedCount = count($votedPositionIds);
        $isCompleted = $totalPositions > 0 && $nextPosition === null;

        // Keputusan dipaparkan selepas selesai mengundi, apabila undian ditutup, atau kepada Ketua Blok/Setiausaha/Staff/Superadmin
        $canSeeResults = $isCompleted
            || ! $election->isOpen()
            || $canManage
            || $user->isSuperadmin()
            || $user->role === 'admin'
            || $user->canManageBlock($election->block_id);

        $uniqueVoters = $election->uniqueVotersCount();
        $resultsByPosition = [];

        if ($canSeeResults) {
            $voteCounts = AjkElectionVote::where('ajk_election_id', $election->id)
                ->selectRaw('position_id, candidate_id, COUNT(*) as total')
                ->groupBy('position_id', 'candidate_id')
                ->get()
                ->groupBy('position_id');

            $candidatesById = $election->candidates->keyBy('id');

            foreach ($positions as $pos) {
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
                        ];
                    })
                    ->filter()
                    ->sortByDesc('votes')
                    ->values()
                    ->all();

                $resultsByPosition[] = [
                    'position' => $pos,
                    'total_votes' => $posTotal,
                    'ranked' => $ranked,
                ];
            }
        }

        return view('polls.index', compact(
            'user',
            'election',
            'canVote',
            'canManage',
            'canSeeResults',
            'myVotes',
            'votedPositionIds',
            'nextPosition',
            'totalPositions',
            'completedCount',
            'isCompleted',
            'uniqueVoters',
            'resultsByPosition'
        ) + ['notEligible' => false]);
    }

    public function voteForm(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $election = $this->currentElection($user);

        if (! $election) {
            return redirect()->route('polls.index');
        }

        abort_unless($user->canVoteInBlock($election->block_id), 403, 'Undian ini khas untuk penghuni Blok J sahaja.');

        if (! $election->isOpen()) {
            return redirect()->route('polls.index')->withErrors([
                'election' => 'Undian ini telah ditutup.',
            ]);
        }

        $positions = $election->positions;
        $myVotes = AjkElectionVote::where('ajk_election_id', $election->id)
            ->where('voter_user_id', $user->id)
            ->with(['position', 'candidate.user.currentOccupancy.unit'])
            ->get();

        $votedPositionIds = $myVotes->pluck('position_id')->all();
        $chosenCandidateIds = $myVotes->pluck('candidate_id')->all();

        $currentPosition = $positions->first(fn ($p) => ! in_array($p->id, $votedPositionIds, true));
        if (! $currentPosition) {
            return redirect()->route('polls.index')->with('success', 'Tahniah! Anda telah selesai mengundi semua jawatan AJK 2027.');
        }

        $stepNumber = count($votedPositionIds) + 1;
        $totalPositions = $positions->count();
        $isLastStep = $stepNumber === $totalPositions;

        // Tapis keluar calon yang sudah dipilih oleh pengundi ini untuk jawatan sebelumnya
        $availableCandidates = $election->candidates
            ->filter(fn ($c) => $c->user && ! in_array($c->id, $chosenCandidateIds, true))
            ->values();

        // Susun pilihan terdahulu mengikut turutan jawatan
        $myVotesByPos = $myVotes->keyBy('position_id');
        $previousChoices = $positions
            ->filter(fn ($p) => $myVotesByPos->has($p->id))
            ->map(fn ($p) => $myVotesByPos->get($p->id))
            ->values();

        return view('polls.vote', compact(
            'user',
            'election',
            'currentPosition',
            'stepNumber',
            'totalPositions',
            'isLastStep',
            'availableCandidates',
            'previousChoices'
        ));
    }

    public function submitVote(Request $request): RedirectResponse
    {
        $user = $request->user();
        $election = $this->currentElection($user);

        abort_if(! $election, 404);
        abort_unless($user->canVoteInBlock($election->block_id), 403, 'Undian ini khas untuk penghuni Blok J sahaja.');

        if (! $election->isOpen()) {
            return redirect()->route('polls.index')->withErrors([
                'election' => 'Undian ini telah ditutup.',
            ]);
        }

        $validated = $request->validate([
            'position_id' => ['required', 'integer'],
            'candidate_id' => ['required', 'integer'],
        ], [
            'candidate_id.required' => 'Sila pilih seorang calon sebelum meneruskan.',
        ]);

        $position = $election->positions()->where('id', $validated['position_id'])->first();
        if (! $position) {
            return back()->withErrors(['candidate_id' => 'Jawatan tidak sah atau telah dibuang.']);
        }

        $candidate = $election->candidates()->where('id', $validated['candidate_id'])->with('user')->first();
        if (! $candidate || ! $candidate->user) {
            return back()->withErrors(['candidate_id' => 'Calon tidak sah atau telah dibuang.']);
        }

        $alreadyVotedPos = AjkElectionVote::where('ajk_election_id', $election->id)
            ->where('position_id', $position->id)
            ->where('voter_user_id', $user->id)
            ->exists();

        if ($alreadyVotedPos) {
            return redirect()->route('polls.vote');
        }

        $alreadyPickedCandidate = AjkElectionVote::where('ajk_election_id', $election->id)
            ->where('candidate_id', $candidate->id)
            ->where('voter_user_id', $user->id)
            ->exists();

        if ($alreadyPickedCandidate) {
            return back()->withErrors([
                'candidate_id' => 'Calon ini telah pun anda pilih untuk jawatan sebelumnya. Sila pilih calon lain.',
            ]);
        }

        DB::transaction(function () use ($election, $position, $candidate, $user) {
            AjkElectionVote::create([
                'ajk_election_id' => $election->id,
                'position_id' => $position->id,
                'candidate_id' => $candidate->id,
                'voter_user_id' => $user->id,
                'unit_id' => $user->currentOccupancy?->unit_id,
            ]);
        });

        $remainingCount = $election->positions()
            ->whereNotIn('id', function ($sub) use ($election, $user) {
                $sub->select('position_id')
                    ->from('ajk_election_votes')
                    ->where('ajk_election_id', $election->id)
                    ->where('voter_user_id', $user->id);
            })
            ->count();

        if ($remainingCount === 0) {
            return redirect()->route('polls.index')
                ->with('success', 'Terima kasih! Semua undian anda bagi AJK Blok J 2027 telah direkodkan.');
        }

        return redirect()->route('polls.vote')
            ->with('step_saved', "Pilihan untuk {$position->name} direkodkan. Sila undi jawatan seterusnya.");
    }

    public function manage(Request $request): View
    {
        $user = $request->user();
        $election = $this->currentElection($user);

        abort_if(! $election, 404);
        abort_unless(
            $user->canManageAjkElection($election->block_id),
            403,
            'Hanya Ketua Blok dan Setiausaha semasa sahaja boleh mengurus undian ini.'
        );

        $positions = $election->positions()->withCount('votes')->get();
        $candidates = $election->candidates()
            ->with(['user.currentOccupancy.unit'])
            ->withCount('votes')
            ->get();

        $existingCandidateUserIds = $candidates->pluck('user_id')->all();

        $eligibleUsers = User::where('is_active', true)
            ->whereHas('currentOccupancy.unit', fn ($q) => $q->where('block_id', $election->block_id))
            ->when(! empty($existingCandidateUserIds), fn ($q) => $q->whereNotIn('id', $existingCandidateUserIds))
            ->with('currentOccupancy.unit')
            ->get()
            ->sortBy(fn ($u) => $u->currentOccupancy?->unit?->unit_code ?? 'ZZZ')
            ->values();

        $uniqueVoters = $election->uniqueVotersCount();

        return view('polls.manage', compact(
            'user',
            'election',
            'positions',
            'candidates',
            'eligibleUsers',
            'uniqueVoters'
        ));
    }

    public function toggleStatus(Request $request): RedirectResponse
    {
        $user = $request->user();
        $election = $this->currentElection($user);

        abort_if(! $election, 404);
        abort_unless($user->canManageAjkElection($election->block_id), 403);

        $newStatus = $election->isOpen() ? 'closed' : 'open';
        $election->update(['status' => $newStatus]);

        return back()->with('success', $newStatus === 'open'
            ? 'Undian kini DIBUKA kepada penghuni Blok J.'
            : 'Undian kini DITUTUP.');
    }

    public function addCandidate(Request $request): RedirectResponse
    {
        $user = $request->user();
        $election = $this->currentElection($user);

        abort_if(! $election, 404);
        abort_unless($user->canManageAjkElection($election->block_id), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $targetUser = User::where('id', $validated['user_id'])
            ->where('is_active', true)
            ->whereHas('currentOccupancy.unit', fn ($q) => $q->where('block_id', $election->block_id))
            ->first();

        if (! $targetUser) {
            return back()->withErrors(['user_id' => 'Penghuni yang dipilih bukan penghuni aktif Blok J.']);
        }

        if ($election->candidates()->where('user_id', $targetUser->id)->exists()) {
            return back()->withErrors(['user_id' => 'Penghuni ini sudah berada dalam senarai calon.']);
        }

        $nextOrder = ((int) $election->candidates()->max('sort_order')) + 1;
        AjkElectionCandidate::create([
            'ajk_election_id' => $election->id,
            'user_id' => $targetUser->id,
            'sort_order' => $nextOrder,
        ]);

        return back()->with('success', "{$targetUser->name} berjaya ditambah ke senarai calon.");
    }

    public function removeCandidate(Request $request, AjkElectionCandidate $candidate): RedirectResponse
    {
        $user = $request->user();
        $election = $candidate->election;

        abort_unless($user->canManageAjkElection($election->block_id), 403);

        $name = $candidate->user?->name ?? 'Calon';
        $candidate->delete();

        return back()->with('success', "{$name} telah dibuang daripada senarai calon.");
    }

    public function addPosition(Request $request): RedirectResponse
    {
        $user = $request->user();
        $election = $this->currentElection($user);

        abort_if(! $election, 404);
        abort_unless($user->canManageAjkElection($election->block_id), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ], [
            'name.required' => 'Sila masukkan nama jawatan.',
        ]);

        $upperName = mb_strtoupper(trim($validated['name']), 'UTF-8');
        $nextOrder = ((int) $election->positions()->max('sort_order')) + 1;

        AjkElectionPosition::create([
            'ajk_election_id' => $election->id,
            'name' => $upperName,
            'sort_order' => $nextOrder,
        ]);

        return back()->with('success', "Jawatan '{$upperName}' berjaya ditambah.");
    }

    public function removePosition(Request $request, AjkElectionPosition $position): RedirectResponse
    {
        $user = $request->user();
        $election = $position->election;

        abort_unless($user->canManageAjkElection($election->block_id), 403);

        $name = $position->name;
        $position->delete();

        return back()->with('success', "Jawatan '{$name}' telah dibuang.");
    }

    public function movePosition(Request $request, AjkElectionPosition $position): RedirectResponse
    {
        $user = $request->user();
        $election = $position->election;

        abort_unless($user->canManageAjkElection($election->block_id), 403);

        $direction = $request->input('direction');
        abort_unless(in_array($direction, ['up', 'down'], true), 422);

        $positions = $election->positions()->get()->values();
        $idx = $positions->search(fn ($p) => $p->id === $position->id);

        if ($idx !== false) {
            $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
            if (isset($positions[$swapIdx])) {
                $tmp = $positions[$idx];
                $positions[$idx] = $positions[$swapIdx];
                $positions[$swapIdx] = $tmp;

                DB::transaction(function () use ($positions) {
                    foreach ($positions as $i => $p) {
                        $p->update(['sort_order' => $i + 1]);
                    }
                });
            }
        }

        return back();
    }
}
