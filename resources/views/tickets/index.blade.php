@extends('layouts.app')
@section('title', 'Laporan Kerosakan — RKAT Desa Setia Wira')
@section('page_title', 'Laporan Kerosakan')

@section('content')
<div class="space-y-6">
    {{-- Submit New Ticket (Not for Superadmin) --}}
    @if(!$user->isSuperadmin())
        <details class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs" open>
        <summary class="font-bold text-slate-900 cursor-pointer touch-target flex items-center justify-between">
            <span>+ Hantar Laporan Kerosakan Baharu</span>
            @if($currentUnit)
                <span class="text-xs font-medium text-teal-700">Unit {{ $currentUnit->unit_code }}</span>
            @endif
        </summary>

        <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tajuk Kerosakan</label>
                    <input name="title" type="text" required placeholder="Contoh: Paip sinki dapur bocor"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                    <select name="category" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        <option value="Paip & Air">Paip &amp; Air</option>
                        <option value="Elektrik">Elektrik</option>
                        <option value="Struktur & Pintu">Struktur &amp; Pintu</option>
                        <option value="Kawasan Awam / Lif">Kawasan Awam / Lif</option>
                        <option value="Am">Am</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @if(!$currentUnit)
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Blok</label>
                        <select name="block_id" required class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                            @foreach($blocks as $blk)
                                <option value="{{ $blk->id }}" @selected($blk->code === 'J')>{{ $blk->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi Terperinci</label>
                    <input name="location_detail" type="text" value="{{ $currentUnit ? 'Unit ' . $currentUnit->unit_code : '' }}"
                           placeholder="Contoh: Bilik air utama / Koridor"
                           class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tahap Keterukan</label>
                    <select name="severity" class="w-full touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        <option value="low">Rendah</option>
                        <option value="medium" selected>Sederhana</option>
                        <option value="high">Tinggi</option>
                        <option value="urgent">Kecemasan</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Penerangan Kerosakan</label>
                <textarea name="description" rows="3" required placeholder="Nyatakan butiran kerosakan dengan jelas..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Gambar Kerosakan (Opsyenal, maks 4MB)</label>
                <input name="photo" type="file" accept="image/*" class="text-sm text-slate-600">
            </div>

            <button type="submit" class="touch-target px-5 py-2.5 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm cursor-pointer">
                Hantar Laporan
            </button>
        </form>
    </details>
    @endif

    {{-- Tickets List --}}
    <div class="space-y-3">
        @forelse($tickets as $ticket)
            <a href="{{ route('tickets.show', $ticket) }}" class="block bg-white rounded-2xl border border-slate-200 p-4 hover:border-teal-400 transition shadow-xs">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                            <span class="font-semibold text-slate-700">{{ $ticket->unit?->unit_code ?? $ticket->block?->name }}</span>
                            <span>&bull;</span>
                            <span>{{ $ticket->category }}</span>
                            <span>&bull;</span>
                            <span>{{ $ticket->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <h3 class="font-bold text-slate-900 truncate">{{ $ticket->title }}</h3>
                        <p class="text-xs text-slate-600 mt-1 line-clamp-2">{{ $ticket->description }}</p>
                    </div>
                    <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-semibold
                        {{ $ticket->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($ticket->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ $ticket->statusLabel() }}
                    </span>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tiada laporan kerosakan direkodkan.
            </div>
        @endforelse
    </div>

    <div>{{ $tickets->links() }}</div>
</div>
@endsection
