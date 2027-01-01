<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PollController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $rkatId = $user->rkat_id;
        $unit = $user->currentOccupancy?->unit;

        $polls = Poll::when(! $user->isSuperadmin(), fn ($q) => $q->where('rkat_id', $rkatId))
            ->when($user->role === 'member' && $unit, function ($q) use ($unit) {
                $q->where(function ($sub) use ($unit) {
                    $sub->where('block_id', $unit->block_id)->orWhereNull('block_id');
                });
            })
            ->when($user->role === 'manager', function ($q) use ($user, $unit) {
                $allowedBlockIds = $user->managedBlockIds();
                if ($unit) {
                    $allowedBlockIds[] = $unit->block_id;
                }
                $allowedBlockIds = array_unique($allowedBlockIds);
                $q->where(function ($sub) use ($allowedBlockIds) {
                    $sub->whereIn('block_id', $allowedBlockIds)->orWhereNull('block_id');
                });
            })
            ->with(['options' => fn ($q) => $q->withCount('votes'), 'block', 'creator'])
            ->withCount('votes')
            ->latest()
            ->get();

        $userVotes = PollVote::where('user_id', $user->id)
            ->pluck('poll_option_id', 'poll_id');

        $userVotedOptions = PollVote::where('user_id', $user->id)
            ->get()
            ->groupBy('poll_id')
            ->map(fn ($items) => $items->pluck('poll_option_id')->all());

        $blocks = $user->isStaff()
            ? Block::where('rkat_id', $rkatId)
                ->when($user->role === 'manager', fn ($q) => $q->whereIn('id', $user->managedBlockIds()))
                ->orderBy('code')
                ->get()
            : collect();

        return view('polls.index', compact('polls', 'userVotedOptions', 'blocks', 'user'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['admin', 'manager'], true), 403, 'Superadmin hanya melihat analitik dan tidak mencipta undian.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'block_id' => ['nullable', 'integer', 'exists:blocks,id'],
            'scope_type' => ['required', 'in:all_block,committee_only,all_rkat'],
            'allow_multiple' => ['nullable', 'boolean'],
            'is_anonymous' => ['nullable', 'boolean'],
            'closes_at' => ['nullable', 'date'],
            'options' => ['required', 'array', 'min:2'],
            'options.*' => ['required', 'string', 'max:200'],
        ]);

        // Strict RLS: Manager cannot create RKAT-wide polls or polls for unassigned blocks
        if ($user->role === 'manager') {
            abort_if($validated['scope_type'] === 'all_rkat', 403, 'Pengurus blok tidak boleh mencipta undian keseluruhan RKAT.');
            abort_if(empty($validated['block_id']), 403, 'Sila pilih blok yang diamanahkan.');
        }

        if ($validated['block_id'] && ! $user->canManageBlock((int) $validated['block_id'])) {
            abort(403, 'Anda hanya boleh mencipta undian untuk blok yang ditugaskan dalam RKAT anda.');
        }

        $poll = Poll::create([
            'rkat_id' => $user->rkat_id,
            'block_id' => $validated['scope_type'] === 'all_rkat' ? null : $validated['block_id'],
            'created_by' => $user->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'scope_type' => $validated['scope_type'],
            'allow_multiple' => (bool) ($validated['allow_multiple'] ?? false),
            'is_anonymous' => (bool) ($validated['is_anonymous'] ?? true),
            'closes_at' => $validated['closes_at'] ?? null,
            'status' => 'open',
        ]);

        foreach (array_values(array_filter($validated['options'])) as $idx => $label) {
            PollOption::create([
                'poll_id' => $poll->id,
                'label' => trim($label),
                'sort_order' => $idx + 1,
            ]);
        }

        return back()->with('success', 'Undian baharu berjaya diterbitkan.');
    }

    public function vote(Request $request, Poll $poll): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isSuperadmin(), 403, 'Superadmin tidak mengundi.');
        abort_unless((int) $poll->rkat_id === (int) $user->rkat_id, 403);

        // Strict RLS: Block-scoped poll can only be voted by residents/managers of that block (or admin of same RKAT)
        if ($poll->block_id !== null && $user->role !== 'admin') {
            $unit = $user->currentOccupancy?->unit;
            $livesInBlock = $unit && (int) $unit->block_id === (int) $poll->block_id;
            $managesBlock = $user->canManageBlock($poll->block_id);
            abort_unless($livesInBlock || $managesBlock, 403, 'Undian ini terhad kepada penghuni blok berkenaan sahaja.');
        }

        if (! $poll->isOpen()) {
            return back()->withErrors(['poll' => 'Undian ini telah ditutup.']);
        }

        if ($poll->scope_type === 'committee_only' && ! $user->isStaff()) {
            $isCommittee = CommitteeAssignment::where('user_id', $user->id)
                ->where('is_active', true)
                ->when($poll->block_id, fn ($q) => $q->where('block_id', $poll->block_id))
                ->exists();

            if (! $isCommittee) {
                return back()->withErrors(['poll' => 'Undian ini terhad kepada AJK Blok sahaja.']);
            }
        }

        $alreadyVoted = PollVote::where('poll_id', $poll->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyVoted) {
            return back()->withErrors(['poll' => 'Anda telah mengundi dalam undian ini.']);
        }

        $validated = $request->validate([
            'option_ids' => ['required', 'array', 'min:1'],
            'option_ids.*' => ['integer', 'exists:poll_options,id'],
        ], [
            'option_ids.required' => 'Sila pilih sekurang-kurangnya satu pilihan.',
        ]);

        $optionIds = $poll->allow_multiple
            ? $validated['option_ids']
            : [$validated['option_ids'][0]];

        $unitId = $user->currentOccupancy?->unit_id;

        foreach ($optionIds as $optionId) {
            $validOption = $poll->options()->where('id', $optionId)->exists();
            if ($validOption) {
                PollVote::create([
                    'poll_id' => $poll->id,
                    'poll_option_id' => $optionId,
                    'user_id' => $user->id,
                    'unit_id' => $unitId,
                ]);
            }
        }

        return back()->with('success', 'Undian anda telah direkodkan. Terima kasih!');
    }

    public function close(Request $request, Poll $poll): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['admin', 'manager'], true), 403);
        abort_unless((int) $poll->rkat_id === (int) $user->rkat_id, 403);
        if ($poll->block_id === null) {
            abort_unless($user->role === 'admin', 403, 'Hanya Admin RKAT boleh menutup undian keseluruhan RKAT.');
        } elseif (! $user->canManageBlock($poll->block_id)) {
            abort(403);
        }

        $poll->update(['status' => 'closed']);

        return back()->with('success', 'Undian telah ditutup.');
    }
}
