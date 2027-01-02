@extends('layouts.app')
@section('title', 'Setiausaha ' . $block->name . ' — Data Penghuni & Undian')
@section('page_title', 'Setiausaha ' . $block->name)

@section('content')
<div class="space-y-5">
    {{-- Block Switcher --}}
    @if($blocks->count() > 1)
        <form method="GET" action="{{ route('setiausaha.index') }}" class="bg-white rounded-2xl border border-slate-200 p-3.5 flex flex-wrap items-center gap-3 shadow-xs">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label for="su_block_id" class="text-xs font-semibold text-slate-700">Pilih Blok:</label>
            <select id="su_block_id" name="block_id" onchange="this.form.submit()" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($blocks as $b)
                    <option value="{{ $b->id }}" @selected($b->id === $block->id)>{{ $b->name }} ({{ $b->rkat?->name }})</option>
                @endforeach
            </select>
        </form>
    @endif

    {{-- Header Summary Card --}}
    <section class="rounded-2xl bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-semibold mb-2">
                    <span>Tugas Setiausaha</span>
                    <span>&bull;</span>
                    <span>{{ $block->name }}</span>
                </div>
                <h2 class="text-lg md:text-2xl font-bold">Urus Data Penghuni &amp; Undian</h2>
                <p class="text-xs text-teal-100/80 mt-0.5">Kemas kini maklumat penghuni (nama, pangkat, no. tentera, telefon, TMR/TKR) serta cipta, buka atau tutup sesi undian blok.</p>
            </div>
            <button type="button" onclick="openCreateElectionModal()"
                    class="touch-target px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs sm:text-sm font-bold cursor-pointer transition shrink-0">
                + Cipta Undian Baharu
            </button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-3 border-t border-white/15 text-xs">
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Penghuni</div>
                <div class="text-base font-bold mt-0.5">{{ $stats['total_residents'] }} orang</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Belum TMR/TKR</div>
                <div class="text-base font-bold text-amber-300 mt-0.5">{{ $stats['missing_dates'] }} unit</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Gambar Tamat/Tiada</div>
                <div class="text-base font-bold text-rose-300 mt-0.5">{{ $stats['no_photo'] }} orang</div>
            </div>
            <div class="rounded-xl bg-white/10 p-3">
                <div class="text-teal-100/80 text-[10px] uppercase font-semibold">Undian Dibuka</div>
                <div class="text-base font-bold text-emerald-300 mt-0.5">{{ $stats['open_elections'] }} / {{ $stats['total_elections'] }}</div>
            </div>
        </div>
    </section>

    {{-- Tab Switcher --}}
    <div class="grid grid-cols-2 gap-2 bg-slate-200/70 p-1 rounded-2xl">
        <a href="{{ route('setiausaha.index', ['block_id' => $block->id, 'tab' => 'penghuni']) }}"
           class="touch-target flex items-center justify-center gap-2 rounded-xl py-2.5 text-xs sm:text-sm font-bold transition {{ $tab === 'penghuni' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Data Penghuni</span>
        </a>
        <a href="{{ route('setiausaha.index', ['block_id' => $block->id, 'tab' => 'undian']) }}"
           class="touch-target flex items-center justify-center gap-2 rounded-xl py-2.5 text-xs sm:text-sm font-bold transition {{ $tab === 'undian' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Urus Undian (On/Off)</span>
            @if($stats['open_elections'] > 0)
                <span class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">{{ $stats['open_elections'] }}</span>
            @endif
        </a>
    </div>

    @if($tab === 'penghuni')
        {{-- Resident Filter & Search --}}
        <form method="GET" action="{{ route('setiausaha.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap gap-2.5">
            <input type="hidden" name="block_id" value="{{ $block->id }}">
            <input type="hidden" name="tab" value="penghuni">
            <select name="filter" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="all" @selected($filter === 'all')>Semua Penghuni</option>
                <option value="missing_dates" @selected($filter === 'missing_dates')>Belum Isi TMR/TKR</option>
                <option value="no_photo" @selected($filter === 'no_photo')>Gambar Tiada / Tamat</option>
            </select>
            <input name="q" type="text" value="{{ $search }}" placeholder="Cari unit (J-13-3), nama, no. tentera, telefon..."
                   class="flex-1 min-w-[180px] touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
                Cari
            </button>
        </form>

        {{-- Residents Grid --}}
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @forelse($residents as $res)
                @php
                    $occ = $res->currentOccupancy;
                    $unit = $occ?->unit;
                    $activeRoles = $res->committeeAssignments->where('is_active', true);
                    $photoExpired = $res->ownPhotoExpired();
                @endphp
                <article class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <div class="flex items-start gap-3">
                            @if($res->avatar_path)
                                <img src="{{ asset('storage/' . $res->avatar_path) }}" alt="{{ $res->name }}"
                                     data-lightbox-src="{{ asset('storage/' . $res->avatar_path) }}"
                                     data-lightbox-title="{{ $res->name }}"
                                     data-lightbox-subtitle="Unit {{ $unit?->unit_code ?? '-' }}{{ $res->rank_grade ? ' • ' . $res->rank_grade : '' }}"
                                     class="w-11 h-11 rounded-full object-cover border-2 {{ $photoExpired ? 'border-amber-400' : 'border-emerald-400' }} shrink-0 cursor-zoom-in active:scale-95 transition">
                            @else
                                <div class="w-11 h-11 rounded-full bg-amber-100 text-amber-800 font-bold text-sm flex items-center justify-center border border-dashed border-amber-400 shrink-0">
                                    {{ mb_substr($res->name, 0, 1) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-sm text-slate-900 leading-snug truncate">{{ $res->name }}</div>
                                <div class="text-xs text-slate-500">
                                    <strong class="text-slate-800">{{ $unit?->unit_code ?? '-' }}</strong>
                                    @if($res->rank_grade) &bull; {{ $res->rank_grade }} @endif
                                    @if($res->military_ic_no) &bull; <span class="font-mono">{{ $res->military_ic_no }}</span> @endif
                                </div>
                                <div class="text-[11px] text-teal-700 font-mono">{{ $res->phone_e164 ?: '-' }}</div>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5 text-[10px] font-bold">
                            @foreach($activeRoles as $ar)
                                <span class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200">{{ $ar->role?->name }}</span>
                            @endforeach
                            @if($photoExpired)
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Gambar Belum Aktif</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $res->family_members_count }} ahli keluarga</span>
                        </div>

                        <div class="text-[11px] text-slate-500 flex flex-wrap gap-x-3 gap-y-0.5">
                            <span>TMR: <strong class="text-slate-700">{{ $occ?->tmr_date ? $occ->tmr_date->format('d/m/Y') : '-' }}</strong></span>
                            <span>TKR: <strong class="{{ ($occ?->isTkrExpired() ?? false) ? 'text-rose-700' : 'text-slate-700' }}">{{ $occ?->tkr_date ? $occ->tkr_date->format('d/m/Y') : '-' }}</strong></span>
                        </div>
                    </div>

                    <button type="button"
                            data-id="{{ $res->id }}"
                            data-name="{{ $res->name }}"
                            data-unit="{{ $unit?->unit_code ?? '-' }}"
                            data-rank="{{ $res->rank_grade ?? '' }}"
                            data-ic="{{ $res->military_ic_no ?? '' }}"
                            data-phone="{{ $res->phone_e164 ?? '' }}"
                            data-tmr="{{ $occ?->tmr_date?->toDateString() ?? '' }}"
                            data-tkr="{{ $occ?->tkr_date?->toDateString() ?? '' }}"
                            onclick="openEditResidentModal(this)"
                            class="w-full touch-target px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer transition">
                        Kemaskini Data Penghuni
                    </button>
                </article>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Tiada penghuni ditemui.
                </div>
            @endforelse
        </section>

        <div>{{ $residents->links() }}</div>
    @else
        {{-- Elections Management Tab (Create / On / Off / Manage) --}}
        <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($elections as $elec)
                @php
                    $isOpen = $elec->isOpen();
                    $voters = (int) ($votersByElection->get($elec->id) ?? 0);
                @endphp
                <article class="bg-white rounded-2xl border {{ $isOpen ? 'border-emerald-300' : 'border-slate-200' }} p-5 shadow-xs flex flex-col justify-between gap-4">
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 text-[11px] font-bold">
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ $elec->year }}</span>
                                <span class="px-2.5 py-0.5 rounded-full {{ $isOpen ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $isOpen ? 'DIBUKA (ON)' : 'DITUTUP (OFF)' }}
                                </span>
                                @if($elec->isHandedOver())
                                    <span class="px-2 py-0.5 rounded-full bg-teal-100 text-teal-800">SERAH TUGAS SELESAI</span>
                                @endif
                            </div>
                            <span class="text-xs font-semibold text-slate-600">{{ $voters }} pengundi</span>
                        </div>

                        <h3 class="text-base font-bold text-slate-900 leading-snug">{{ $elec->title }}</h3>
                        <p class="text-xs text-slate-500">
                            {{ $elec->positions_count }} jawatan &bull; {{ $elec->candidates_count }} calon
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                        <form method="POST" action="{{ route('polls.status', $elec) }}" class="flex-1 min-w-[120px]">
                            @csrf
                            <button type="submit"
                                    class="w-full touch-target px-3 py-2 rounded-xl text-xs font-bold cursor-pointer transition {{ $isOpen ? 'bg-rose-700 hover:bg-rose-800 text-white' : 'bg-emerald-700 hover:bg-emerald-800 text-white' }}">
                                {{ $isOpen ? 'Tutup (OFF)' : 'Buka (ON)' }}
                            </button>
                        </form>
                        <a href="{{ route('polls.manage', $elec) }}"
                           class="touch-target px-3.5 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-950 text-xs font-bold transition">
                            Calon &amp; Jawatan
                        </a>
                        <a href="{{ route('polls.show', $elec) }}"
                           class="touch-target px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                            Lihat
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada sesi undian untuk {{ $block->name }}. Tekan <strong>+ Cipta Undian Baharu</strong> di atas.
                </div>
            @endforelse
        </section>
    @endif
