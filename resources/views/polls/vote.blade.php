@extends('layouts.app')
@section('title', 'Undi ' . $currentPosition->name . ' — ' . ($election->block?->name ?? 'AJK') . ' ' . $election->year)
@section('page_title', 'Undian ' . ($election->block?->name ?? 'AJK') . ' ' . $election->year)

@section('content')
@php
    $pct = $totalPositions > 0 ? round((($stepNumber - 1) / $totalPositions) * 100) : 0;
@endphp
<div class="space-y-4 pb-28 md:pb-20">
    {{-- Top Step Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
        <div class="flex items-center justify-between gap-2 text-xs">
            <a href="{{ route('polls.show', $election) }}" class="font-semibold text-teal-700 hover:underline">&larr; Ringkasan</a>
            <span class="font-bold text-slate-600">Jawatan {{ $stepNumber }} / {{ $totalPositions }}</span>
        </div>

        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
            <div class="h-full bg-teal-600 rounded-full transition-all" style="width: {{ $pct }}%"></div>
        </div>

        <div class="rounded-xl bg-gradient-to-r from-slate-900 to-teal-800 text-white px-4 py-3 text-center">
            <div class="text-[10px] font-semibold uppercase tracking-widest text-teal-200">
                Sila Pilih Seorang Calon Untuk Jawatan
            </div>
            <h2 class="text-lg sm:text-xl font-extrabold tracking-wide mt-0.5">{{ $currentPosition->name }}</h2>
        </div>

        @if(session('step_saved'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-medium text-emerald-800">
                {{ session('step_saved') }}
            </div>
        @endif
    </div>

    {{-- Candidate Cards (3 per row on mobile) --}}
    @if($availableCandidates->isEmpty())
        <div class="bg-white rounded-2xl border border-amber-200 bg-amber-50/50 p-6 text-center space-y-2">
            <div class="font-bold text-slate-900 text-sm">Tiada baki calon tersedia untuk jawatan ini.</div>
            <p class="text-xs text-slate-600">Sila maklumkan kepada Ketua Blok atau Setiausaha untuk menambah calon ke dalam senarai undian.</p>
            <a href="{{ route('polls.show', $election) }}" class="inline-flex mt-2 px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold">Kembali</a>
        </div>
    @else
        <form id="vote-step-form" method="POST" action="{{ route('polls.vote.submit', $election) }}">
            @csrf
            <input type="hidden" name="position_id" value="{{ $currentPosition->id }}">

            <div class="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-2 sm:gap-3">
                @foreach($availableCandidates as $cand)
                    @php
                        $cu = $cand->user;
                        $unitCode = $cu->currentOccupancy?->unit?->unit_code ?? '-';
                        $displayName = trim(($cu->rank_grade ? $cu->rank_grade . ' ' : '') . $cu->name);
                    @endphp
                    <label class="candidate-card relative cursor-pointer select-none rounded-xl border-2 border-slate-200 bg-white p-2 sm:p-2.5 flex flex-col items-center text-center transition hover:border-teal-400 active:scale-[0.98]"
                           data-candidate-label="{{ $displayName }} ({{ $unitCode }})">
                        <input type="radio"
                               name="candidate_id"
                               value="{{ $cand->id }}"
                               class="sr-only"
                               required
                               onchange="onSelectCandidate(this)">

                        {{-- Check badge (visible when selected) --}}
                        <span class="check-badge hidden absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-teal-600 text-white items-center justify-center text-[11px] font-bold shadow-xs">
                            ✓
                        </span>

                        {{-- Photo --}}
                        @if($cu->avatar_path)
                            <img src="{{ asset('storage/' . $cu->avatar_path) }}" alt="{{ $cu->name }}"
                                 class="w-14 h-14 sm:w-16 sm:h-16 rounded-full object-cover border-2 border-slate-200 mb-1.5 shrink-0">
                        @else
                            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-teal-100 text-teal-800 font-bold text-base flex items-center justify-center border-2 border-teal-200 mb-1.5 shrink-0">
                                {{ mb_substr($cu->name, 0, 1) }}
                            </div>
                        @endif

                        {{-- Name --}}
                        <div class="text-[10px] sm:text-xs font-bold text-slate-900 leading-tight line-clamp-3 w-full">
                            {{ $displayName }}
                        </div>

                        {{-- Military IC / No Tentera --}}
                        <div class="text-[9px] sm:text-[10px] text-slate-500 font-mono mt-1 leading-none">
                            {{ $cu->military_ic_no ?: '-' }}
                        </div>

                        {{-- House / Unit Number --}}
                        <div class="mt-1 inline-block px-1.5 py-0.5 rounded-md bg-slate-100 text-[9px] sm:text-[10px] font-bold text-teal-800 leading-none">
                            {{ $unitCode }}
                        </div>
                    </label>
                @endforeach
            </div>

            <div class="mt-3 text-center text-[11px] text-slate-500">
                Baki calon tersedia: <strong>{{ $availableCandidates->count() }}</strong> orang
                (nama yang telah dipilih sebelum ini telah disembunyikan).
            </div>

            {{-- Sticky Confirm Bar (above mobile bottom nav) --}}
            <div class="fixed left-3 right-3 bottom-[calc(4.75rem+env(safe-area-inset-bottom,0px))] md:left-72 md:right-8 md:bottom-4 z-30">
                <div class="max-w-4xl mx-auto rounded-2xl bg-slate-900/95 backdrop-blur text-white p-3 shadow-xl border border-slate-700 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider text-teal-300 font-semibold">Pilihan Anda</div>
                        <div id="selected-candidate-text" class="text-xs sm:text-sm font-bold truncate text-slate-300">
                            Ketik salah satu kad calon
                        </div>
                    </div>
                    <button id="submit-vote-btn" type="submit" disabled
                            class="touch-target shrink-0 px-4 sm:px-5 py-2.5 rounded-xl bg-teal-500 hover:bg-teal-400 disabled:bg-slate-700 disabled:text-slate-400 text-slate-950 font-bold text-xs sm:text-sm transition cursor-pointer disabled:cursor-not-allowed">
                        {{ $isLastStep ? 'Sahkan & Hantar ✓' : 'Undi & Seterusnya →' }}
                    </button>
                </div>
            </div>
        </form>
    @endif

    {{-- Previously chosen positions (collapsible) --}}
    @if($previousChoices->isNotEmpty())
        <details class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <summary class="text-xs font-bold text-slate-700 cursor-pointer flex items-center justify-between">
                <span>Pilihan Terdahulu Anda ({{ $previousChoices->count() }})</span>
                <span class="text-teal-700">Lihat</span>
            </summary>
            <div class="mt-3 divide-y divide-slate-100 text-xs">
                @foreach($previousChoices as $prev)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="font-semibold text-slate-600">{{ $prev->position?->name }}</span>
                        <span class="font-bold text-slate-900 text-right truncate">
                            {{ $prev->candidate?->user?->rank_grade }} {{ $prev->candidate?->user?->name }}
                            @if($prev->candidate?->user?->currentOccupancy?->unit)
                                <span class="text-teal-700">({{ $prev->candidate->user->currentOccupancy->unit->unit_code }})</span>
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        </details>
    @endif
</div>

<script>
function onSelectCandidate(radio) {
    document.querySelectorAll('.candidate-card').forEach(card => {
        card.classList.remove('border-teal-600', 'bg-teal-50', 'ring-2', 'ring-teal-500/30');
        card.classList.add('border-slate-200', 'bg-white');
        const badge = card.querySelector('.check-badge');
        if (badge) {
            badge.classList.add('hidden');
            badge.classList.remove('flex');
        }
    });

    const card = radio.closest('.candidate-card');
    if (card) {
        card.classList.remove('border-slate-200', 'bg-white');
        card.classList.add('border-teal-600', 'bg-teal-50', 'ring-2', 'ring-teal-500/30');
        const badge = card.querySelector('.check-badge');
        if (badge) {
            badge.classList.remove('hidden');
            badge.classList.add('flex');
        }

        const textEl = document.getElementById('selected-candidate-text');
        if (textEl) {
            textEl.textContent = card.dataset.candidateLabel || 'Calon dipilih';
            textEl.classList.remove('text-slate-300');
            textEl.classList.add('text-white');
        }
    }

    const btn = document.getElementById('submit-vote-btn');
    if (btn) btn.disabled = false;
}
</script>
@endsection
