@extends('layouts.app')
@section('title', 'Senarai Undian — RKAT')
@section('page_title', 'Senarai Undian')

@section('content')
<div class="space-y-6">
    {{-- Header Summary Card --}}
    <section class="rounded-2xl bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-semibold">
                    <span>{{ $user->isSuperadmin() ? 'Semua RKAT' : ($user->rkat?->name ?? 'RKAT') }}</span>
                    <span>&bull;</span>
                    <span>{{ $summary['total'] }} Sesi Undian</span>
                </div>
                <h2 class="text-lg md:text-2xl font-bold leading-snug">Pilih Undian</h2>
                <p class="text-xs md:text-sm text-teal-100/85">
                    Pilih sesi undian di bawah untuk melihat butiran, mula mengundi, atau semak keputusan semasa.
                </p>
            </div>

            <div class="grid grid-cols-3 sm:flex items-center gap-2 shrink-0">
                <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2 text-center min-w-[72px]">
                    <div class="text-lg font-extrabold leading-none text-emerald-300">{{ $summary['open'] }}</div>
                    <div class="text-[10px] font-semibold uppercase tracking-wide text-teal-100/80 mt-1">Dibuka</div>
                </div>
                @if($summary['can_vote_any'])
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2 text-center min-w-[72px]">
                        <div class="text-lg font-extrabold leading-none text-amber-300">{{ $summary['pending_for_me'] }}</div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-teal-100/80 mt-1">Perlu Diundi</div>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2 text-center min-w-[72px]">
                        <div class="text-lg font-extrabold leading-none text-teal-200">{{ $summary['completed_by_me'] }}</div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-teal-100/80 mt-1">Selesai</div>
                    </div>
                @else
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2 text-center min-w-[72px]">
                        <div class="text-lg font-extrabold leading-none text-rose-300">{{ $summary['closed'] }}</div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-teal-100/80 mt-1">Ditutup</div>
                    </div>
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3 py-2 text-center min-w-[72px]">
                        <div class="text-lg font-extrabold leading-none text-white">{{ $summary['total'] }}</div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-teal-100/80 mt-1">Jumlah</div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if($electionItems->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center space-y-2 shadow-xs">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                <svg class="w-6 h-6" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="text-lg font-bold text-slate-900">
                {{ $notEligible ? 'Tiada Undian Untuk Blok Anda' : 'Tiada Undian Aktif' }}
            </div>
            <p class="text-sm text-slate-500 max-w-md mx-auto">
                {{ $notEligible
                    ? 'Tiada sesi undian yang dibuka untuk blok anda buat masa ini.'
                    : 'Belum ada sesi undian pemilihan AJK dibuka buat masa ini.' }}
            </p>
        </div>
    @else
        {{-- Client-side Filter Pills (only when multiple elections exist) --}}
        @if($electionItems->count() > 1)
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Tapis senarai undian">
                <button type="button" data-poll-filter="all"
                        class="poll-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer bg-slate-900 text-white border-slate-900">
                    Semua ({{ $summary['total'] }})
                </button>
                <button type="button" data-poll-filter="open"
                        class="poll-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:border-teal-400">
                    Dibuka ({{ $summary['open'] }})
                </button>
                @if($summary['can_vote_any'])
                    <button type="button" data-poll-filter="pending"
                            class="poll-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:border-teal-400">
                        Belum Selesai ({{ $summary['pending_for_me'] }})
                    </button>
                    <button type="button" data-poll-filter="completed"
                            class="poll-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:border-teal-400">
                        Selesai ({{ $summary['completed_by_me'] }})
                    </button>
                @endif
                @if($summary['closed'] > 0)
                    <button type="button" data-poll-filter="closed"
                            class="poll-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold border transition cursor-pointer bg-white text-slate-700 border-slate-200 hover:border-teal-400">
                        Ditutup ({{ $summary['closed'] }})
                    </button>
                @endif
            </div>
        @endif

        {{-- Elections List Grid --}}
        <div id="elections-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($electionItems as $item)
                @php
                    $elec = $item['election'];
                    $isOpen = $elec->isOpen();
                    $canVote = $item['canVote'];
                    $canManage = $item['canManage'];
                    $isCompleted = $item['isCompleted'];
                    $completedCount = $item['completedCount'];
                    $totalPositions = $item['totalPositions'];
                    $pct = $item['pct'];
                    $isPendingForMe = $item['isPendingForMe'];

                    $ctaUrl = route('polls.show', $elec);
                    if (! $isOpen) {
                        $ctaLabel = 'Keputusan';
                        $ctaClasses = 'bg-slate-900 hover:bg-slate-800 text-white';
                        $ctaUrl = route('polls.show', $elec) . '#keputusan-semasa';
                    } elseif ($canVote && $isCompleted) {
                        $ctaLabel = 'Keputusan';
                        $ctaClasses = 'bg-emerald-700 hover:bg-emerald-800 text-white';
                        $ctaUrl = route('polls.show', $elec) . '#keputusan-semasa';
                    } elseif ($canVote && $completedCount > 0) {
                        $ctaLabel = "Teruskan Undian ({$completedCount}/{$totalPositions})";
                        $ctaClasses = 'bg-teal-700 hover:bg-teal-800 text-white';
                    } elseif ($canVote) {
                        $ctaLabel = 'Masuk & Mula Undi';
                        $ctaClasses = 'bg-teal-700 hover:bg-teal-800 text-white';
                    } else {
                        $ctaLabel = 'Pantau Undian';
                        $ctaClasses = 'bg-slate-900 hover:bg-slate-800 text-white';
                    }
                @endphp

                <article class="election-card group rounded-2xl bg-white border {{ $isPendingForMe ? 'border-teal-300 ring-1 ring-teal-500/10' : 'border-slate-200' }} p-5 shadow-xs hover:border-teal-500 hover:shadow-md transition flex flex-col justify-between gap-4"
                         data-status="{{ $isOpen ? 'open' : 'closed' }}"
                         data-pending="{{ $isPendingForMe ? '1' : '0' }}"
                         data-completed="{{ ($canVote && $isCompleted) ? '1' : '0' }}">
                    <div class="space-y-3">
                        {{-- Badges --}}
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                @if($user->isSuperadmin() && $elec->rkat)
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ $elec->rkat->name }}</span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200/80">
                                    {{ $elec->block?->name ?? 'Blok' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                    {{ $elec->year }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full {{ $isOpen ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $isOpen ? 'DIBUKA' : 'DITUTUP' }}
                                </span>
                            </div>

                            @if($canVote)
                                @if($isCompleted)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">
                                        ✓ Selesai
                                    </span>
                                @elseif($completedCount > 0)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold">
                                        {{ $completedCount }}/{{ $totalPositions }}
                                    </span>
                                @elseif($isOpen)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-[11px] font-bold">
                                        Belum Diundi
                                    </span>
                                @endif
                            @endif
                        </div>

                        {{-- Title & Description --}}
                        <div>
                            <a href="{{ route('polls.show', $elec) }}" class="block focus:outline-none">
                                <h3 class="text-base font-bold text-slate-900 group-hover:text-teal-800 leading-snug transition">
                                    {{ $elec->title }}
                                </h3>
                            </a>
                            @if($elec->description)
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $elec->description }}</p>
                            @endif
                        </div>

                        {{-- Stats Row --}}
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
                            <span><strong class="text-slate-900">{{ $totalPositions }}</strong> jawatan</span>
                            <span class="text-slate-300">&bull;</span>
                            <span><strong class="text-slate-900">{{ $item['candidatesCount'] }}</strong> calon</span>
                            <span class="text-slate-300">&bull;</span>
                            <span><strong class="text-slate-900">{{ $item['uniqueVoters'] }}</strong> pengundi</span>
                        </div>

                        {{-- Voter Progress Bar --}}
                        @if($canVote && $totalPositions > 0)
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 space-y-1.5">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="font-medium text-slate-600">Kemajuan anda</span>
                                    <span class="font-bold {{ $isCompleted ? 'text-emerald-700' : 'text-teal-800' }}">
                                        {{ $completedCount }} / {{ $totalPositions }} ({{ $pct }}%)
                                    </span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full rounded-full transition-all {{ $isCompleted ? 'bg-emerald-500' : 'bg-teal-600' }}" style="width: {{ $pct }}%"></div>
                                </div>
                                @if($isOpen && !$isCompleted && $item['nextPosition'])
                                    <div class="text-[11px] text-slate-500 truncate">
                                        Seterusnya: <strong class="text-slate-700">{{ $item['nextPosition']->name }}</strong>
                                    </div>
                                @endif
                            </div>
                        @elseif(!$canVote)
                            <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2 text-[11px] text-slate-500">
                                Mod pemantauan — pengundian khas untuk penghuni <strong>{{ $elec->block?->name ?? 'blok berkenaan' }}</strong>.
                            </div>
                        @endif
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex items-center gap-2 pt-1">
                        <a href="{{ $ctaUrl }}"
                           class="touch-target flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition {{ $ctaClasses }}">
                            <span>{{ $ctaLabel }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        @if($canManage)
                            <a href="{{ route('polls.manage', $elec) }}"
                               class="touch-target inline-flex items-center justify-center gap-1 px-3.5 py-2.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-950 font-bold text-xs sm:text-sm transition shrink-0"
                               title="Urus Undian">
                                <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                                </svg>
                                <span>Urus</span>
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div id="elections-empty-filter" class="hidden bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Tiada sesi undian untuk tapisan yang dipilih.
        </div>
    @endif
</div>

@if($electionItems->count() > 1)
<script>
document.querySelectorAll('.poll-filter-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        const filter = btn.dataset.pollFilter;

        document.querySelectorAll('.poll-filter-btn').forEach((b) => {
            b.classList.remove('bg-slate-900', 'text-white', 'border-slate-900');
            b.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
        });
        btn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
        btn.classList.add('bg-slate-900', 'text-white', 'border-slate-900');

        let visibleCount = 0;
        document.querySelectorAll('.election-card').forEach((card) => {
            const status = card.dataset.status;
            const pending = card.dataset.pending === '1';
            const completed = card.dataset.completed === '1';

            let show = true;
            if (filter === 'open') show = status === 'open';
            else if (filter === 'closed') show = status === 'closed';
            else if (filter === 'pending') show = pending;
            else if (filter === 'completed') show = completed;

            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        const emptyEl = document.getElementById('elections-empty-filter');
        if (emptyEl) emptyEl.classList.toggle('hidden', visibleCount > 0);
    });
});
</script>
@endif
@endsection
