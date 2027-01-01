<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\MaintenanceTicket;
use App\Models\TicketAttachment;
use App\Models\TicketUpdate;
use App\Services\MediaStorageHelper;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
            'photo' => ['nullable', 'image', 'max:5120'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'max:5120'],
            'captured_photos' => ['nullable', 'array', 'max:5'],
            'captured_photos.*' => ['nullable', 'string'],
            'video' => ['nullable', 'file', 'mimes:mp4,webm,mov,qt,m4v', 'max:30720'],
            'video_duration' => ['nullable', 'numeric', 'max:60'],
        ], [
            'photos.max' => 'Maksimum 5 gambar sahaja dibenarkan bagi setiap laporan.',
            'captured_photos.max' => 'Maksimum 5 gambar sahaja dibenarkan bagi setiap laporan.',
            'video.max' => 'Saiz video selepas mampatan mestilah tidak melebihi 30MB.',
            'video.mimes' => 'Format video yang disokong: MP4, WebM atau MOV.',
            'video_duration.max' => 'Tempoh video mestilah tidak melebihi 60 saat sahaja.',
        ]);

        // Combined image count check (max 5 total)
        $uploadedPhotos = $request->file('photos', []);
        if (! is_array($uploadedPhotos)) {
            $uploadedPhotos = [];
        }
        if ($request->hasFile('photo')) {
            $uploadedPhotos[] = $request->file('photo');
        }
        $capturedPhotos = array_values(array_filter($validated['captured_photos'] ?? []));
        if (count($uploadedPhotos) + count($capturedPhotos) > 5) {
            return back()->withInput()->withErrors([
                'photos' => 'Jumlah keseluruhan gambar tidak boleh melebihi 5 keping.',
            ]);
        }

        $blockId = $currentUnit?->block_id ?? $validated['block_id'];
        if (! $blockId) {
            return back()->withErrors(['block_id' => 'Sila pilih blok untuk laporan ini.']);
        }
        abort_unless(Block::where('id', $blockId)->where('rkat_id', $user->rkat_id)->exists(), 403, 'Blok tidak sah untuk RKAT anda.');

        $storedImages = [];
        foreach ($uploadedPhotos as $file) {
            $path = $file->store('tickets', 'public');
            $storedImages[] = [
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size_bytes' => $file->getSize(),
            ];
        }
        foreach ($capturedPhotos as $idx => $dataUrl) {
            $path = MediaStorageHelper::storeBase64Image($dataUrl, 'tickets');
            if ($path) {
                $storedImages[] = [
                    'file_path' => $path,
                    'original_name' => 'kamera-' . ($idx + 1) . '.jpg',
                    'size_bytes' => null,
                ];
            }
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
            'photo_path' => $storedImages[0]['file_path'] ?? null,
        ]);

        foreach ($storedImages as $img) {
            TicketAttachment::create([
                'maintenance_ticket_id' => $ticket->id,
                'file_type' => 'image',
                'file_path' => $img['file_path'],
                'original_name' => $img['original_name'],
                'size_bytes' => $img['size_bytes'],
            ]);
        }

        if ($request->hasFile('video')) {
            $videoFile = $request->file('video');
            $videoPath = $videoFile->store('tickets/videos', 'public');
            TicketAttachment::create([
                'maintenance_ticket_id' => $ticket->id,
                'file_type' => 'video',
                'file_path' => $videoPath,
                'original_name' => $videoFile->getClientOriginalName(),
                'size_bytes' => $videoFile->getSize(),
                'duration_seconds' => isset($validated['video_duration']) ? (int) ceil((float) $validated['video_duration']) : null,
            ]);
        }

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
        $this->authorizeTicketAccess($user, $ticket);

        $ticket->load(['block', 'unit', 'user', 'updates.user', 'attachments']);

        return view('tickets.show', compact('ticket', 'user'));
    }

    public function print(Request $request, MaintenanceTicket $ticket): View
    {
        $user = $request->user();
        $this->authorizeTicketAccess($user, $ticket);

        $ticket->load(['rkat', 'block', 'unit', 'user', 'updates.user', 'attachments']);

        return view('tickets.print', compact('ticket', 'user'));
    }

    public function pdf(Request $request, MaintenanceTicket $ticket): Response
    {
        $user = $request->user();
        $this->authorizeTicketAccess($user, $ticket);

        $ticket->load(['rkat', 'block', 'unit', 'user', 'updates.user', 'attachments']);

        $logoDataUri = $this->fileToDataUri(public_path('icons/logo-rkat.png'), public_path('icons'));
        $publicRoot = storage_path('app/public');

        $embeddedPhotos = [];
        $imageAttachments = $ticket->attachments->where('file_type', 'image')->values();
        if ($imageAttachments->isNotEmpty()) {
            foreach ($imageAttachments as $idx => $att) {
                $uri = $this->fileToDataUri(storage_path('app/public/' . $att->file_path), $publicRoot);
                if ($uri) {
                    $embeddedPhotos[] = [
                        'src' => $uri,
                        'caption' => 'Gambar ' . ($idx + 1),
                    ];
                }
            }
        } elseif ($ticket->photo_path) {
            $uri = $this->fileToDataUri(storage_path('app/public/' . $ticket->photo_path), $publicRoot);
            if ($uri) {
                $embeddedPhotos[] = [
                    'src' => $uri,
                    'caption' => 'Gambar 1',
                ];
            }
        }

        $videoAttachment = $ticket->attachments->firstWhere('file_type', 'video');
        $refNo = 'LK-' . str_pad((string) $ticket->id, 5, '0', STR_PAD_LEFT);
        $filename = "Laporan-{$refNo}.pdf";

        $html = view('tickets.pdf', compact(
            'ticket',
            'logoDataUri',
            'embeddedPhotos',
            'videoAttachment'
        ))->render();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    private function fileToDataUri(string $path, string $allowedRoot): ?string
    {
        $realRoot = realpath($allowedRoot);
        $realPath = realpath($path);

        if (! $realRoot || ! $realPath || ! str_starts_with($realPath, $realRoot . DIRECTORY_SEPARATOR) || ! is_file($realPath)) {
            return null;
        }

        $mime = mime_content_type($realPath) ?: 'image/jpeg';
        if (! str_starts_with($mime, 'image/')) {
            return null;
        }

        $contents = file_get_contents($realPath);
        if ($contents === false) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }

    private function authorizeTicketAccess($user, MaintenanceTicket $ticket): void
    {
        if (! $user->isSuperadmin() && (int) $ticket->rkat_id !== (int) $user->rkat_id) {
            abort(403);
        }
        if ($user->role === 'member' && (int) $ticket->user_id !== (int) $user->id) {
            abort(403);
        }
        if ($user->role === 'manager' && ! $user->canManageBlock($ticket->block_id) && (int) $ticket->user_id !== (int) $user->id) {
            abort(403);
        }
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
