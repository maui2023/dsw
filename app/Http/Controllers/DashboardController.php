<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\MaintenanceTicket;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\Rkat;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isSuperadmin()) {
            return $this->superadminDashboard($user);
        }

        $rkat = $user->rkat ?? Rkat::where('is_active', true)->first();
        $currentOccupancy = $user->currentOccupancy()->with('unit.block')->first();
        $unit = $currentOccupancy?->unit;
        $block = $unit?->block;

        $openPolls = Poll::where('rkat_id', $rkat?->id)
            ->where('status', 'open')
            ->when($block && $user->role === 'member', function ($q) use ($block) {
                $q->where(function ($sub) use ($block) {
                    $sub->where('block_id', $block->id)->orWhereNull('block_id');
                });
            })
            ->withCount('votes')
            ->latest()
            ->take(5)
            ->get();

        $ticketsQuery = MaintenanceTicket::where('rkat_id', $rkat?->id)
            ->with(['unit', 'block', 'user'])
            ->latest();

        if ($user->role === 'member') {
            $ticketsQuery->where('user_id', $user->id);
        } elseif ($user->role === 'manager') {
            $managedIds = $user->managedBlocks()->pluck('blocks.id');
            $ticketsQuery->whereIn('block_id', $managedIds);
        }

        $recentTickets = $ticketsQuery->take(5)->get();

        $blockCommittees = $block
            ? CommitteeAssignment::where('block_id', $block->id)
                ->where('is_active', true)
                ->with(['role', 'user.currentOccupancy.unit'])
                ->get()
            : collect();

        $blocks = $rkat
            ? Block::where('rkat_id', $rkat->id)
                ->withCount([
                    'units',
                    'units as occupied_units_count' => fn ($q) => $q->where('status', 'occupied'),
                    'units as vacant_units_count' => fn ($q) => $q->where('status', 'vacant'),
                ])
                ->orderBy('code')
                ->get()
            : collect();

        return view('dashboard', compact(
            'user',
            'rkat',
            'unit',
            'block',
            'openPolls',
            'recentTickets',
            'blockCommittees',
            'blocks'
        ));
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
            'total_polls' => Poll::count(),
            'open_polls' => Poll::where('status', 'open')->count(),
            'total_votes' => PollVote::count(),
        ];

        $defaultRkat = $rkats->first();
        $blocks = $defaultRkat?->blocks ?? collect();

        return view('dashboard', [
            'user' => $user,
            'rkat' => $defaultRkat,
            'rkats' => $rkats,
            'blocks' => $blocks,
            'analytics' => $analytics,
        ]);
    }
}
