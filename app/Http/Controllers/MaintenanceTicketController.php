<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\MaintenanceTicket;
use App\Models\TicketUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceTicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = MaintenanceTicket::when(! $user->isSuperadmin(), fn ($q) => $q->where('rkat_id', $user->rkat_id))
            ->with(['block', 'unit', 'user', 'rkat'])
            ->latest();

        if ($user->role === 'member') {
            $query->where('user_id', $user->id);
        } elseif ($user->role === 'manager') {
            $managedIds = $user->managedBlockIds();
            $query->where(function ($sub) use ($managedIds, $user) {
                $sub->whereIn('block_id', $managedIds)->orWhere('user_id', $user->id);
            });
        }

        $tickets = $query->paginate(15);
        $currentUnit = $user->currentOccupancy?->unit;
        $blocks = Block::where('rkat_id', $user->rkat_id)->orderBy('code')->get();

        return view('tickets.index', compact('tickets', 'currentUnit', 'blocks', 'user'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isSuperadmin(), 403, 'Superadmin bukan penghuni dan tidak mencipta laporan kerosakan.');
        $currentUnit = $user->currentOccupancy?->unit;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:64'],
            'block_id' => ['nullable', 'integer', 'exists:blocks,id'],
            'location_detail' => ['nullable', 'string', 'max:200'],
            'severity' => ['required', 'in:low,medium,high,urgent'],
            'description' => ['required', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $blockId = $currentUnit?->block_id ?? $validated['block_id'];
        if (! $blockId) {
            return back()->withErrors(['block_id' => 'Sila pilih blok untuk laporan ini.']);
        }
        abort_unless(Block::where('id', $blockId)->where('rkat_id', $user->rkat_id)->exists(), 403, 'Blok tidak sah untuk RKAT anda.');

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('tickets', 'public');
        }

        $ticket = MaintenanceTicket::create([
            'rkat_id' => $user->rkat_id,
            'block_id' => $blockId,
            'unit_id' => $currentUnit?->id,
            'user_id' => $user->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'location_detail' => $validated['location_detail'] ?? ($currentUnit ? "Unit {$currentUnit->unit_code}" : null),
            'severity' => $validated['severity'],
            'description' => $validated['description'],
            'status' => 'submitted',
            'photo_path' => $photoPath,
        ]);

        TicketUpdate::create([
            'maintenance_ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'status_from' => null,
            'status_to' => 'submitted',
            'notes' => 'Laporan kerosakan dihantar.',
        ]);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Laporan kerosakan berjaya dihantar.');
    }

    public function show(Request $request, MaintenanceTicket $ticket): View
    {
        $user = $request->user();
        if (! $user->isSuperadmin() && (int) $ticket->rkat_id !== (int) $user->rkat_id) {
            abort(403);
        }
        if ($user->role === 'member' && (int) $ticket->user_id !== (int) $user->id) {
            abort(403);
        }
        if ($user->role === 'manager' && ! $user->canManageBlock($ticket->block_id) && (int) $ticket->user_id !== (int) $user->id) {
            abort(403);
        }

        $ticket->load(['block', 'unit', 'user', 'updates.user']);

        return view('tickets.show', compact('ticket', 'user'));
    }

    public function updateStatus(Request $request, MaintenanceTicket $ticket): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['admin', 'manager'], true) && $user->canManageBlock($ticket->block_id), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:submitted,reviewed,in_progress,pending_parts,completed,rejected'],
            'notes' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('tickets', 'public');
        }

        $oldStatus = $ticket->status;
        $ticket->update(['status' => $validated['status']]);

        TicketUpdate::create([
            'maintenance_ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'status_from' => $oldStatus,
            'status_to' => $validated['status'],
            'notes' => $validated['notes'],
            'photo_path' => $photoPath,
        ]);

        return back()->with('success', 'Status dan garis masa laporan berjaya dikemas kini.');
    }
}
