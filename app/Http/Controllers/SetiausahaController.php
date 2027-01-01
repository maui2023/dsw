<?php

namespace App\Http\Controllers;

use App\Models\AjkElection;
use App\Models\AjkElectionPosition;
use App\Models\AjkElectionVote;
use App\Models\Block;
use App\Models\User;
use App\Services\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SetiausahaController extends Controller
{
    private function accessibleBlocks(User $user): Collection
    {
        if ($user->isSuperadmin()) {
            return Block::with('rkat')->orderBy('rkat_id')->orderBy('code')->get();
        }

        $ids = array_unique(array_merge(
            $user->setiausahaBlockIds(),
            $user->managedBlockIds()
        ));

        if (empty($ids)) {
            return collect();
        }

        return Block::with('rkat')
            ->whereIn('id', $ids)
            ->orderBy('code')
            ->get();
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $blocks = $this->accessibleBlocks($user);

        abort_if($blocks->isEmpty(), 403, 'Modul Setiausaha hanya dibuka untuk Setiausaha / Penolong Setiausaha blok dan pihak pengurusan.');

        $selectedBlockId = $request->filled('block_id') ? (int) $request->input('block_id') : $blocks->first()->id;
        $block = $blocks->firstWhere('id', $selectedBlockId);
        abort_if(! $block, 403, 'Anda tidak mempunyai akses kepada blok ini.');

        $tab = $request->input('tab') === 'undian' ? 'undian' : 'penghuni';
        $search = trim((string) $request->input('q', ''));
        $filter = (string) $request->input('filter', 'all');

        $residents = User::whereHas('currentOccupancy.unit', fn ($q) => $q->where('block_id', $block->id))
            ->with([
                'currentOccupancy.unit',
                'committeeAssignments' => fn ($q) => $q->where('block_id', $block->id)->with('role'),
            ])
            ->withCount('familyMembers')
            ->when($filter === 'missing_dates', function ($q) {
                $q->whereHas('currentOccupancy', fn ($oq) => $oq->where(function ($sub) {
                    $sub->whereNull('tmr_date')->orWhereNull('tkr_date');
                }));
            })
            ->when($filter === 'no_photo', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('avatar_path')
                        ->orWhereNull('avatar_updated_at')
                        ->orWhere('avatar_updated_at', '<', now()->subMonths(6));
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('military_ic_no', 'like', "%{$search}%")
                        ->orWhere('phone_e164', 'like', "%{$search}%")
                        ->orWhereHas('currentOccupancy.unit', fn ($uq) => $uq->where('unit_code', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(24, ['*'], 'res_page')
            ->withQueryString();

        $elections = AjkElection::where('block_id', $block->id)
            ->withCount(['positions', 'candidates'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get();

        $electionIds = $elections->pluck('id')->all();
        $votersByElection = ! empty($electionIds)
            ? AjkElectionVote::whereIn('ajk_election_id', $electionIds)
                ->selectRaw('ajk_election_id, COUNT(DISTINCT voter_user_id) as total')
                ->groupBy('ajk_election_id')
                ->pluck('total', 'ajk_election_id')
            : collect();

        $totalResidents = User::whereHas('currentOccupancy.unit', fn ($q) => $q->where('block_id', $block->id))->count();
        $missingDatesCount = User::whereHas('currentOccupancy', fn ($q) => $q->whereHas('unit', fn ($uq) => $uq->where('block_id', $block->id))
            ->where(fn ($sub) => $sub->whereNull('tmr_date')->orWhereNull('tkr_date')))->count();
        $noPhotoCount = User::whereHas('currentOccupancy.unit', fn ($q) => $q->where('block_id', $block->id))
            ->where(fn ($sub) => $sub->whereNull('avatar_path')
                ->orWhereNull('avatar_updated_at')
                ->orWhere('avatar_updated_at', '<', now()->subMonths(6)))->count();

        $stats = [
            'total_residents' => $totalResidents,
            'missing_dates' => $missingDatesCount,
            'no_photo' => $noPhotoCount,
            'total_elections' => $elections->count(),
            'open_elections' => $elections->filter(fn ($e) => $e->isOpen())->count(),
        ];

        return view('setiausaha.index', compact(
            'user',
            'blocks',
            'block',
            'tab',
            'search',
            'filter',
            'residents',
            'elections',
            'votersByElection',
            'stats'
        ));
    }

    public function updateResident(Request $request, User $resident): RedirectResponse
    {
        $user = $request->user();
        $resident->loadMissing('currentOccupancy.unit.block');
        $occ = $resident->currentOccupancy;
        $block = $occ?->unit?->block;

        abort_if(! $block, 404, 'Penghuni ini tiada unit aktif.');
        abort_unless(
            $user->isSetiausahaForBlock($block->id) || $user->canManageBlock($block->id),
            403,
            'Hanya Setiausaha / Penolong Setiausaha blok ini boleh mengemas kini data penghuni.'
        );

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'rank_grade' => ['nullable', 'string', 'max:64'],
            'military_ic_no' => ['nullable', 'string', 'max:64'],
            'phone' => ['required', 'string', 'max:32'],
            'tmr_date' => ['nullable', 'date', 'after:1950-01-01'],
            'tkr_date' => ['nullable', 'date', 'after:1950-01-01'],
        ];
        if ($request->filled('tmr_date')) {
            $rules['tkr_date'][] = 'after_or_equal:tmr_date';
        }

        $validated = $request->validate($rules, [
            'tkr_date.after_or_equal' => 'TKR mestilah sama atau selepas TMR.',
        ]);

        $phoneE164 = PhoneNormalizer::toE164($validated['phone']);
        if (! $phoneE164) {
            return back()->withErrors(['phone' => 'Format nombor telefon tidak sah.']);
        }

        DB::transaction(function () use ($resident, $occ, $validated, $phoneE164) {
            $resident->update([
                'name' => mb_strtoupper(trim($validated['name']), 'UTF-8'),
                'rank_grade' => ! empty($validated['rank_grade']) ? mb_strtoupper(trim($validated['rank_grade']), 'UTF-8') : null,
                'military_ic_no' => ! empty($validated['military_ic_no']) ? mb_strtoupper(trim($validated['military_ic_no']), 'UTF-8') : null,
                'phone_e164' => $phoneE164,
            ]);

            $occ->update([
                'tmr_date' => $validated['tmr_date'] ?? null,
                'tkr_date' => $validated['tkr_date'] ?? null,
            ]);
        });

        return back()->with('success', "Data penghuni {$resident->name} ({$occ->unit->unit_code}) berjaya dikemas kini.");
    }

    public function storeElection(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'block_id' => ['required', 'integer', 'exists:blocks,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'year' => ['required', 'integer', 'min:2025', 'max:2100'],
            'status' => ['required', 'in:open,closed'],
            'seed_default_positions' => ['nullable', 'boolean'],
        ]);

        $block = Block::findOrFail($validated['block_id']);
        abort_unless(
            $user->isSetiausahaForBlock($block->id) || $user->canManageAjkElection($block->id) || $user->canManageBlock($block->id),
            403,
            'Hanya Setiausaha / Penolong Setiausaha atau pengurusan blok boleh mencipta undian baharu.'
        );

        $election = DB::transaction(function () use ($block, $user, $validated, $request) {
            $election = AjkElection::create([
                'rkat_id' => $block->rkat_id,
                'block_id' => $block->id,
                'title' => mb_strtoupper(trim($validated['title']), 'UTF-8'),
                'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
                'year' => (int) $validated['year'],
                'status' => $validated['status'],
                'created_by' => $user->id,
            ]);

            if ($request->boolean('seed_default_positions', true)) {
                $defaultPositions = [
                    'KETUA BLOK',
                    'PENOLONG KETUA BLOK',
                    'SETIAUSAHA',
                    'PENOLONG SETIAUSAHA',
                    'BENDAHARI',
                    'PENOLONG BENDAHARI',
                    'AJK KESELAMATAN BLOK',
                    'PENOLONG AJK KESELAMATAN',
                    'AJK HARTA BENDA',
                    'PENOLONG AJK HARTA BENDA',
                    'AJK KEBERSIHAN',
                    'PENOLONG AJK KEBERSIHAN',
                    'AJK AGAMA',
                ];

                foreach ($defaultPositions as $idx => $name) {
                    AjkElectionPosition::create([
                        'ajk_election_id' => $election->id,
                        'name' => $name,
                        'sort_order' => $idx + 1,
                    ]);
                }
            }

            return $election;
        });

        return redirect()->route('polls.manage', $election)
            ->with('success', "Sesi undian '{$election->title}' berjaya dicipta. Sila semak senarai jawatan dan tambah calon.");
    }
}
