<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\MaintenanceTicket;
use App\Models\Poll;
use App\Models\Rkat;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $rkat = $user->rkat ?? Rkat::where('is_active', true)->first();

        $currentOccupancy = $user->currentOccupancy()->with('unit.block')->first();
        $unit = $currentOccupancy?->unit;
        $block = $unit?->block;

        // Open polls relevant to user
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

        // Recent maintenance tickets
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

        // Committee members for resident's block
        $blockCommittees = $block
            ? CommitteeAssignment::where('block_id', $block->id)
                ->where('is_active', true)
                ->with(['role', 'user.currentOccupancy.unit'])
                ->get()
            : collect();

        // Staff summary stats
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

        $rkatsCount = $user->isSuperadmin() ? Rkat::count() : 1;

        return view('dashboard', compact(
            'user',
            'rkat',
            'unit',
            'block',
            'openPolls',
            'recentTickets',
            'blockCommittees',
            'blocks',
            'rkatsCount'
        ));
    }
}
