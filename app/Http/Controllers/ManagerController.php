<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\CommitteeRole;
use App\Models\Unit;
use App\Models\UnitOccupancy;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManagerController extends Controller
{
    private function managedBlocksFor(User $user)
    {
        if ($user->isSuperadmin()) {
            return Block::with('rkat')->orderBy('rkat_id')->orderBy('code')->get();
        }

        return Block::where('rkat_id', $user->rkat_id)
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('id', $user->managedBlockIds()))
            ->with('rkat')
            ->orderBy('code')
            ->get();
    }

    public function houses(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isStaff(), 403);

        $blocks = $this->managedBlocksFor($user);
        $blockIds = $blocks->pluck('id')->all();

        $selectedBlockId = $request->filled('block_id') ? (int) $request->input('block_id') : null;
        if ($selectedBlockId && ! in_array($selectedBlockId, $blockIds, true)) {
            abort(403, 'Anda tidak mempunyai akses kepada blok ini.');
        }

        $scopedBlockIds = $selectedBlockId ? [$selectedBlockId] : $blockIds;
        $currentYear = (int) now()->year;
        $today = now()->toDateString();

        // Kiraan KPI ringkasan rumah (mengikut blok dipilih/diurus)
        $allUnitsCount = ! empty($scopedBlockIds) ? Unit::whereIn('block_id', $scopedBlockIds)->count() : 0;
        $occupiedCount = ! empty($scopedBlockIds) ? Unit::whereIn('block_id', $scopedBlockIds)->where('status', 'occupied')->count() : 0;
        $vacantCount = ! empty($scopedBlockIds) ? Unit::whereIn('block_id', $scopedBlockIds)->where('status', 'vacant')->count() : 0;

        $baseOcc = fn () => UnitOccupancy::where('is_current', true)
            ->whereHas('unit', fn ($q) => $q->whereIn('block_id', $scopedBlockIds));

        $tkrThisYearCount = ! empty($scopedBlockIds)
            ? $baseOcc()->whereYear('tkr_date', $currentYear)->count()
            : 0;

        $tkrExpiredCount = ! empty($scopedBlockIds)
            ? $baseOcc()->whereNotNull('tkr_date')->whereDate('tkr_date', '<', $today)->count()
            : 0;

        $missingDatesCount = ! empty($scopedBlockIds)
            ? $baseOcc()->where(function ($q) {
                $q->whereNull('tmr_date')->orWhereNull('tkr_date');
            })->count()
            : 0;

        $filter = (string) $request->input('filter', 'all');
        $search = trim((string) $request->input('q', ''));

        $unitsQuery = Unit::whereIn('block_id', $scopedBlockIds)
            ->with(['block', 'currentOccupancy.user'])
            ->when($filter === 'occupied', fn ($q) => $q->where('status', 'occupied'))
            ->when($filter === 'vacant', fn ($q) => $q->where('status', 'vacant'))
            ->when($filter === 'tkr_this_year', function ($q) use ($currentYear) {
                $q->whereHas('currentOccupancy', fn ($oq) => $oq->whereYear('tkr_date', $currentYear));
            })
            ->when($filter === 'tkr_expired', function ($q) use ($today) {
                $q->whereHas('currentOccupancy', fn ($oq) => $oq->whereNotNull('tkr_date')->whereDate('tkr_date', '<', $today));
            })
            ->when($filter === 'missing_dates', function ($q) {
                $q->where('status', 'occupied')
                    ->whereHas('currentOccupancy', fn ($oq) => $oq->where(function ($sub) {
                        $sub->whereNull('tmr_date')->orWhereNull('tkr_date');
                    }));
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('unit_code', 'like', "%{$search}%")
                        ->orWhereHas('currentOccupancy.user', function ($uq) use ($search) {
                            $uq->where('name', 'like', "%{$search}%")
                                ->orWhere('military_ic_no', 'like', "%{$search}%")
                                ->orWhere('phone_e164', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('block_id')
            ->orderBy('floor')
            ->orderBy('door');

        $units = $unitsQuery->paginate(24)->withQueryString();
        $activeBlockForImport = $selectedBlockId
            ? $blocks->firstWhere('id', $selectedBlockId)
            : ($blocks->count() === 1 ? $blocks->first() : null);

        $stats = [
            'current_year' => $currentYear,
            'total' => $allUnitsCount,
            'occupied' => $occupiedCount,
            'vacant' => $vacantCount,
            'tkr_this_year' => $tkrThisYearCount,
            'tkr_expired' => $tkrExpiredCount,
            'missing_dates' => $missingDatesCount,
        ];

        return view('manager.houses', compact(
            'user',
            'blocks',
            'selectedBlockId',
            'activeBlockForImport',
            'units',
            'filter',
            'search',
            'stats'
        ));
    }

    public function updateUnitDates(Request $request, Unit $unit): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($unit->block_id), 403);

        $occupancy = $unit->currentOccupancy;
        if (! $occupancy) {
            return back()->withErrors(['tmr_date' => 'Unit ini tiada penghuni semasa.']);
        }

        $rules = [
            'tmr_date' => ['nullable', 'date', 'after:1950-01-01', 'before_or_equal:' . now()->addYears(10)->toDateString()],
            'tkr_date' => ['nullable', 'date', 'after:1950-01-01', 'before_or_equal:' . now()->addYears(20)->toDateString()],
        ];
        if ($request->filled('tmr_date')) {
            $rules['tkr_date'][] = 'after_or_equal:tmr_date';
        }

        $validated = $request->validate($rules, [
            'tkr_date.after_or_equal' => 'TKR mestilah sama atau selepas TMR.',
        ]);

        $occupancy->update([
            'tmr_date' => $validated['tmr_date'] ?? null,
            'tkr_date' => $validated['tkr_date'] ?? null,
        ]);

        return back()->with('success', "TMR & TKR bagi unit {$unit->unit_code} berjaya dikemas kini.");
    }

    public function residents(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isStaff(), 403);

        $blocks = $this->managedBlocksFor($user);
        $blockIds = $blocks->pluck('id')->all();

        $selectedBlockId = $request->filled('block_id') ? (int) $request->input('block_id') : null;
        if ($selectedBlockId && ! in_array($selectedBlockId, $blockIds, true)) {
            abort(403, 'Anda tidak mempunyai akses kepada blok ini.');
        }

        $scopedBlockIds = $selectedBlockId ? [$selectedBlockId] : $blockIds;
        $filter = (string) $request->input('filter', 'all');
        $search = trim((string) $request->input('q', ''));

        $residentsQuery = User::whereHas('currentOccupancy.unit', fn ($q) => $q->whereIn('block_id', $scopedBlockIds))
            ->with([
                'currentOccupancy.unit.block',
                'committeeAssignments' => fn ($q) => $q->whereIn('block_id', $scopedBlockIds)->with(['role', 'block']),
            ])
            ->when($filter === 'ajk', function ($q) use ($scopedBlockIds) {
                $q->whereHas('committeeAssignments', fn ($cq) => $cq->whereIn('block_id', $scopedBlockIds)->where('is_active', true));
            })
            ->when($filter === 'no_ajk', function ($q) use ($scopedBlockIds) {
                $q->whereDoesntHave('committeeAssignments', fn ($cq) => $cq->whereIn('block_id', $scopedBlockIds)->where('is_active', true));
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('military_ic_no', 'like', "%{$search}%")
                        ->orWhere('phone_e164', 'like', "%{$search}%")
                        ->orWhereHas('currentOccupancy.unit', fn ($uq) => $uq->where('unit_code', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name');

        $residents = $residentsQuery->paginate(24)->withQueryString();

        // Jawatan AJK mengikut blok yang diurus
        $rolesByBlock = CommitteeRole::where(function ($q) use ($user, $scopedBlockIds) {
            if (! $user->isSuperadmin()) {
                $q->where('rkat_id', $user->rkat_id);
            }
        })
            ->where(function ($q) use ($scopedBlockIds) {
                $q->whereIn('block_id', $scopedBlockIds)->orWhereNull('block_id');
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Ringkasan KPI penghuni
        $totalResidents = ! empty($scopedBlockIds)
            ? User::whereHas('currentOccupancy.unit', fn ($q) => $q->whereIn('block_id', $scopedBlockIds))->count()
            : 0;
        $ajkResidentsCount = ! empty($scopedBlockIds)
            ? User::whereHas('currentOccupancy.unit', fn ($q) => $q->whereIn('block_id', $scopedBlockIds))
                ->whereHas('committeeAssignments', fn ($cq) => $cq->whereIn('block_id', $scopedBlockIds)->where('is_active', true))
                ->count()
            : 0;

        // Rekod perubahan jawatan (mempunyai sebab atau surat sebab)
        $historyAssignments = ! empty($scopedBlockIds)
            ? CommitteeAssignment::whereIn('block_id', $scopedBlockIds)
                ->where(function ($q) {
                    $q->whereNotNull('change_reason')->orWhereNotNull('reason_letter_path');
                })
                ->with(['role', 'block', 'user.currentOccupancy.unit', 'changedBy'])
                ->latest('updated_at')
                ->take(20)
                ->get()
            : collect();

        $activeBlockForRole = $selectedBlockId
            ? $blocks->firstWhere('id', $selectedBlockId)
            : ($blocks->count() === 1 ? $blocks->first() : null);

        $stats = [
            'total_residents' => $totalResidents,
            'ajk_count' => $ajkResidentsCount,
            'no_ajk_count' => max(0, $totalResidents - $ajkResidentsCount),
            'history_count' => $historyAssignments->count(),
        ];

        return view('manager.residents', compact(
            'user',
            'blocks',
            'selectedBlockId',
            'activeBlockForRole',
            'residents',
            'rolesByBlock',
            'historyAssignments',
            'filter',
            'search',
            'stats'
        ));
    }

    public function changeResidentCommittee(Request $request, User $resident): RedirectResponse
    {
        $user = $request->user();
        $resident->loadMissing('currentOccupancy.unit.block');
        $unit = $resident->currentOccupancy?->unit;
        $block = $unit?->block;

        abort_if(! $block, 404, 'Penghuni ini tiada unit aktif.');
        abort_unless($user->canManageBlock($block->id), 403, 'Anda tidak mempunyai kebenaran mengurus penghuni blok ini.');

        $validated = $request->validate([
            'action' => ['required', 'in:assign,remove'],
            'committee_role_id' => ['nullable', 'required_if:action,assign', 'integer', 'exists:committee_roles,id'],
            'change_reason' => ['required', 'string', 'min:5', 'max:1000'],
            'reason_letter' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'committee_role_id.required_if' => 'Sila pilih jawatan baharu untuk penghuni ini.',
            'change_reason.required' => 'Sila nyatakan sebab pertukaran atau pelantikan jawatan.',
            'change_reason.min' => 'Sebab pertukaran mestilah sekurang-kurangnya 5 aksara.',
            'reason_letter.required' => 'Sila muat naik surat sebab (PDF / JPG / PNG).',
            'reason_letter.mimes' => 'Surat sebab mestilah dalam format PDF, JPG atau PNG sahaja.',
            'reason_letter.max' => 'Saiz fail surat sebab tidak boleh melebihi 5 MB.',
        ]);

        $newRole = null;
        if ($validated['action'] === 'assign') {
            $newRole = CommitteeRole::findOrFail($validated['committee_role_id']);
            abort_unless(
                (int) $newRole->rkat_id === (int) $block->rkat_id && ($newRole->block_id === null || (int) $newRole->block_id === (int) $block->id),
                403,
                'Jawatan yang dipilih tidak sah untuk blok ini.'
            );
        }

        // Simpan surat sebab pada disk peribadi (bukan public) supaya hanya staf dibenarkan boleh memuat turun
        $letterPath = $request->file('reason_letter')->store('committee-letters', 'local');
        $reason = trim($validated['change_reason']);

        DB::transaction(function () use ($block, $resident, $user, $validated, $newRole, $reason, $letterPath) {
            CommitteeAssignment::where('block_id', $block->id)
                ->where('user_id', $resident->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'ended_at' => now()->toDateString(),
                    'change_reason' => $reason,
                    'reason_letter_path' => $letterPath,
                    'changed_by' => $user->id,
                ]);

            if ($validated['action'] === 'assign' && $newRole) {
                CommitteeAssignment::create([
                    'block_id' => $block->id,
                    'committee_role_id' => $newRole->id,
                    'user_id' => $resident->id,
                    'started_at' => now()->toDateString(),
                    'is_active' => true,
                    'change_reason' => $reason,
                    'reason_letter_path' => $letterPath,
                    'changed_by' => $user->id,
                ]);
            }
        });

        $msg = $validated['action'] === 'assign'
            ? "Jawatan {$resident->name} berjaya dikemaskini kepada '{$newRole->name}' berserta sebab & surat sokongan."
            : "Jawatan AJK bagi {$resident->name} telah ditamatkan berserta sebab & surat sokongan.";

        return back()->with('success', $msg);
    }

    public function downloadCommitteeLetter(Request $request, CommitteeAssignment $assignment): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($assignment->block_id), 403, 'Anda tidak dibenarkan mengakses surat ini.');
        abort_if(! $assignment->reason_letter_path || ! Storage::disk('local')->exists($assignment->reason_letter_path), 404, 'Fail surat tidak dijumpai.');

        $ext = pathinfo($assignment->reason_letter_path, PATHINFO_EXTENSION) ?: 'pdf';
        $safeFilename = 'surat-jawatan-' . $assignment->id . '.' . strtolower($ext);
        $mime = Storage::disk('local')->mimeType($assignment->reason_letter_path) ?: 'application/octet-stream';

        return Storage::disk('local')->response($assignment->reason_letter_path, $safeFilename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
