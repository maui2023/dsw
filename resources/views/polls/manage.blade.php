@extends('layouts.app')
@section('title', 'Urus Undian ' . ($election->block?->name ?? 'AJK') . ' ' . $election->year)
@section('page_title', 'Urus Undian ' . ($election->block?->name ?? 'AJK') . ' ' . $election->year)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
            <a href="{{ route('polls.show', $election) }}" class="font-semibold text-teal-700 hover:underline">
                &larr; Kembali ke Undian &amp; Keputusan
            </a>
            <a href="{{ route('polls.index') }}" class="text-xs font-semibold text-slate-500 hover:text-teal-700 hover:underline">
                Senarai Undian
            </a>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="px-2.5 py-1 rounded-full font-semibold {{ $election->isOpen() ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                Status: {{ $election->isOpen() ? 'DIBUKA' : 'DITUTUP' }}
            </span>
            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">
                {{ $uniqueVoters }} Pengundi
            </span>
        </div>
    </div>

    {{-- Election Status Card --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-teal-700">Kawalan Ketua Blok &amp; Setiausaha</div>
            <h2 class="text-base md:text-lg font-bold text-slate-900 mt-0.5">{{ $election->title }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $candidates->count() }} calon &bull; {{ $positions->count() }} jawatan &bull; {{ $uniqueVoters }} penghuni telah mula/selesai mengundi.
            </p>
        </div>
        <form method="POST" action="{{ route('polls.status', $election) }}">
            @csrf
            <button type="submit"
                    class="touch-target px-4 py-2 rounded-xl text-sm font-semibold cursor-pointer transition {{ $election->isOpen() ? 'bg-rose-700 hover:bg-rose-800 text-white' : 'bg-emerald-700 hover:bg-emerald-800 text-white' }}">
                {{ $election->isOpen() ? 'Tutup Undian' : 'Buka Semula Undian' }}
            </button>
        </form>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Manage Candidates --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Senarai Calon ({{ $candidates->count() }})</h3>
                <p class="text-xs text-slate-500">Tambah atau buang penghuni {{ $election->block?->name ?? 'blok' }} daripada senarai calon undian.</p>
            </div>

            <form method="POST" action="{{ route('polls.candidates.add', $election) }}" class="flex flex-col sm:flex-row gap-2">
                @csrf
                <select name="user_id" required class="flex-1 min-w-0 touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">-- Pilih Penghuni {{ $election->block?->name ?? 'Blok' }} --</option>
                    @foreach($eligibleUsers as $eu)
                        <option value="{{ $eu->id }}">
                            {{ $eu->currentOccupancy?->unit?->unit_code ?? '-' }} — {{ $eu->rank_grade }} {{ $eu->name }} ({{ $eu->military_ic_no ?: '-' }})
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold cursor-pointer shrink-0">
                    + Tambah Orang
                </button>
            </form>

            <div class="divide-y divide-slate-100 max-h-[520px] overflow-y-auto pr-1">
                @forelse($candidates as $cand)
                    @php $cu = $cand->user; @endphp
                    <div class="py-2.5 flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if($cu?->avatar_path)
                                <img src="{{ asset('storage/' . $cu->avatar_path) }}" alt="{{ $cu->name }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                            @else
                                <div class="w-10 h-10 rounded-full bg-teal-100 text-teal-800 font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ $cu ? mb_substr($cu->name, 0, 1) : '?' }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-semibold text-slate-900 truncate">
                                    {{ $cu?->rank_grade }} {{ $cu?->name ?? 'Pengguna Dipadam' }}
                                </div>
                                <div class="text-[11px] text-slate-500 font-mono">
                                    {{ $cu?->military_ic_no ?: '-' }}
                                    &bull; {{ $cu?->currentOccupancy?->unit?->unit_code ?? '-' }}
                                    &bull; <span class="text-teal-700 font-sans font-semibold">{{ $cand->votes_count }} undi</span>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('polls.candidates.remove', $cand) }}"
                              onsubmit="return confirm('Buang calon {{ addslashes($cu?->name ?? '') }}? Undian sedia ada untuk calon ini akan turut dipadam.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="touch-target px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer shrink-0">
                                Buang
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 py-3">Tiada calon didaftarkan.</p>
                @endforelse
            </div>
        </section>

        {{-- Manage Positions --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Senarai Jawatan ({{ $positions->count() }})</h3>
                <p class="text-xs text-slate-500">Tambah, buang, atau susun semula turutan jawatan undian.</p>
            </div>

            <form method="POST" action="{{ route('polls.positions.add', $election) }}" class="flex flex-col sm:flex-row gap-2">
                @csrf
                <input name="name" type="text" required maxlength="120"
                       placeholder="CONTOH: AJK KEBAJIKAN"
                       oninput="this.value = this.value.toUpperCase()"
                       class="flex-1 min-w-0 touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer shrink-0">
                    + Tambah Jawatan
                </button>
            </form>

            <div class="divide-y divide-slate-100 max-h-[520px] overflow-y-auto pr-1">
                @forelse($positions as $idx => $pos)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-bold text-slate-900 truncate">
                                <span class="text-slate-400 mr-1">{{ $idx + 1 }}.</span>{{ $pos->name }}
                            </div>
                            <div class="text-[11px] text-teal-700 font-semibold">{{ $pos->votes_count }} undi direkodkan</div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <form method="POST" action="{{ route('polls.positions.move', $pos) }}">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" @disabled($idx === 0) aria-label="Naikkan"
                                        class="w-8 h-8 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 disabled:opacity-30 text-xs font-bold cursor-pointer disabled:cursor-not-allowed">
                                    ↑
                                </button>
                            </form>
                            <form method="POST" action="{{ route('polls.positions.move', $pos) }}">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" @disabled($idx === $positions->count() - 1) aria-label="Turunkan"
                                        class="w-8 h-8 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 disabled:opacity-30 text-xs font-bold cursor-pointer disabled:cursor-not-allowed">
                                    ↓
                                </button>
                            </form>
                            <form method="POST" action="{{ route('polls.positions.remove', $pos) }}"
                                  onsubmit="return confirm('Buang jawatan {{ addslashes($pos->name) }}? Undian sedia ada untuk jawatan ini akan turut dipadam.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="touch-target px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                    Buang
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 py-3">Tiada jawatan didaftarkan.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
