<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\CommitteeRole;
use App\Models\Rkat;
use App\Models\Unit;
use App\Models\UnitOccupancy;
use App\Models\User;
use App\Services\PhoneNormalizer;
use App\Services\ResidentExcelImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class BlockManagementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isStaff(), 403);

        if ($request->filled('rkat_id') && ! $user->isSuperadmin()) {
            abort_unless((int) $request->input('rkat_id') === (int) $user->rkat_id, 403, 'Anda hanya boleh mengakses RKAT anda sendiri.');
        }

        $rkatId = $user->isSuperadmin() && $request->filled('rkat_id')
            ? (int) $request->input('rkat_id')
            : $user->rkat_id;

        $rkat = Rkat::findOrFail($rkatId);

        $blocksQuery = Block::where('rkat_id', $rkat->id)
            ->with(['managers'])
            ->withCount([
                'units',
                'units as occupied_units_count' => fn ($q) => $q->where('status', 'occupied'),
                'units as vacant_units_count' => fn ($q) => $q->where('status', 'vacant'),
            ])
            ->orderBy('code');

        if ($user->role === 'manager') {
            $blocksQuery->whereIn('id', $user->managedBlockIds());
        }

        $blocks = $blocksQuery->get();
        $allRkats = $user->isSuperadmin() ? Rkat::orderBy('name')->get() : collect([$rkat]);

        return view('blocks.index', compact('rkat', 'blocks', 'allRkats', 'user'));
    }

    public function show(Request $request, Block $block): View
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($block->id), 403);

        $statusFilter = $request->input('status');
        $search = trim((string) $request->input('q', ''));

        $unitsQuery = $block->units()
            ->with(['currentOccupancy.user'])
            ->when($statusFilter, fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('unit_code', 'like', "%{$search}%")
                        ->orWhereHas('currentOccupancy.user', function ($uq) use ($search) {
                            $uq->where('name', 'like', "%{$search}%")
                                ->orWhere('military_ic_no', 'like', "%{$search}%")
                                ->orWhere('phone_e164', 'like', "%{$search}%");
                        });
                });
            });

        $units = $unitsQuery->paginate(24)->withQueryString();

        $committeeRoles = CommitteeRole::where('rkat_id', $block->rkat_id)
            ->where(function ($q) use ($block) {
                $q->where('block_id', $block->id)->orWhereNull('block_id');
            })
            ->orderBy('sort_order')
            ->get();

        $committees = CommitteeAssignment::where('block_id', $block->id)
            ->where('is_active', true)
            ->with(['role', 'user.currentOccupancy.unit'])
            ->get();

        $occupiedResidents = User::where('rkat_id', $block->rkat_id)
            ->whereHas('currentOccupancy.unit', fn ($q) => $q->where('block_id', $block->id))
            ->orderBy('name')
            ->get();

        $block->load('managers');

        // Candidates for Block Manager assignment (same RKAT only, exclude superadmin)
        $managerCandidates = $user->canManageRkat($block->rkat_id)
            ? User::where('rkat_id', $block->rkat_id)
                ->whereIn('role', ['member', 'manager'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : collect();

        return view('blocks.show', compact(
            'block',
            'units',
            'statusFilter',
            'search',
            'committeeRoles',
            'committees',
            'occupiedResidents',
            'managerCandidates',
            'user'
        ));
    }

    public function checkIn(Request $request, Unit $unit): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($unit->block_id), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'military_ic_no' => ['nullable', 'string', 'max:64'],
            'rank_grade' => ['nullable', 'string', 'max:64'],
            'phone' => ['required', 'string', 'max:32'],
            'tmr_date' => ['nullable', 'date', 'after:1950-01-01'],
            'tkr_date' => ['nullable', 'date', 'after:1950-01-01'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $phoneE164 = PhoneNormalizer::toE164($validated['phone']);
        if (! $phoneE164) {
            return back()->withErrors(['phone' => 'Format nombor telefon tidak sah.']);
        }

        DB::transaction(function () use ($unit, $validated, $phoneE164) {
            UnitOccupancy::where('unit_id', $unit->id)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'moved_out_at' => now(),
                ]);

            $resident = User::create([
                'rkat_id' => $unit->block->rkat_id,
                'role' => 'member',
                'name' => $validated['name'],
                'military_ic_no' => $validated['military_ic_no'] ?? null,
                'rank_grade' => $validated['rank_grade'] ?? null,
                'phone_e164' => $phoneE164,
                'is_active' => true,
            ]);

            UnitOccupancy::create([
                'unit_id' => $unit->id,
                'user_id' => $resident->id,
                'moved_in_at' => now(),
                'tmr_date' => $validated['tmr_date'] ?? null,
                'tkr_date' => $validated['tkr_date'] ?? null,
                'is_current' => true,
                'notes' => $validated['notes'] ?? 'Daftar masuk oleh pengurusan',
            ]);

            $unit->update(['status' => 'occupied']);
        });

        return back()->with('success', "Penghuni baharu berjaya didaftarkan ke unit {$unit->unit_code}.");
    }

    public function checkOut(Request $request, Unit $unit): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($unit->block_id), 403);

        DB::transaction(function () use ($unit) {
            UnitOccupancy::where('unit_id', $unit->id)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'moved_out_at' => now(),
                ]);

            $unit->update(['status' => 'vacant']);
        });

        return back()->with('success', "Unit {$unit->unit_code} telah dikosongkan (RUMAH KOSONG).");
    }

    public function importExcel(Request $request, Block $block, ResidentExcelImporter $importer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($block->id), 403);

        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $path = $request->file('excel_file')->getRealPath();
        $stats = $importer->importForBlock($block, $path);

        return back()->with(
            'success',
            "Import Blok {$block->code} selesai: {$stats['total']} unit diproses ({$stats['occupied']} dihuni, {$stats['vacant']} kosong)."
        );
    }

    public function storeCommitteeRole(Request $request, Block $block): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($block->id), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        CommitteeRole::create([
            'rkat_id' => $block->rkat_id,
            'block_id' => $block->id,
            'name' => $validated['name'],
            'sort_order' => 99,
        ]);

        return back()->with('success', "Jawatan AJK '{$validated['name']}' berjaya ditambah untuk Blok {$block->code}.");
    }

    public function assignCommittee(Request $request, Block $block): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($block->id), 403);

        $validated = $request->validate([
            'committee_role_id' => ['required', 'integer', 'exists:committee_roles,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        // Strict RLS: role and user must belong to the same RKAT & block scope
        $role = CommitteeRole::findOrFail($validated['committee_role_id']);
        $targetUser = User::findOrFail($validated['user_id']);
        abort_unless($role->rkat_id === $block->rkat_id && ($role->block_id === null || $role->block_id === $block->id), 403);
        abort_unless($targetUser->rkat_id === $block->rkat_id && $targetUser->role !== 'superadmin', 403);

        CommitteeAssignment::create([
            'block_id' => $block->id,
            'committee_role_id' => $validated['committee_role_id'],
            'user_id' => $validated['user_id'],
            'started_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        return back()->with('success', 'Lantikan AJK berjaya direkodkan.');
    }

    public function removeCommittee(Request $request, CommitteeAssignment $assignment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageBlock($assignment->block_id), 403);

        $assignment->update([
            'is_active' => false,
            'ended_at' => now()->toDateString(),
        ]);

        return back()->with('success', 'Jawatan AJK telah ditamatkan.');
    }

    public function assignManager(Request $request, Block $block): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageRkat($block->rkat_id), 403, 'Hanya Admin RKAT ini atau Superadmin boleh melantik pengurus blok.');

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $target = User::findOrFail($validated['user_id']);
        abort_unless(
            (int) $target->rkat_id === (int) $block->rkat_id && in_array($target->role, ['member', 'manager'], true),
            403,
            'Pengguna yang dipilih mestilah daripada RKAT yang sama.'
        );

        DB::transaction(function () use ($block, $target) {
            if ($target->role === 'member') {
                $target->update(['role' => 'manager']);
            }
            $block->managers()->syncWithoutDetaching([$target->id]);
        });

        return back()->with('success', "{$target->name} telah dilantik sebagai Pengurus {$block->name}.");
    }

    public function createManager(Request $request, Block $block): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageRkat($block->rkat_id), 403, 'Hanya Admin RKAT ini atau Superadmin boleh mencipta pengurus blok.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($block, $validated) {
            $manager = User::create([
                'rkat_id' => $block->rkat_id,
                'role' => 'manager',
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_e164' => PhoneNormalizer::toE164($validated['phone'] ?? null),
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            $block->managers()->attach($manager->id);
        });

        return back()->with('success', "Akaun Pengurus {$block->name} berjaya dicipta.");
    }

    public function removeManager(Request $request, Block $block, User $manager): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canManageRkat($block->rkat_id), 403, 'Hanya Admin RKAT ini atau Superadmin boleh menamatkan pengurus blok.');
        abort_unless((int) $manager->rkat_id === (int) $block->rkat_id, 403);

        DB::transaction(function () use ($block, $manager) {
            $block->managers()->detach($manager->id);

            // If manager has no remaining blocks and is a resident, revert role to member safely
            if ($manager->role === 'manager' && $manager->managedBlocks()->count() === 0 && $manager->isResident()) {
                $manager->update(['role' => 'member']);
            }
        });

        return back()->with('success', "{$manager->name} telah dikeluarkan daripada pengurusan {$block->name}.");
    }
}
