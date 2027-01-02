@extends('layouts.app')
@section('title', $user->isSuperadmin() ? 'Analitik Global — Superadmin' : (($viewMode ?? '') === 'manage' ? 'Pengurusan — ' . ($rkat->name ?? 'RKAT') : 'Utama — ' . ($rkat->name ?? 'RKAT Desa Setia Wira')))
@section('page_title', $user->isSuperadmin() ? 'Analitik Global' : (($viewMode ?? '') === 'manage' ? ($user->role === 'admin' ? 'Mod Admin — ' : 'Mod Pengurus — ') . ($rkat->name ?? '') : ($rkat->name ?? 'Desa Setia Wira')))

@section('content')
@if($user->isSuperadmin())
    @include('partials.superadmin-analytics')
@elseif(($viewMode ?? 'resident') === 'manage')
    @include('partials.staff-dashboard')
@else
<div class="space-y-6">
    {{-- Hero / Resident Identity Card --}}
    <div class="rounded-2xl bg-gradient-to-r from-teal-700 to-slate-900 text-white p-5 md:p-6 shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/15 text-xs font-medium mb-2">
                    <span>{{ $rkat->name ?? 'Desa Setia Wira' }}</span>
                    @if($unit)
                        <span>&bull;</span>
                        <span>Unit {{ $unit->unit_code }}</span>
                    @endif
                </div>
                <h2 class="text-xl md:text-2xl font-bold">{{ $user->name }}</h2>
                <p class="text-sm text-teal-100/90 mt-0.5">
                    @if($user->rank_grade)
                        {{ $user->rank_grade }} &bull;
                    @endif
                    @if($unit)
                        {{ $block->name }} (Tingkat {{ $unit->floor }}, Pintu {{ $unit->door }})
                    @else
                        Peranan: {{ strtoupper($user->role) }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('tickets.index') }}" class="touch-target inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white text-teal-900 font-semibold text-sm hover:bg-teal-50 transition">
                    + Lapor Kerosakan
                </a>
                <a href="{{ route('polls.index') }}" class="touch-target inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white/15 text-white font-semibold text-sm hover:bg-white/25 transition">
                    Lihat Undian ({{ $openPolls->count() + ($openAjkElectionsCount ?? 0) }})
                </a>
            </div>
        </div>
    </div>

    {{-- Staff Overview: Blocks A-J --}}
    @if($user->isStaff())
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ringkasan Blok A–J ({{ $rkat->name }})</h3>
                    <p class="text-xs text-slate-500">Fokus semasa: Blok J. Blok A–I sedia untuk import data penghuni.</p>
                </div>
                <a href="{{ route('blocks.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Urus Semua &rarr;</a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach($blocks as $blk)
                    <a href="{{ $user->canManageBlock($blk->id) ? route('blocks.show', $blk) : '#' }}"
                       class="rounded-xl border p-3.5 transition {{ $blk->units_count > 0 ? 'border-teal-200 bg-teal-50/40 hover:border-teal-400' : 'border-slate-200 bg-slate-50/60 opacity-80' }}">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900">{{ $blk->name }}</span>
                            @if($blk->units_count > 0)
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            @endif
                        </div>
                        @if($blk->units_count > 0)
                            <div class="mt-2 text-xs text-slate-600">
                                <div><strong class="text-slate-900">{{ $blk->occupied_units_count }}</strong> dihuni</div>
                                <div>{{ $blk->vacant_units_count }} kosong / {{ $blk->units_count }} unit</div>
                            </div>
                        @else
                            <div class="mt-2 text-xs text-slate-400">Data kosong</div>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Active Polls / AJK Election --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Undian Aktif</h3>
                <a href="{{ route('polls.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Senarai Undian &rarr;</a>
            </div>
            @forelse(($ajkElections ?? collect()) as $elec)
                @php
                    $elecVoted = (int) (($ajkElectionVotesByElection ?? collect())->get($elec->id) ?? 0);
                    $elecDone = $elec->positions_count > 0 && $elecVoted >= $elec->positions_count;
                    $elecUrl = ($elecDone || ! $elec->isOpen())
                        ? route('polls.show', $elec) . '#keputusan-semasa'
                        : route('polls.show', $elec);
                @endphp
                <a href="{{ $elecUrl }}"
                   class="block p-3.5 rounded-xl border border-teal-300 bg-teal-50/40 hover:border-teal-500 transition mb-2.5 last:mb-0">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-bold text-sm text-slate-900 leading-snug">{{ $elec->title }}</div>
                        @if($elecDone)
                            <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-600 text-white">
                                Keputusan
                            </span>
                        @else
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-medium {{ $elec->isOpen() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $elec->isOpen() ? 'Dibuka' : 'Ditutup' }}
                            </span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-600 mt-1.5">
                        {{ $elec->block?->name ?? 'Blok' }} &bull; Kemajuan anda: <strong class="{{ $elecDone ? 'text-emerald-700' : 'text-teal-800' }}">{{ $elecVoted }} / {{ $elec->positions_count }}</strong> jawatan
                        &bull; {{ $elec->candidates_count }} calon
                    </div>
                </a>
            @empty
                <p class="text-sm text-slate-500">Tiada undian aktif buat masa ini.</p>
            @endforelse
        </section>

        {{-- Recent Maintenance Tickets --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900">Laporan Kerosakan Terkini</h3>
                <a href="{{ route('tickets.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Lihat Semua &rarr;</a>
            </div>
            @forelse($recentTickets as $ticket)
                <a href="{{ route('tickets.show', $ticket) }}" class="block p-3.5 rounded-xl border border-slate-200 hover:border-teal-400 transition mb-2.5 last:mb-0">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-semibold text-sm text-slate-900">{{ $ticket->title }}</div>
                        <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700">
                            {{ $ticket->statusLabel() }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        {{ $ticket->unit?->unit_code ?? $ticket->block?->name }} &bull; {{ $ticket->created_at->diffForHumans() }}
                    </div>
                </a>
            @empty
                <p class="text-sm text-slate-500">Tiada laporan kerosakan direkodkan.</p>
            @endforelse
        </section>
    </div>

    {{-- AJK Block Directory --}}
    @if($block && $blockCommittees->isNotEmpty())
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-3">Barisan AJK {{ $block->name }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($blockCommittees as $item)
                    <div class="rounded-xl border border-slate-200 p-3.5 flex items-center gap-3">
                        @if($item->user->avatar_path)
                            <img src="{{ asset('storage/' . $item->user->avatar_path) }}" alt="{{ $item->user->name }}"
                                 data-lightbox-src="{{ asset('storage/' . $item->user->avatar_path) }}"
                                 data-lightbox-title="{{ $item->user->name }}"
                                 data-lightbox-subtitle="{{ $item->role->name }}{{ $item->user->currentOccupancy?->unit ? ' • Unit ' . $item->user->currentOccupancy->unit->unit_code : '' }}"
                                 class="w-11 h-11 rounded-full object-cover border border-teal-200 shrink-0 cursor-zoom-in active:scale-95 transition">
                        @else
                            <div class="w-10 h-10 rounded-full bg-teal-100 text-teal-800 font-bold flex items-center justify-center shrink-0">
                                {{ mb_substr($item->user->name, 0, 1) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-teal-700">{{ $item->role->name }}</div>
                            <div class="text-sm font-medium text-slate-900 truncate">{{ $item->user->name }}</div>
                            @if($item->user->currentOccupancy?->unit)
                                <div class="text-xs text-slate-500">Unit {{ $item->user->currentOccupancy->unit->unit_code }}</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endif
@endsection
