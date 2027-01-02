@extends('layouts.app')
@section('title', 'Pengurusan Rumah — ' . ($blocks->count() === 1 ? $blocks->first()->name : 'Blok Diurus'))
@section('page_title', 'Pengurusan Rumah')

@section('content')
<div class="space-y-5">
    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3">
        <a href="{{ route('manager.houses', array_filter(['block_id' => $selectedBlockId])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'all' ? 'border-slate-900 ring-1 ring-slate-900/10' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-slate-400 transition">
            <div class="text-[11px] font-medium text-slate-500">Jumlah Rumah</div>
            <div class="text-xl font-extrabold text-slate-900 mt-0.5">{{ $stats['total'] }}</div>
        </a>
        <a href="{{ route('manager.houses', array_filter(['block_id' => $selectedBlockId, 'filter' => 'occupied'])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'occupied' ? 'border-teal-600 ring-1 ring-teal-500/20' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-teal-400 transition">
            <div class="text-[11px] font-medium text-slate-500">Dihuni</div>
            <div class="text-xl font-extrabold text-teal-700 mt-0.5">{{ $stats['occupied'] }}</div>
        </a>
        <a href="{{ route('manager.houses', array_filter(['block_id' => $selectedBlockId, 'filter' => 'vacant'])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'vacant' ? 'border-amber-500 ring-1 ring-amber-400/20' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-amber-400 transition">
            <div class="text-[11px] font-medium text-slate-500">Kosong</div>
            <div class="text-xl font-extrabold text-amber-600 mt-0.5">{{ $stats['vacant'] }}</div>
        </a>
        <a href="{{ route('manager.houses', array_filter(['block_id' => $selectedBlockId, 'filter' => 'tkr_this_year'])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'tkr_this_year' ? 'border-rose-600 ring-1 ring-rose-500/20' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-rose-400 transition">
            <div class="text-[11px] font-medium text-slate-500">TKR {{ $stats['current_year'] }}</div>
            <div class="text-xl font-extrabold text-rose-600 mt-0.5">{{ $stats['tkr_this_year'] }}</div>
        </a>
        <a href="{{ route('manager.houses', array_filter(['block_id' => $selectedBlockId, 'filter' => 'tkr_expired'])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'tkr_expired' ? 'border-rose-700 ring-1 ring-rose-600/20' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-rose-500 transition">
            <div class="text-[11px] font-medium text-slate-500">TKR Tamat</div>
            <div class="text-xl font-extrabold text-rose-800 mt-0.5">{{ $stats['tkr_expired'] }}</div>
        </a>
        <a href="{{ route('manager.houses', array_filter(['block_id' => $selectedBlockId, 'filter' => 'missing_dates'])) }}"
           class="bg-white rounded-2xl border {{ $filter === 'missing_dates' ? 'border-sky-600 ring-1 ring-sky-500/20' : 'border-slate-200' }} p-3.5 shadow-xs hover:border-sky-400 transition">
            <div class="text-[11px] font-medium text-slate-500">Belum TMR/TKR</div>
            <div class="text-xl font-extrabold text-slate-700 mt-0.5">{{ $stats['missing_dates'] }}</div>
        </a>
    </div>

    {{-- Search, Block & Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
        <form method="GET" action="{{ route('manager.houses') }}" class="flex flex-wrap gap-2.5">
            @if($blocks->count() > 1)
                <select name="block_id" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Blok</option>
                    @foreach($blocks as $blk)
                        <option value="{{ $blk->id }}" @selected($selectedBlockId === $blk->id)>{{ $blk->name }}</option>
                    @endforeach
                </select>
            @endif
            <select name="filter" class="touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="all" @selected($filter === 'all')>Semua Rumah</option>
                <option value="occupied" @selected($filter === 'occupied')>Dihuni</option>
                <option value="vacant" @selected($filter === 'vacant')>Rumah Kosong</option>
                <option value="tkr_this_year" @selected($filter === 'tkr_this_year')>Tamat TKR {{ $stats['current_year'] }}</option>
                <option value="tkr_expired" @selected($filter === 'tkr_expired')>TKR Sudah Tamat</option>
                <option value="missing_dates" @selected($filter === 'missing_dates')>Belum Isi TMR/TKR</option>
            </select>
            <input name="q" type="text" value="{{ $search }}" placeholder="Cari unit (J-10-6), nama, no. tentera..."
                   class="flex-1 min-w-[180px] touch-target rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
                Tapis
            </button>
        </form>

        @if($activeBlockForImport)
            <details class="pt-2 border-t border-slate-100">
                <summary class="text-xs font-semibold text-teal-700 cursor-pointer">+ Import Senarai Rumah Excel ({{ $activeBlockForImport->name }})</summary>
                <form method="POST" action="{{ route('blocks.import', $activeBlockForImport) }}" enctype="multipart/form-data" class="mt-2.5 flex flex-wrap items-center gap-2">
                    @csrf
                    <input name="excel_file" type="file" accept=".xlsx,.xls,.csv" required class="text-xs text-slate-600">
                    <button type="submit" class="touch-target px-3.5 py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                        Import Excel
                    </button>
                </form>
            </details>
        @endif
    </div>

    {{-- Units Grid --}}
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($units as $unit)
            @php
                $occ = $unit->currentOccupancy;
                $resident = $occ?->user;
                $tkrDate = $occ?->tkr_date;
                $tmrDate = $occ?->tmr_date;
                $isExpired = $occ?->isTkrExpired() ?? false;
                $isThisYear = $occ?->isTkrThisYear() ?? false;
            @endphp
            <article class="bg-white rounded-2xl border {{ $unit->status === 'vacant' ? 'border-amber-200 bg-amber-50/30' : ($isExpired ? 'border-rose-300 bg-rose-50/20' : ($isThisYear ? 'border-amber-300' : 'border-slate-200')) }} p-4 shadow-xs flex flex-col justify-between gap-3">
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-extrabold text-base text-slate-900">{{ $unit->unit_code }}</span>
                            @if($blocks->count() > 1)
                                <span class="ml-1 text-[11px] font-medium text-slate-500">{{ $unit->block?->name }}</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center justify-end gap-1">
                            @if($unit->status === 'vacant')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">KOSONG</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">DIHUNI</span>
                                @if($isExpired)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white">TKR TAMAT</span>
                                @elseif($isThisYear)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-slate-950">TKR {{ $stats['current_year'] }}</span>
                                @endif
                            @endif
                        </div>
                    </div>

                    @if($resident)
                        <div class="flex items-center gap-3">
                            @if($resident->avatar_path)
                                <img src="{{ asset('storage/' . $resident->avatar_path) }}" alt="{{ $resident->name }}"
                                     data-lightbox-src="{{ asset('storage/' . $resident->avatar_path) }}"
                                     data-lightbox-title="{{ $resident->name }}"
                                     data-lightbox-subtitle="Unit {{ $unit->unit_code }}{{ $resident->rank_grade ? ' • ' . $resident->rank_grade : '' }}"
                                     class="w-11 h-11 rounded-full object-cover border border-slate-200 shrink-0 cursor-zoom-in active:scale-95 transition">
                            @else
                                <div class="w-11 h-11 rounded-full bg-teal-100 text-teal-800 font-bold text-sm flex items-center justify-center shrink-0">
                                    {{ mb_substr($resident->name, 0, 1) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-slate-900 leading-snug truncate">{{ $resident->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5 truncate">
                                    {{ $resident->rank_grade ?: '-' }} &bull; {{ $resident->military_ic_no ?: '-' }}
                                </div>
                                <div class="text-xs text-teal-700 font-mono mt-0.5">{{ $resident->phone_e164 ?: 'Tiada telefon' }}</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    Login terakhir: <strong class="{{ $resident->last_login_at ? 'text-emerald-700' : 'text-slate-400' }}">{{ $resident->last_login_at ? $resident->last_login_at->timezone('Asia/Kuala_Lumpur')->format('d/m/Y H:i') : 'Belum pernah' }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-50 border border-slate-100 p-2.5 text-[11px]">
                            <div>
                                <div class="text-slate-400 font-semibold uppercase tracking-wide text-[9px]">TMR (Masuk)</div>
                                <div class="font-bold text-slate-800 mt-0.5">{{ $tmrDate ? $tmrDate->format('d/m/Y') : 'Belum diisi' }}</div>
                            </div>
                            <div>
                                <div class="text-slate-400 font-semibold uppercase tracking-wide text-[9px]">TKR (Keluar)</div>
                                <div class="font-bold {{ $isExpired ? 'text-rose-700' : ($isThisYear ? 'text-amber-700' : 'text-slate-800') }} mt-0.5">
                                    {{ $tkrDate ? $tkrDate->format('d/m/Y') : 'Belum diisi' }}
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-slate-500 italic">Unit ini kosong dan sedia untuk pendaftaran penghuni baharu.</p>
                    @endif
                </div>

                <div class="pt-2.5 border-t border-slate-100 space-y-2">
                    @if($resident)
                        <details>
                            <summary class="text-xs font-semibold text-teal-700 cursor-pointer hover:underline">Kemaskini TMR / TKR</summary>
                            <form method="POST" action="{{ route('units.dates.update', $unit) }}" class="mt-2 space-y-2">
                                @csrf
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">TMR</label>
                                        <input name="tmr_date" type="date" value="{{ $tmrDate?->toDateString() }}"
                                               class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">TKR</label>
                                        <input name="tkr_date" type="date" value="{{ $tkrDate?->toDateString() }}"
                                               class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                    </div>
                                </div>
                                <button type="submit" class="w-full py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                                    Simpan Tarikh
                                </button>
                            </form>
                        </details>

                        <form method="POST" action="{{ route('units.check-out', $unit) }}" onsubmit="return confirm('Kosongkan unit {{ $unit->unit_code }}?')">
                            @csrf
                            <button type="submit" class="w-full touch-target px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                Keluar / Kosongkan Unit
                            </button>
                        </form>
                    @else
                        <details>
                            <summary class="text-xs font-semibold text-teal-700 cursor-pointer">+ Daftar Penghuni Masuk</summary>
                            <form method="POST" action="{{ route('units.check-in', $unit) }}" class="mt-2.5 space-y-2">
                                @csrf
                                <input name="name" type="text" required placeholder="Nama Penuh" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                <div class="grid grid-cols-2 gap-2">
                                    <input name="rank_grade" type="text" placeholder="Pangkat (KPL/SJN)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <input name="military_ic_no" type="text" placeholder="No. Tentera/KP" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                </div>
                                <input name="phone" type="text" required placeholder="No. Tel (0123456789)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">TMR (Masuk)</label>
                                        <input name="tmr_date" type="date" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-600 mb-0.5">TKR (Keluar)</label>
                                        <input name="tkr_date" type="date" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                    </div>
                                </div>
                                <button type="submit" class="w-full py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold cursor-pointer">
                                    Simpan Penghuni
                                </button>
                            </form>
                        </details>
                    @endif
                </div>
            </article>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tiada unit rumah ditemui bagi tapisan ini.
            </div>
        @endforelse
    </section>

    <div>{{ $units->links() }}</div>
</div>
@endsection
