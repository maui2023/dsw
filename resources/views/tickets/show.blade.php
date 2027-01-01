@extends('layouts.app')
@section('title', $ticket->title . ' — Laporan Kerosakan')
@section('page_title', 'Jejak Laporan Kerosakan')

@section('content')
<div class="space-y-6">
    @php
        $refNo = 'LK-' . str_pad((string) $ticket->id, 5, '0', STR_PAD_LEFT);
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center text-sm font-semibold text-teal-700 hover:underline">
            &larr; Kembali ke Senarai Laporan
        </a>
        <button type="button" id="share-pdf-btn"
                data-url="{{ route('tickets.pdf', $ticket) }}"
                data-filename="Laporan-{{ $refNo }}.pdf"
                data-title="Laporan Kerosakan {{ $refNo }}"
                data-text="Laporan Kerosakan {{ $refNo }}: {{ $ticket->title }}"
                onclick="shareTicketPdf(this)"
                class="touch-target inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold transition cursor-pointer">
            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 12v7a2 2 0 002 2h12a2 2 0 002-2v-7M16 6l-4-4-4 4M12 2v13"/>
            </svg>
            <span id="share-pdf-label">Kongsi PDF</span>
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <div class="text-xs text-slate-500">
                    {{ $ticket->block?->name }}
                    @if($ticket->unit) &bull; Unit {{ $ticket->unit->unit_code }} @endif
                    &bull; {{ $ticket->category }}
                </div>
                <h2 class="text-xl font-bold text-slate-900 mt-1">{{ $ticket->title }}</h2>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-teal-100 text-teal-800">
                {{ $ticket->statusLabel() }}
            </span>
        </div>

        <p class="text-sm text-slate-700">{{ $ticket->description }}</p>

        <div class="text-xs text-slate-500">
            Dilaporkan oleh <strong>{{ $ticket->user->name }}</strong> pada {{ $ticket->created_at->format('d/m/Y H:i') }}
            @if($ticket->location_detail) &bull; Lokasi: {{ $ticket->location_detail }} @endif
        </div>

        @php
            $imageAttachments = $ticket->attachments->where('file_type', 'image');
            $videoAttachment = $ticket->attachments->firstWhere('file_type', 'video');
        @endphp

        @if($imageAttachments->isNotEmpty())
            <div class="pt-2 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2.5">
                @foreach($imageAttachments as $att)
                    <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" rel="noopener">
                        <img src="{{ asset('storage/' . $att->file_path) }}" alt="Gambar kerosakan" class="w-full h-32 object-cover rounded-xl border border-slate-200 hover:border-teal-500 transition">
                    </a>
                @endforeach
            </div>
        @elseif($ticket->photo_path)
            <div class="pt-2">
                <img src="{{ asset('storage/' . $ticket->photo_path) }}" alt="Gambar kerosakan" class="max-h-72 rounded-xl border border-slate-200">
            </div>
        @endif

        @if($videoAttachment)
            <div class="pt-3">
                <div class="text-xs font-semibold text-slate-600 mb-1.5">
                    Video Lampiran @if($videoAttachment->duration_seconds) ({{ $videoAttachment->duration_seconds }} saat) @endif
                </div>
                <video controls playsinline class="w-full max-w-xl rounded-xl border border-slate-200 bg-black">
                    <source src="{{ asset('storage/' . $videoAttachment->file_path) }}">
                    Pelayar anda tidak menyokong paparan video.
                </video>
            </div>
        @endif
    </div>

    {{-- Timeline --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <h3 class="text-base font-bold text-slate-900 mb-4">Garis Masa Tindakan (Timeline)</h3>
        <ol class="relative border-s-2 border-teal-200 ms-3 space-y-5">
            @foreach($ticket->updates as $upd)
                <li class="ms-5">
                    <span class="absolute -start-2.5 w-4 h-4 rounded-full bg-teal-600 ring-4 ring-white"></span>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span class="font-semibold text-teal-800">
                            {{ \App\Models\MaintenanceTicket::STATUS_LABELS[$upd->status_to] ?? $upd->status_to }}
                        </span>
                        <span>&bull;</span>
                        <span>{{ $upd->created_at->format('d/m/Y H:i') }}</span>
                        <span>&bull;</span>
                        <span>oleh {{ $upd->user->name }}</span>
                    </div>
                    @if($upd->notes)
                        <p class="text-sm text-slate-800 mt-1">{{ $upd->notes }}</p>
                    @endif
                    @if($upd->photo_path)
                        <img src="{{ asset('storage/' . $upd->photo_path) }}" alt="Bukti tindakan" class="mt-2 max-h-48 rounded-lg border border-slate-200">
                    @endif
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Staff Status Update --}}
    @if($user->isStaff() && $user->canManageBlock($ticket->block_id))
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-3">Kemas Kini Status Tindakan</h3>
            <form method="POST" action="{{ route('tickets.status', $ticket) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Status Baharu</label>
                        <select name="status" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                            @foreach(\App\Models\MaintenanceTicket::STATUS_LABELS as $key => $label)
                                <option value="{{ $key }}" @selected($ticket->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Foto Bukti (Opsyenal)</label>
                        <input name="photo" type="file" accept="image/*" class="text-sm text-slate-600">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Tindakan</label>
                    <textarea name="notes" rows="2" required placeholder="Nyatakan tindakan yang diambil..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm cursor-pointer">
                    Simpan Kemas Kini
                </button>
            </form>
        </section>
    @endif
</div>

<script>
async function shareTicketPdf(btn) {
    const label = document.getElementById('share-pdf-label');
    const url = btn.dataset.url;
    const filename = btn.dataset.filename || 'laporan.pdf';
    const title = btn.dataset.title || 'Laporan Kerosakan';
    const text = btn.dataset.text || title;

    if (btn.disabled) return;
    btn.disabled = true;
    const oldText = label ? label.textContent : '';
    if (label) label.textContent = 'Menjana PDF...';

    try {
        const res = await fetch(url, { credentials: 'same-origin' });
        if (!res.ok) throw new Error('HTTP ' + res.status);

        const blob = await res.blob();
        const file = new File([blob], filename, { type: 'application/pdf' });

        if (navigator.canShare && navigator.canShare({ files: [file] })) {
            await navigator.share({
                files: [file],
                title: title,
                text: text,
            });
            return;
        }

        // Fallback untuk pelayar desktop: muat turun terus fail PDF
        const objectUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = objectUrl;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(objectUrl), 15000);
    } catch (err) {
        // Jika pengguna batalkan dialog kongsi, abaikan
        if (err && err.name === 'AbortError') return;
        alert('Gagal menjana atau berkongsi fail PDF. Sila cuba lagi.');
    } finally {
        btn.disabled = false;
        if (label) label.textContent = oldText || 'Kongsi PDF';
    }
}
</script>
@endsection
