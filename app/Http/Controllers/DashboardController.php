<?php

namespace App\Http\Controllers;

use App\Models\AjkElection;
use App\Models\AjkElectionVote;
use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\MaintenanceTicket;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\Rkat;
use App\Models\Unit;
use App\Models\User;
use App\Services\GeminiPhotoVerifier;
use App\Services\WasaplaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function switchMode(Request $request): RedirectResponse
    {
        $user = $request->user();
        $target = $request->input('mode');
        abort_unless(in_array($target, ['manage', 'resident'], true), 422);

        // Kes 1: Akaun penghuni yang ditukar daripada akaun pengurus/admin ingin kembali ke mod pengurusan
        if ($target === 'manage' && ! in_array($user->role, ['admin', 'manager'], true)) {
            $returnStaffId = session('staff_switch_user_id');
            $staffUser = $returnStaffId
                ? User::where('id', $returnStaffId)
                    ->whereIn('role', ['admin', 'manager'])
                    ->where('is_active', true)
                    ->first()
                : null;

            if ($staffUser && $user->phone_e164 && $staffUser->phone_e164 === $user->phone_e164) {
                Auth::login($staffUser, true);
                $request->session()->regenerate();
                $request->session()->forget('staff_switch_user_id');
                session(['view_mode' => 'manage']);

                return redirect()->route('dashboard');
            }

            abort(403);
        }

        abort_unless(in_array($user->role, ['admin', 'manager'], true), 403);

        if ($target === 'manage') {
            session(['view_mode' => 'manage']);

            return redirect()->route('dashboard');
        }

        // Kes 2: Tukar ke mod Penghuni — semak pautan unit sendiri atau akaun penghuni berpaut (termasuk RKAT lain)
        $residentCtx = $user->residentContext();
        if (! $residentCtx) {
            return redirect()->route('profile.show')->withErrors([
                'mode' => 'Akaun ini tidak mempunyai pautan unit penghuni dalam mana-mana RKAT.',
            ]);
        }

        if ($residentCtx['is_other_account']) {
            Auth::login($residentCtx['user'], true);
            $request->session()->regenerate();
            session([
                'staff_switch_user_id' => $user->id,
                'view_mode' => 'resident',
            ]);

            return redirect()->route('dashboard')->with(
                'success',
                'Ditukar ke mod penghuni (' . ($residentCtx['rkat']?->name ?? 'RKAT') . ' • ' . $residentCtx['unit']->unit_code . ').'
            );
        }

        session(['view_mode' => 'resident']);

        return redirect()->route('dashboard');
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isSuperadmin()) {
            return $this->superadminDashboard($user);
        }

        $currentOccupancy = $user->currentOccupancy()->with('unit.block.rkat')->first();
        $unit = $currentOccupancy?->unit;
        $block = $unit?->block;

        $viewMode = in_array($user->role, ['admin', 'manager'], true)
            ? session('view_mode', 'manage')
            : 'resident';

        // Jika pengurus/admin tiada unit penghuni pada akaun semasa, kekalkan dalam mod pengurusan
        if ($viewMode === 'resident' && in_array($user->role, ['admin', 'manager'], true) && ! $unit) {
            $viewMode = 'manage';
            session(['view_mode' => 'manage']);
        }

        if ($viewMode === 'manage' && in_array($user->role, ['admin', 'manager'], true)) {
            $rkat = $user->rkat ?? Rkat::where('is_active', true)->first();
            return $this->staffDashboard($user, $rkat, $unit, $block);
        }

        // Mod Penghuni: guna RKAT daripada unit semasa (menyokong penghuni RKAT lain)
        $rkat = $block?->rkat ?? $user->rkat ?? Rkat::where('is_active', true)->first();

        // Resident Mode Dashboard
        $openPolls = Poll::where('rkat_id', $rkat?->id)
            ->where('status', 'open')
            ->when($block, function ($q) use ($block) {
                $q->where(function ($sub) use ($block) {
                    $sub->where('block_id', $block->id)->orWhereNull('block_id');
                });
            })
            ->withCount('votes')
            ->latest()
            ->take(5)
            ->get();

        $recentTickets = MaintenanceTicket::where('rkat_id', $rkat?->id)
            ->where('user_id', $user->id)
            ->with(['unit', 'block', 'user'])
            ->latest()
            ->take(5)
            ->get();

        $blockCommittees = $block
            ? CommitteeAssignment::where('block_id', $block->id)
                ->where('is_active', true)
                ->with(['role', 'user.currentOccupancy.unit'])
                ->get()
            : collect();

        $ajkElections = AjkElection::where('rkat_id', $rkat?->id)
            ->when($block, fn ($q) => $q->where('block_id', $block->id), fn ($q) => $q->whereRaw('1 = 0'))
            ->with(['block'])
            ->withCount(['positions', 'candidates'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get();

        $ajkElectionIds = $ajkElections->pluck('id')->all();
        $ajkElectionVotesByElection = ! empty($ajkElectionIds)
            ? AjkElectionVote::whereIn('ajk_election_id', $ajkElectionIds)
                ->where('voter_user_id', $user->id)
                ->selectRaw('ajk_election_id, COUNT(DISTINCT position_id) as total')
                ->groupBy('ajk_election_id')
                ->pluck('total', 'ajk_election_id')
            : collect();

        $ajkElection = $ajkElections->first();
        $ajkElectionVotedCount = $ajkElection ? (int) ($ajkElectionVotesByElection->get($ajkElection->id) ?? 0) : 0;
        $openAjkElectionsCount = $ajkElections->filter(fn ($e) => $e->isOpen())->count();

        return view('dashboard', [
            'user' => $user,
            'rkat' => $rkat,
            'unit' => $unit,
            'block' => $block,
            'openPolls' => $openPolls,
            'ajkElection' => $ajkElection,
            'ajkElections' => $ajkElections,
            'ajkElectionVotesByElection' => $ajkElectionVotesByElection,
            'openAjkElectionsCount' => $openAjkElectionsCount,
            'ajkElectionVotedCount' => $ajkElectionVotedCount,
            'recentTickets' => $recentTickets,
            'blockCommittees' => $blockCommittees,
            'blocks' => collect(),
            'viewMode' => 'resident',
        ]);
    }

    private function staffDashboard($user, ?Rkat $rkat, ?Unit $unit, ?Block $block): View
    {
        $managedIds = $user->managedBlockIds();
        $currentYear = (int) now()->year;
        $today = now()->toDateString();

        $blocks = Block::where('rkat_id', $rkat?->id)
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('id', $managedIds))
            ->withCount([
                'units',
                'units as occupied_units_count' => fn ($q) => $q->where('status', 'occupied'),
                'units as vacant_units_count' => fn ($q) => $q->where('status', 'vacant'),
            ])
            ->orderBy('code')
            ->get();

        $blockIds = $blocks->pluck('id')->all();

        $totalUnits = $blocks->sum('units_count');
        $occupiedUnits = $blocks->sum('occupied_units_count');
        $vacantUnits = $blocks->sum('vacant_units_count');
        $otherUnits = max(0, $totalUnits - $occupiedUnits - $vacantUnits);

        // Statistik TMR & TKR bagi unit yang sedang dihuni
        $currentOccupancies = ! empty($blockIds)
            ? \App\Models\UnitOccupancy::where('is_current', true)
                ->whereHas('unit', fn ($q) => $q->whereIn('block_id', $blockIds))
                ->get(['id', 'unit_id', 'tmr_date', 'tkr_date'])
            : collect();

        $tkrThisYear = $currentOccupancies->filter(
            fn ($occ) => $occ->tkr_date !== null && (int) $occ->tkr_date->year === $currentYear
        )->count();

        $tkrOverdue = $currentOccupancies->filter(
            fn ($occ) => $occ->tkr_date !== null && $occ->tkr_date->toDateString() < $today
        )->count();

        $missingTmrTkr = $currentOccupancies->filter(
            fn ($occ) => $occ->tmr_date === null || $occ->tkr_date === null
        )->count();

        // Unjuran tamat TKR mengikut bulan (Jan-Dis tahun semasa)
        $monthlyTkr = array_fill(1, 12, 0);
        foreach ($currentOccupancies as $occ) {
            if ($occ->tkr_date !== null && (int) $occ->tkr_date->year === $currentYear) {
                $m = (int) $occ->tkr_date->month;
                if ($m >= 1 && $m <= 12) {
                    $monthlyTkr[$m]++;
                }
            }
        }

        // Penghunian mengikut tingkat (untuk paparan graf jika hanya 1 blok diurus)
        $floorStats = [];
        if ($blocks->count() === 1) {
            $floorRows = Unit::where('block_id', $blocks->first()->id)
                ->selectRaw("floor, COUNT(*) as total, SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied, SUM(CASE WHEN status = 'vacant' THEN 1 ELSE 0 END) as vacant")
                ->groupBy('floor')
                ->orderBy('floor')
                ->get();

            foreach ($floorRows as $fr) {
                $floorStats[] = [
                    'floor' => (int) $fr->floor,
                    'total' => (int) $fr->total,
                    'occupied' => (int) $fr->occupied,
                    'vacant' => (int) $fr->vacant,
                ];
            }
        }

        // Statistik kerosakan
        $ticketCounts = MaintenanceTicket::where('rkat_id', $rkat?->id)
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('block_id', $managedIds))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $ticketsCompleted = (int) ($ticketCounts['completed'] ?? 0);
        $ticketsInProgress = (int) (($ticketCounts['in_progress'] ?? 0) + ($ticketCounts['pending_parts'] ?? 0));
        $ticketsPending = (int) (($ticketCounts['submitted'] ?? 0) + ($ticketCounts['reviewed'] ?? 0));
        $ticketsRejected = (int) ($ticketCounts['rejected'] ?? 0);
        $totalTickets = array_sum($ticketCounts);

        $openPollsCount = Poll::where('rkat_id', $rkat?->id)
            ->where('status', 'open')
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('block_id', $managedIds))
            ->count();

        $openAjkCount = AjkElection::where('rkat_id', $rkat?->id)
            ->where('status', 'open')
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('block_id', $managedIds))
            ->count();

        $activeCommittees = ! empty($blockIds)
            ? CommitteeAssignment::whereIn('block_id', $blockIds)->where('is_active', true)->count()
            : 0;

        $staffStats = [
            'current_year' => $currentYear,
            'blocks_count' => $blocks->count(),
            'total_units' => $totalUnits,
            'occupied_units' => $occupiedUnits,
            'vacant_units' => $vacantUnits,
            'other_units' => $otherUnits,
            'occupancy_rate' => $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100, 1) : 0,
            'tkr_this_year' => $tkrThisYear,
            'tkr_overdue' => $tkrOverdue,
            'missing_tmr_tkr' => $missingTmrTkr,
            'total_tickets' => $totalTickets,
            'open_tickets' => $ticketsInProgress + $ticketsPending,
            'tickets_completed' => $ticketsCompleted,
            'tickets_in_progress' => $ticketsInProgress,
            'tickets_pending' => $ticketsPending,
            'tickets_rejected' => $ticketsRejected,
            'open_polls' => $openPollsCount + $openAjkCount,
            'active_committees' => $activeCommittees,
            'monthly_tkr' => $monthlyTkr,
            'floor_stats' => $floorStats,
        ];

        return view('dashboard', [
            'user' => $user,
            'rkat' => $rkat,
            'unit' => $unit,
            'block' => $block,
            'blocks' => $blocks,
            'staffStats' => $staffStats,
            'viewMode' => 'manage',
        ]);
    }

    private function superadminDashboard($user): View
    {
        $rkats = Rkat::withCount(['blocks', 'users', 'polls', 'maintenanceTickets'])
            ->with(['blocks' => fn ($q) => $q->withCount([
                'units',
                'units as occupied_units_count' => fn ($sq) => $sq->where('status', 'occupied'),
                'units as vacant_units_count' => fn ($sq) => $sq->where('status', 'vacant'),
            ])->orderBy('code')])
            ->orderBy('id')
            ->get();

        $totalUnits = Unit::count();
        $occupiedUnits = Unit::where('status', 'occupied')->count();
        $vacantUnits = Unit::where('status', 'vacant')->count();
        $maintenanceUnits = max(0, $totalUnits - $occupiedUnits - $vacantUnits);

        $ticketCounts = MaintenanceTicket::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $ticketsCompleted = (int) ($ticketCounts['completed'] ?? 0);
        $ticketsInProgress = (int) (($ticketCounts['in_progress'] ?? 0) + ($ticketCounts['pending_parts'] ?? 0));
        $ticketsPending = (int) (($ticketCounts['submitted'] ?? 0) + ($ticketCounts['reviewed'] ?? 0));
        $ticketsRejected = (int) ($ticketCounts['rejected'] ?? 0);
        $totalTickets = array_sum($ticketCounts);

        $analytics = [
            'total_rkats' => $rkats->count(),
            'active_rkats' => $rkats->where('is_active', true)->count(),
            'total_blocks' => Block::count(),
            'total_units' => $totalUnits,
            'occupied_units' => $occupiedUnits,
            'vacant_units' => $vacantUnits,
            'maintenance_units' => $maintenanceUnits,
            'occupancy_rate' => $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100, 1) : 0,
            'total_tickets' => $totalTickets,
            'tickets_completed' => $ticketsCompleted,
            'tickets_in_progress' => $ticketsInProgress,
            'tickets_pending' => $ticketsPending,
            'tickets_rejected' => $ticketsRejected,
            'total_polls' => Poll::count() + AjkElection::count(),
            'open_polls' => Poll::where('status', 'open')->count() + AjkElection::where('status', 'open')->count(),
            'total_votes' => PollVote::count() + AjkElectionVote::count(),
        ];

        $defaultRkat = $rkats->first();
        $blocks = $defaultRkat?->blocks ?? collect();

        return view('dashboard', [
            'user' => $user,
            'rkat' => $defaultRkat,
            'rkats' => $rkats,
            'blocks' => $blocks,
            'analytics' => $analytics,
            'wasaplaConfig' => app(WasaplaService::class)->configSummary(),
            'geminiConfig' => app(GeminiPhotoVerifier::class)->configSummary(),
            'viewMode' => 'superadmin',
        ]);
    }
}
