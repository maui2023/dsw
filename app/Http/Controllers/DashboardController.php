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
use App\Services\WasaplaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function switchMode(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['admin', 'manager'], true), 403);

        $target = $request->input('mode');
        abort_unless(in_array($target, ['manage', 'resident'], true), 422);

        session(['view_mode' => $target]);

        return redirect()->route('dashboard');
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isSuperadmin()) {
            return $this->superadminDashboard($user);
        }

        $viewMode = in_array($user->role, ['admin', 'manager'], true)
            ? session('view_mode', 'manage')
            : 'resident';

        $rkat = $user->rkat ?? Rkat::where('is_active', true)->first();
        $currentOccupancy = $user->currentOccupancy()->with('unit.block')->first();
        $unit = $currentOccupancy?->unit;
        $block = $unit?->block;

        if ($viewMode === 'manage' && in_array($user->role, ['admin', 'manager'], true)) {
            return $this->staffDashboard($user, $rkat, $unit, $block);
        }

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

        $ajkElection = AjkElection::where('rkat_id', $rkat?->id)
            ->when($block, fn ($q) => $q->where('block_id', $block->id))
            ->withCount(['positions', 'candidates'])
            ->latest('year')
            ->latest('id')
            ->first();

        $ajkElectionVotedCount = $ajkElection
            ? AjkElectionVote::where('ajk_election_id', $ajkElection->id)
                ->where('voter_user_id', $user->id)
                ->count()
            : 0;

        return view('dashboard', [
            'user' => $user,
            'rkat' => $rkat,
            'unit' => $unit,
            'block' => $block,
            'openPolls' => $openPolls,
            'ajkElection' => $ajkElection,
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

        $blocks = Block::where('rkat_id', $rkat?->id)
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('id', $managedIds))
            ->with(['managers'])
            ->withCount([
                'units',
                'units as occupied_units_count' => fn ($q) => $q->where('status', 'occupied'),
                'units as vacant_units_count' => fn ($q) => $q->where('status', 'vacant'),
            ])
            ->orderBy('code')
            ->get();

        $totalUnits = $blocks->sum('units_count');
        $occupiedUnits = $blocks->sum('occupied_units_count');
        $vacantUnits = $blocks->sum('vacant_units_count');

        $ticketsQuery = MaintenanceTicket::where('rkat_id', $rkat?->id)
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('block_id', $managedIds))
            ->with(['unit', 'block', 'user'])
            ->latest();

        $ticketCounts = (clone $ticketsQuery)->reorder()->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $recentTickets = $ticketsQuery->take(5)->get();

        $openPolls = Poll::where('rkat_id', $rkat?->id)
            ->where('status', 'open')
            ->when($user->role === 'manager', function ($q) use ($managedIds) {
                $q->whereIn('block_id', $managedIds);
            })
            ->withCount('votes')
            ->latest()
            ->take(5)
            ->get();

        $ajkElection = AjkElection::where('rkat_id', $rkat?->id)
            ->when($user->role === 'manager', fn ($q) => $q->whereIn('block_id', $managedIds))
            ->with(['block'])
            ->withCount(['positions', 'candidates'])
            ->latest('year')
            ->latest('id')
            ->first();

        $staffStats = [
            'blocks_count' => $blocks->count(),
            'total_units' => $totalUnits,
            'occupied_units' => $occupiedUnits,
            'vacant_units' => $vacantUnits,
            'occupancy_rate' => $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100, 1) : 0,
            'open_tickets' => (int) (($ticketCounts['submitted'] ?? 0) + ($ticketCounts['reviewed'] ?? 0) + ($ticketCounts['in_progress'] ?? 0) + ($ticketCounts['pending_parts'] ?? 0)),
            'completed_tickets' => (int) ($ticketCounts['completed'] ?? 0),
            'open_polls' => $openPolls->count() + ($ajkElection && $ajkElection->isOpen() ? 1 : 0),
        ];

        return view('dashboard', [
            'user' => $user,
            'rkat' => $rkat,
            'unit' => $unit,
            'block' => $block,
            'blocks' => $blocks,
            'openPolls' => $openPolls,
            'ajkElection' => $ajkElection,
            'ajkElectionVoters' => $ajkElection?->uniqueVotersCount() ?? 0,
            'recentTickets' => $recentTickets,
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
            'viewMode' => 'superadmin',
        ]);
    }
}
