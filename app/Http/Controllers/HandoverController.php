<?php

namespace App\Http\Controllers;

use App\Models\AjkElection;
use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\CommitteeRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HandoverController extends Controller
{
    private function normalizeRoleKey(string $name): string
    {
        $n = mb_strtolower(trim($name), 'UTF-8');
        $n = preg_replace('/\s+/', ' ', $n);
        $n = preg_replace('/^pen\.?\s+/', 'penolong ', $n);

        return $n;
    }

    private function findMatchingRole(Block $block, string $positionName, int $sortOrder): CommitteeRole
    {
        $targetKey = $this->normalizeRoleKey($positionName);

        $existing = CommitteeRole::where('rkat_id', $block->rkat_id)
            ->where(fn ($q) => $q->where('block_id', $block->id)->orWhereNull('block_id'))
            ->get()
            ->first(function (CommitteeRole $r) use ($targetKey) {
                $rKey = $this->normalizeRoleKey($r->name);
                if ($rKey === $targetKey) {
                    return true;
                }
                // Padanan fleksibel cth: "ajk keselamatan" <-> "ajk keselamatan blok"
                return ($targetKey === 'ajk keselamatan' && $rKey === 'ajk keselamatan blok')
                    || ($targetKey === 'ajk keselamatan blok' && $rKey === 'ajk keselamatan');
            });

        if ($existing) {
            return $existing;
        }

        // Tukar ke Title Case kemas untuk rekod CommitteeRole baharu
        $prettyName = mb_convert_case(mb_strtolower(trim($positionName), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        $prettyName = str_replace('Ajk', 'AJK', $prettyName);

        return CommitteeRole::create([
            'rkat_id' => $block->rkat_id,
            'block_id' => $block->id,
            'name' => $prettyName,
            'sort_order' => $sortOrder,
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $blockIds = $user->exactKetuaBlokBlockIds();

        abort_if(empty($blockIds), 403, 'Hanya Ketua Blok semasa sahaja mempunyai akses kepada fungsi Serah Menyerah Jawatan.');

        $blocks = Block::with('rkat')->whereIn('id', $blockIds)->orderBy('code')->get();
        $selectedBlockId = $request->filled('block_id') ? (int) $request->input('block_id') : $blocks->first()->id;
        $block = $blocks->firstWhere('id', $selectedBlockId);
        abort_if(! $block, 403);

        $currentAssignments = CommitteeAssignment::where('block_id', $block->id)
            ->where('is_active', true)
            ->with(['role', 'user.currentOccupancy.unit'])
            ->get()
            ->sortBy(fn ($a) => $a->role?->sort_order ?? 999)
            ->values();

        $elections = AjkElection::where('block_id', $block->id)
            ->with('handedOverBy')
            ->withCount(['positions', 'candidates'])
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get();

        $selectedElectionId = $request->filled('election_id') ? (int) $request->input('election_id') : null;
        $selectedElection = $selectedElectionId
            ? $elections->firstWhere('id', $selectedElectionId)
            : $elections->first(fn ($e) => ! $e->isHandedOver()) ?? $elections->first();

        $previewRows = [];
        $winnerCount = 0;
        if ($selectedElection) {
            $results = $selectedElection->buildResultsByPosition();
            foreach ($results as $row) {
                $posName = $row['position']->name;
                $targetKey = $this->normalizeRoleKey($posName);
                $currentHolder = $currentAssignments->first(function (CommitteeAssignment $a) use ($targetKey) {
                    $rKey = $this->normalizeRoleKey($a->role?->name ?? '');
                    return $rKey === $targetKey
                        || ($targetKey === 'ajk keselamatan' && $rKey === 'ajk keselamatan blok')
                        || ($targetKey === 'ajk keselamatan blok' && $rKey === 'ajk keselamatan');
                });

                if ($row['winner']) {
                    $winnerCount++;
                }

                $previewRows[] = [
                    'position' => $row['position'],
                    'current' => $currentHolder,
                    'winner' => $row['winner'],
                    'winner_raw_rank' => $row['winner_raw_rank'],
                    'is_shifted' => $row['is_shifted'],
                    'total_votes' => $row['total_votes'],
                ];
            }
        }

        $uniqueVoters = $selectedElection?->uniqueVotersCount() ?? 0;

        return view('handover.index', compact(
            'user',
            'blocks',
            'block',
            'currentAssignments',
            'elections',
            'selectedElection',
            'previewRows',
            'winnerCount',
            'uniqueVoters'
        ));
    }

    public function execute(Request $request, AjkElection $election): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->isExactKetuaBlokForBlock($election->block_id),
            403,
            'Hanya Ketua Blok semasa sahaja boleh melaksanakan serah menyerah jawatan.'
        );

        if ($election->isOpen()) {
            return back()->withErrors([
                'handover' => 'Undian masih DIBUKA. Sila tutup sesi undian terlebih dahulu sebelum melaksanakan serah menyerah.',
            ]);
        }

        if ($election->isHandedOver()) {
            return back()->withErrors([
                'handover' => 'Serah menyerah bagi sesi undian ini telah pun dilaksanakan sebelum ini.',
            ]);
        }

        $validated = $request->validate([
            'confirm_handover' => ['accepted'],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'confirm_handover.accepted' => 'Sila tandakan kotak pengesahan serah menyerah sebelum meneruskan.',
        ]);

        $block = $election->block;
        $results = $election->buildResultsByPosition();
        $winners = array_filter($results, fn ($r) => $r['winner'] !== null);

        if (empty($winners)) {
            return back()->withErrors([
                'handover' => 'Tiada pemenang undian direkodkan lagi. Serah menyerah tidak boleh dilaksanakan.',
            ]);
        }

        $notes = ! empty($validated['handover_notes']) ? trim($validated['handover_notes']) : null;
        $transferredCount = 0;

        DB::transaction(function () use ($block, $election, $user, $results, $notes, &$transferredCount) {
            // 1. Tamatkan semua jawatan AJK lama dalam blok ini secara automatik
            CommitteeAssignment::where('block_id', $block->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'ended_at' => now()->toDateString(),
                    'change_reason' => "Serah menyerah tugas oleh Ketua Blok ({$election->title})" . ($notes ? " — {$notes}" : ''),
                    'changed_by' => $user->id,
                ]);

            // 2. Lantik semua pemenang unik (1 calon = 1 jawatan) secara automatik
            foreach ($results as $idx => $row) {
                $winner = $row['winner'];
                if (! $winner || ! $winner['user']) {
                    continue;
                }

                $role = $this->findMatchingRole($block, $row['position']->name, $idx + 1);

                CommitteeAssignment::create([
                    'block_id' => $block->id,
                    'committee_role_id' => $role->id,
                    'user_id' => $winner['user']->id,
                    'started_at' => now()->toDateString(),
                    'is_active' => true,
                    'change_reason' => "Dilantik secara automatik melalui serah menyerah {$election->title}" . ($row['is_shifted'] ? " (anjakan ke-{$row['winner_raw_rank']})" : ''),
                    'changed_by' => $user->id,
                ]);

                $transferredCount++;
            }

            // 3. Rekod masa & pelaksana serah menyerah pada sesi undian
            $election->update([
                'handed_over_at' => now(),
                'handed_over_by' => $user->id,
                'handover_notes' => $notes,
            ]);
        });

        return redirect()->route('dashboard')->with(
            'success',
            "Serah menyerah berjaya! {$transferredCount} jawatan AJK {$block->name} telah dipindah milik secara automatik kepada pemenang {$election->title}."
        );
    }
}