</div>

{{-- Modal: Edit Resident Data --}}
<dialog id="edit-resident-modal" class="rounded-2xl p-0 max-w-lg w-[94vw] max-h-[90dvh] overflow-y-auto backdrop:bg-slate-900/60 shadow-2xl border border-slate-200 m-auto">
    <div class="sticky top-0 z-10 bg-white border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-base">Kemaskini Data Penghuni</h3>
            <p id="er-subtitle" class="text-xs text-slate-500"></p>
        </div>
        <button type="button" onclick="closeEditResidentModal()" aria-label="Tutup" class="touch-target w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">✕</button>
    </div>

    <form id="er-form" method="POST" action="" class="p-5 space-y-4">
        @csrf
        <div>
            <label for="er-name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Penuh <span class="text-rose-600">*</span></label>
            <input id="er-name" name="name" type="text" required maxlength="150"
                   oninput="this.value = this.value.toUpperCase()"
                   class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white uppercase">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="er-rank" class="block text-xs font-semibold text-slate-700 mb-1">Pangkat</label>
                <input id="er-rank" name="rank_grade" type="text" maxlength="64"
                       oninput="this.value = this.value.toUpperCase()"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white uppercase">
            </div>
            <div>
                <label for="er-ic" class="block text-xs font-semibold text-slate-700 mb-1">No. Tentera / KP</label>
                <input id="er-ic" name="military_ic_no" type="text" maxlength="64"
                       oninput="this.value = this.value.toUpperCase()"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white uppercase font-mono">
            </div>
        </div>
        <div>
            <label for="er-phone" class="block text-xs font-semibold text-slate-700 mb-1">No. Telefon WhatsApp <span class="text-rose-600">*</span></label>
            <input id="er-phone" name="phone" type="tel" required maxlength="32"
                   class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white font-mono">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="er-tmr" class="block text-xs font-semibold text-slate-700 mb-1">TMR (Tarikh Masuk)</label>
                <input id="er-tmr" name="tmr_date" type="date"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>
            <div>
                <label for="er-tkr" class="block text-xs font-semibold text-slate-700 mb-1">TKR (Tarikh Keluar)</label>
                <input id="er-tkr" name="tkr_date" type="date"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeEditResidentModal()" class="touch-target px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="touch-target px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold cursor-pointer">Simpan Data</button>
        </div>
    </form>
