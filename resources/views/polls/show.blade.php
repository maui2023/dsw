@extends('layouts.app')
@section('title', $election->title . ' — RKAT')
@section('page_title', 'Undian ' . ($election->block?->name ?? '') . ' ' . $election->year)

@section('content')
<div class="space-y-6">
    {{-- Back to Election List --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('polls.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-teal-700 hover:underline">
            &larr; Kembali ke Senarai Undian
            @if(($totalAccessibleElections ?? 0) > 1)
                <span class="px-2 py-0.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200 text-[11px] font-bold">
                    {{ $totalAccessibleElections }}
                </span>
            @endif
        </a>

        @if(($otherPendingCount ?? 0) > 0)
            <a href="{{ route('polls.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold hover:bg-amber-100 transition">
                <span>{{ $otherPendingCount }} undian lain belum selesai</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        @endif
    </div>

    {{-- Election Hero Card --}}
    <section class="rounded-2xl bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="space-y-1.5 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                    <span class="px-2.5 py-0.5 rounded-full bg-white/15">{{ $election->block?->name ?? 'Blok' }} Sahaja</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-teal-100">{{ $election->year }}</span>
                    <span class="px-2.5 py-0.5 rounded-full {{ $election->isOpen() ? 'bg-emerald-500/25 text-emerald-100 border border-emerald-400/40' : 'bg-rose-500/25 text-rose-100 border border-rose-400/40' }}">
                        {{ $election->isOpen() ? 'DIBUKA' : 'DITUTUP' }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-white/10 text-teal-100">{{ $uniqueVoters }} Pengundi</span>
                </div>
                <h2 class="text-lg md:text-2xl font-bold leading-snug">{{ $election->title }}</h2>
                @if($election->description)
                    <p class="text-xs md:text-sm text-teal-100/85">{{ $election->description }}</p>
                @endif
            </div>

            @if($canManage)
                <a href="{{ route('polls.manage', $election) }}"
                   class="touch-target inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs sm:text-sm transition shrink-0">
                    <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                    <span>Urus Undian (AJK)</span>
                </a>
            @endif
        </div>

        {{-- Voter Progress & CTA --}}
        @if($canVote && $totalPositions > 0)
            @php $pct = round(($completedCount / $totalPositions) * 100); @endphp
            <div class="pt-3 border-t border-white/15 space-y-3">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-teal-100">Kemajuan Undian Anda</span>
                    <span class="font-bold">{{ $completedCount }} / {{ $totalPositions }} jawatan ({{ $pct }}%)</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-white/15 overflow-hidden">
                    <div class="h-full bg-teal-400 rounded-full transition-all" style="width: {{ $pct }}%"></div>
                </div>

                @if($election->isOpen() && !$isCompleted)
                    <div class="pt-1 flex flex-wrap items-center gap-3">
                        <a href="{{ route('polls.vote', $election) }}"
                           class="touch-target inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold text-sm transition shadow-sm">
                            <span>{{ $completedCount > 0 ? 'Teruskan Undian (' . ($completedCount + 1) . '/' . $totalPositions . ')' : 'Mula Mengundi' }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        @if($nextPosition)
                            <span class="text-xs text-teal-100/90">Seterusnya: <strong>{{ $nextPosition->name }}</strong></span>
                        @endif
                    </div>
                @elseif($isCompleted)
                    <div class="pt-1 flex flex-wrap items-center gap-2.5">
                        <a href="#keputusan-semasa"
                           class="touch-target inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm transition shadow-sm">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span>Keputusan</span>
                        </a>
                        @if(($otherPendingCount ?? 0) > 0)
                            <a href="{{ route('polls.index') }}"
                               class="touch-target inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs sm:text-sm transition">
                                <span>Pilih Undian Lain ({{ $otherPendingCount }})</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                        <span class="text-xs text-emerald-100/95 font-medium">
                            Selesai mengundi kesemua {{ $totalPositions }} jawatan. Terima kasih!
                        </span>
                    </div>
                @elseif(!$election->isOpen())
                    <div class="pt-1 flex flex-wrap items-center gap-2.5">
                        <a href="#keputusan-semasa"
                           class="touch-target inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm transition shadow-sm">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span>Keputusan</span>
                        </a>
                        <span class="text-xs text-rose-100/90 font-medium">Undian telah ditutup.</span>
                    </div>
                @endif
            </div>
        @elseif(!$canVote)
            <div class="pt-3 border-t border-white/15 flex flex-wrap items-center justify-between gap-2 text-xs text-teal-100/85">
                <span>Paparan pemantauan sahaja — pengundian dikhaskan untuk penghuni semasa <strong>{{ $election->block?->name ?? 'blok berkenaan' }}</strong>.</span>
                @if($canSeeResults)
                    <a href="#keputusan-semasa"
                       class="touch-target inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition shrink-0">
                        <span>Keputusan</span>
                    </a>
                @endif
            </div>
        @endif
    </section>

    {{-- Summary of My Ballot --}}
    @if($myVotes->isNotEmpty())
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-base font-bold text-slate-900">Pilihan Undian Anda</h3>
                <span class="text-xs font-semibold text-teal-700">{{ $myVotes->count() }} / {{ $totalPositions }} dipilih</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                @foreach($election->positions as $pos)
                    @php $vote = $myVotes->get($pos->id); @endphp
                    <div class="rounded-xl border {{ $vote ? 'border-teal-200 bg-teal-50/40' : 'border-dashed border-slate-300 bg-slate-50/60' }} p-3 flex items-center gap-3">
                        @if($vote && $vote->candidate?->user)
                            @php $cu = $vote->candidate->user; @endphp
                            @if($cu->avatar_path)
                                <img src="{{ asset('storage/' . $cu->avatar_path) }}" alt="{{ $cu->name }}" class="w-10 h-10 rounded-full object-cover border border-teal-300 shrink-0">
                            @else
                                <div class="w-10 h-10 rounded-full bg-teal-100 text-teal-800 font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ mb_substr($cu->name, 0, 1) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-700 truncate">{{ $pos->name }}</div>
                                <div class="text-xs font-bold text-slate-900 truncate">{{ $cu->rank_grade }} {{ $cu->name }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">
                                    {{ $cu->military_ic_no ?: '-' }}
                                    @if($cu->currentOccupancy?->unit) &bull; {{ $cu->currentOccupancy->unit->unit_code }} @endif
                                </div>
                            </div>
                        @else
                            <div class="w-10 h-10 rounded-full bg-slate-200 text-slate-500 font-bold text-xs flex items-center justify-center shrink-0">?</div>
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ $pos->name }}</div>
                                <div class="text-xs text-slate-400">Belum diundi</div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Candidate List Preview (when user hasn't finished voting & cannot see results yet) --}}
    @if(!$canSeeResults)
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-base font-bold text-slate-900">Senarai Calon Terpilih ({{ $election->candidates->count() }})</h3>
                <span class="text-[11px] text-slate-500">Keputusan dibuka selepas anda selesai mengundi.</span>
            </div>
            <div class="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-2 sm:gap-3">
                @foreach($election->candidates as $cand)
                    @php $cu = $cand->user; @endphp
                    @if($cu)
                        <div class="rounded-xl border border-slate-200 p-2 text-center bg-slate-50/40 flex flex-col items-center">
                            @if($cu->avatar_path)
                                <img src="{{ asset('storage/' . $cu->avatar_path) }}" alt="{{ $cu->name }}" class="w-12 h-12 sm:w-14 sm:h-14 rounded-full object-cover border border-slate-200 mb-1.5">
                            @else
                                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-teal-100 text-teal-800 font-bold text-sm flex items-center justify-center border border-teal-200 mb-1.5">
                                    {{ mb_substr($cu->name, 0, 1) }}
                                </div>
                            @endif
                            <div class="text-[10px] sm:text-xs font-bold text-slate-900 leading-tight line-clamp-2 w-full">
                                {{ $cu->rank_grade }} {{ $cu->name }}
                            </div>
                            <div class="text-[9px] sm:text-[10px] text-slate-500 font-mono mt-0.5">{{ $cu->military_ic_no ?: '-' }}</div>
                            <div class="text-[9px] sm:text-[10px] font-semibold text-teal-700 mt-0.5">
                                {{ $cu->currentOccupancy?->unit?->unit_code ?? '-' }}
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    @else
        {{-- Live Results Section --}}
        <section id="keputusan-semasa" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base font-bold text-slate-900">Keputusan Undian Semasa</h3>
                        @if($election->isOpen())
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Live
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase tracking-wider">
                                Muktamad
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500">Jumlah pengundi unik: <strong>{{ $uniqueVoters }}</strong> orang penghuni {{ $election->block?->name ?? 'blok berkenaan' }}.</p>
                </div>

                <button type="button" onclick="window.location.href='{{ route('polls.show', $election) }}#keputusan-semasa'; window.location.reload();"
                        class="touch-target inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer transition shrink-0">
                    <svg class="w-3.5 h-3.5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Segar Semula</span>
                </button>
            </div>

            {{-- Unique Winner Rule Info --}}
            <div class="rounded-xl bg-teal-50/70 border border-teal-200/80 px-3.5 py-2.5 text-xs text-teal-900">
                <strong>Peraturan Pemenang Unik (1 Calon = 1 Jawatan):</strong>
                Jika calon undi tertinggi telah pun memenangi jawatan terdahulu, jawatan tersebut jatuh secara automatik kepada penerima undi ke-2 tertinggi (atau ke-3 dan seterusnya) yang belum memenangi sebarang jawatan.
            </div>

            {{-- Summary of Effective Winners --}}
            @if(collect($resultsByPosition)->contains(fn ($r) => $r['winner'] !== null))
                <div class="space-y-2.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Barisan Pemenang Semasa (Tanpa Pertindihan)</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($resultsByPosition as $row)
                            @php
                                $pos = $row['position'];
                                $winner = $row['winner'];
                            @endphp
                            <div class="rounded-xl border {{ $winner ? 'border-emerald-200 bg-emerald-50/40' : 'border-dashed border-slate-300 bg-slate-50/60' }} p-3 flex items-center gap-3">
                                @if($winner)
                                    @php $wu = $winner['user']; @endphp
                                    @if($wu->avatar_path)
                                        <img src="{{ asset('storage/' . $wu->avatar_path) }}" alt="{{ $wu->name }}" class="w-10 h-10 rounded-full object-cover border border-emerald-300 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ mb_substr($wu->name, 0, 1) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 truncate">{{ $loop->iteration }}. {{ $pos->name }}</span>
                                            @if($row['is_shifted'])
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-bold leading-none">
                                                    Ke-{{ $row['winner_raw_rank'] }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs font-bold text-slate-900 truncate">{{ $wu->rank_grade }} {{ $wu->name }}</div>
                                        <div class="text-[10px] text-slate-500">
                                            <span class="font-mono">{{ $wu->currentOccupancy?->unit?->unit_code ?? '-' }}</span>
                                            &bull; <strong class="text-emerald-800">{{ $winner['votes'] }} undi</strong> ({{ $winner['pct'] }}%)
                                        </div>
                                    </div>
                                @else
                                    <div class="w-10 h-10 rounded-full bg-slate-200 text-slate-500 font-bold text-xs flex items-center justify-center shrink-0">&mdash;</div>
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">{{ $loop->iteration }}. {{ $pos->name }}</div>
                                        <div class="text-xs text-slate-400">
                                            {{ $row['total_votes'] > 0 ? 'Tiada calon baharu layak' : 'Belum ada undian' }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Detailed Breakdown per Position --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($resultsByPosition as $row)
                    @php
                        $pos = $row['position'];
                        $displayLimit = max(5, ($row['winner_index'] ?? -1) + 1);
                        $visibleRanked = array_slice($row['ranked'], 0, $displayLimit);
                        $hiddenRanked = array_slice($row['ranked'], $displayLimit);
                    @endphp
                    <div class="rounded-xl border border-slate-200 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-sm font-bold text-slate-900">{{ $loop->iteration }}. {{ $pos->name }}</h4>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 shrink-0">
                                {{ $row['total_votes'] }} undi
                            </span>
                        </div>

                        @if(count($row['ranked']) === 0)
                            <p class="text-xs text-slate-400">Belum ada undian untuk jawatan ini.</p>
                        @else
                            @if($row['winner'] === null)
                                <div class="rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1.5 text-[11px] text-amber-900">
                                    Semua calon yang menerima undi telah pun memegang jawatan terdahulu.
                                </div>
                            @elseif($row['is_shifted'])
                                <div class="rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1.5 text-[11px] text-amber-900">
                                    Calon undi lebih tinggi telah memenangi jawatan terdahulu &mdash; jawatan dialihkan kepada penerima undi <strong>ke-{{ $row['winner_raw_rank'] }} tertinggi</strong>.
                                </div>
                            @endif

                            <div class="space-y-2.5">
                                @foreach($visibleRanked as $entry)
                                    @php
                                        $eu = $entry['user'];
                                        $isWinner = $entry['is_winner'];
                                        $isSkipped = $entry['is_skipped'];
                                    @endphp
                                    <div class="space-y-1 {{ $isWinner ? 'rounded-lg bg-emerald-50/70 border border-emerald-200 p-2' : ($isSkipped ? 'opacity-70' : '') }}">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <div class="flex items-center gap-2 min-w-0">
                                                @if($eu->avatar_path)
                                                    <img src="{{ asset('storage/' . $eu->avatar_path) }}" alt="{{ $eu->name }}" class="w-7 h-7 rounded-full object-cover shrink-0 border {{ $isWinner ? 'border-emerald-400' : 'border-slate-200' }}">
                                                @else
                                                    <div class="w-7 h-7 rounded-full {{ $isWinner ? 'bg-emerald-200 text-emerald-900' : 'bg-teal-100 text-teal-800' }} font-bold text-[10px] flex items-center justify-center shrink-0">
                                                        {{ mb_substr($eu->name, 0, 1) }}
                                                    </div>
                                                @endif
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="font-semibold truncate {{ $isWinner ? 'text-emerald-900' : ($isSkipped ? 'text-slate-500 line-through decoration-slate-400' : 'text-slate-900') }}">
                                                            #{{ $entry['raw_rank'] }} {{ $eu->rank_grade }} {{ $eu->name }}
                                                        </span>
                                                        @if($isWinner)
                                                            <span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[9px] font-bold uppercase leading-none shrink-0">
                                                                Pemenang{{ $entry['raw_rank'] > 1 ? ' (Ke-' . $entry['raw_rank'] . ')' : '' }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[10px] text-slate-500 font-mono">
                                                        {{ $eu->military_ic_no ?: '-' }} &bull; {{ $eu->currentOccupancy?->unit?->unit_code ?? '-' }}
                                                    </div>
                                                    @if($isSkipped && $entry['won_position_name'])
                                                        <div class="text-[10px] text-amber-800 font-sans font-medium">
                                                            Dialihkan &mdash; sudah menang: {{ $entry['won_position_name'] }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <span class="font-bold {{ $isWinner ? 'text-emerald-900' : 'text-slate-900' }}">{{ $entry['votes'] }}</span>
                                                <span class="text-[10px] text-slate-500">({{ $entry['pct'] }}%)</span>
                                            </div>
                                        </div>
                                        <div class="w-full h-1.5 rounded-full {{ $isWinner ? 'bg-emerald-100' : 'bg-slate-100' }} overflow-hidden">
                                            <div class="h-full rounded-full {{ $isWinner ? 'bg-emerald-600' : ($isSkipped ? 'bg-amber-300' : 'bg-slate-400') }}" style="width: {{ $entry['pct'] }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if(count($hiddenRanked) > 0)
                                <details class="pt-1">
                                    <summary class="text-[11px] font-semibold text-teal-700 cursor-pointer hover:underline">
                                        Lihat {{ count($hiddenRanked) }} lagi calon berundi
                                    </summary>
                                    <div class="mt-2 space-y-2">
                                        @foreach($hiddenRanked as $entry)
                                            @php $eu = $entry['user']; @endphp
                                            <div class="flex items-center justify-between gap-2 text-[11px] text-slate-600">
                                                <span class="truncate {{ $entry['is_skipped'] ? 'line-through text-slate-400' : '' }}">
                                                    #{{ $entry['raw_rank'] }} {{ $eu->rank_grade }} {{ $eu->name }}
                                                    @if($entry['is_skipped'] && $entry['won_position_name'])
                                                        <span class="no-underline text-amber-700">({{ $entry['won_position_name'] }})</span>
                                                    @endif
                                                </span>
                                                <span class="shrink-0 font-semibold">{{ $entry['votes'] }} ({{ $entry['pct'] }}%)</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
