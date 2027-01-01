@extends('layouts.app')
@section('title', 'Undian AJK Blok J 2027 — RKAT')
@section('page_title', 'Undian AJK Blok J 2027')

@section('content')
<div class="space-y-6">
    @if(!$election)
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center space-y-2">
            <div class="text-lg font-bold text-slate-900">
                {{ $notEligible ? 'Undian Khas Blok J Sahaja' : 'Tiada Undian Aktif' }}
            </div>
            <p class="text-sm text-slate-500">
                {{ $notEligible
                    ? 'Undian Pemilihan AJK 2027 buat masa ini dikhaskan untuk penghuni Blok J sahaja.'
                    : 'Belum ada sesi undian pemilihan AJK dibuka buat masa ini.' }}
            </p>
        </div>
    @else
        {{-- Election Hero Card --}}
        <section class="rounded-2xl bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1.5 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                        <span class="px-2.5 py-0.5 rounded-full bg-white/15">{{ $election->block?->name ?? 'Blok J' }} Sahaja</span>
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
                    <a href="{{ route('polls.manage') }}"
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
                            <a href="{{ route('polls.vote') }}"
                               class="touch-target inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold text-sm transition shadow-sm">
                                <span>{{ $completedCount > 0 ? 'Teruskan Undian (' . ($completedCount + 1) . '/' . $totalPositions . ')' : 'Mula Mengundi' }}</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            @if($nextPosition)
                                <span class="text-xs text-teal-100/90">Seterusnya: <strong>{{ $nextPosition->name }}</strong></span>
                            @endif
                        </div>
                    @elseif($isCompleted)
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-100 text-xs font-semibold">
                            Anda telah selesai mengundi kesemua {{ $totalPositions }} jawatan. Terima kasih!
                        </div>
                    @endif
                </div>
            @elseif(!$canVote)
                <div class="pt-3 border-t border-white/15 text-xs text-teal-100/85">
                    Paparan pemantauan sahaja — pengundian dikhaskan untuk penghuni semasa <strong>{{ $election->block?->name ?? 'Blok J' }}</strong>.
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
            <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Keputusan Undian Semasa</h3>
                        <p class="text-xs text-slate-500">Jumlah pengundi unik: <strong>{{ $uniqueVoters }}</strong> orang penghuni Blok J.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($resultsByPosition as $row)
                        @php $pos = $row['position']; @endphp
                        <div class="rounded-xl border border-slate-200 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-sm font-bold text-slate-900">{{ $loop->iteration }}. {{ $pos->name }}</h4>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                    {{ $row['total_votes'] }} undi
                                </span>
                            </div>

                            @if(count($row['ranked']) === 0)
                                <p class="text-xs text-slate-400">Belum ada undian untuk jawatan ini.</p>
                            @else
                                <div class="space-y-2.5">
                                    @foreach(array_slice($row['ranked'], 0, 5) as $rIdx => $entry)
                                        @php $eu = $entry['user']; @endphp
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-2 text-xs">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    @if($eu->avatar_path)
                                                        <img src="{{ asset('storage/' . $eu->avatar_path) }}" alt="{{ $eu->name }}" class="w-7 h-7 rounded-full object-cover shrink-0 border border-slate-200">
                                                    @else
                                                        <div class="w-7 h-7 rounded-full bg-teal-100 text-teal-800 font-bold text-[10px] flex items-center justify-center shrink-0">
                                                            {{ mb_substr($eu->name, 0, 1) }}
                                                        </div>
                                                    @endif
                                                    <div class="min-w-0">
                                                        <div class="font-semibold text-slate-900 truncate {{ $rIdx === 0 ? 'text-teal-800' : '' }}">
                                                            {{ $eu->rank_grade }} {{ $eu->name }}
                                                        </div>
                                                        <div class="text-[10px] text-slate-500 font-mono">
                                                            {{ $eu->military_ic_no ?: '-' }} &bull; {{ $eu->currentOccupancy?->unit?->unit_code ?? '-' }}
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="font-bold text-slate-900">{{ $entry['votes'] }}</span>
                                                    <span class="text-[10px] text-slate-500">({{ $entry['pct'] }}%)</span>
                                                </div>
                                            </div>
                                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                                <div class="h-full rounded-full {{ $rIdx === 0 ? 'bg-teal-600' : 'bg-slate-400' }}" style="width: {{ $entry['pct'] }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
@endsection