</dialog>

{{-- Modal: Create New Election --}}
<dialog id="create-election-modal" class="rounded-2xl p-0 max-w-lg w-[94vw] max-h-[90dvh] overflow-y-auto backdrop:bg-slate-900/60 shadow-2xl border border-slate-200 m-auto">
    <div class="sticky top-0 z-10 bg-white border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
        <div>
            <h3 class="font-bold text-slate-900 text-base">Cipta Sesi Undian Baharu</h3>
            <p class="text-xs text-slate-500">{{ $block->name }} &bull; Sedia untuk urus jawatan &amp; calon</p>
        </div>
        <button type="button" onclick="closeCreateElectionModal()" aria-label="Tutup" class="touch-target w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">✕</button>
    </div>

    <form method="POST" action="{{ route('setiausaha.elections.store') }}" class="p-5 space-y-4">
        @csrf
        <input type="hidden" name="block_id" value="{{ $block->id }}">

        <div>
            <label for="el-title" class="block text-xs font-semibold text-slate-700 mb-1">Tajuk Undian <span class="text-rose-600">*</span></label>
            <input id="el-title" name="title" type="text" required maxlength="200"
                   placeholder="UNDIAN PEMILIHAN AJK {{ strtoupper($block->name) }} 2028"
                   oninput="this.value = this.value.toUpperCase()"
                   class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white uppercase">
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="el-year" class="block text-xs font-semibold text-slate-700 mb-1">Tahun <span class="text-rose-600">*</span></label>
                <input id="el-year" name="year" type="number" required min="2025" max="2100" value="{{ now()->year + 1 }}"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
            </div>
            <div>
                <label for="el-status" class="block text-xs font-semibold text-slate-700 mb-1">Status Awal</label>
                <select id="el-status" name="status" class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="closed">Ditutup (Draf dahulu)</option>
                    <option value="open">Terus Dibuka (ON)</option>
                </select>
            </div>
        </div>

        <div>
            <label for="el-desc" class="block text-xs font-semibold text-slate-700 mb-1">Penerangan (Pilihan)</label>
            <textarea id="el-desc" name="description" rows="2" maxlength="1000"
                      placeholder="Arahan ringkas kepada pengundi blok..."
                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></textarea>
        </div>

        <label class="flex items-start gap-2.5 rounded-xl bg-teal-50 border border-teal-200 p-3 text-xs text-teal-900 cursor-pointer">
            <input type="checkbox" name="seed_default_positions" value="1" checked class="mt-0.5 accent-teal-700">
            <span>Masukkan secara automatik <strong>13 jawatan standard AJK</strong> (Ketua Blok hingga AJK Agama). Anda masih boleh tambah/buang jawatan selepas ini.</span>
        </label>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" onclick="closeCreateElectionModal()" class="touch-target px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold cursor-pointer">Batal</button>
            <button type="submit" class="touch-target px-5 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold cursor-pointer">Cipta Undian</button>
        </div>
    </form>
</dialog>

@php
    $suResBaseUrl = url('/setiausaha/penghuni');
@endphp
<script>
const SU_RES_BASE = @json($suResBaseUrl);

function openEditResidentModal(btn) {
    document.getElementById('er-form').action = `${SU_RES_BASE}/${btn.dataset.id}`;
    document.getElementById('er-subtitle').textContent = `Unit ${btn.dataset.unit}`;
    document.getElementById('er-name').value = btn.dataset.name || '';
    document.getElementById('er-rank').value = btn.dataset.rank || '';
    document.getElementById('er-ic').value = btn.dataset.ic || '';
    document.getElementById('er-phone').value = btn.dataset.phone || '';
    document.getElementById('er-tmr').value = btn.dataset.tmr || '';
    document.getElementById('er-tkr').value = btn.dataset.tkr || '';
    document.getElementById('edit-resident-modal')?.showModal();
}

function closeEditResidentModal() {
    document.getElementById('edit-resident-modal')?.close();
}

function openCreateElectionModal() {
    document.getElementById('create-election-modal')?.showModal();
}

function closeCreateElectionModal() {
    document.getElementById('create-election-modal')?.close();
}
</script>
@endsection
