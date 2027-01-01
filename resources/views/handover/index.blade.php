@extends('layouts.app')
@section('title', 'Serah Menyerah Jawatan — ' . $block->name)
@section('page_title', 'Serah Tugas ' . $block->name)

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <section class="rounded-2xl bg-gradient-to-br from-slate-900 via-amber-950 to-slate-900 text-white p-5 md:p-6 shadow-md space-y-2">
        <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/30 text-amber-100 text-[11px] font-semibold">
            <span>Kuasa Eksklusif Ketua Blok</span>
            <span>&bull;</span>
            <span>{{ $block->name }}</span>
        </div>
        <h2 class="text-lg md:text-2xl font-bold">Serah Menyerah Jawatan AJK</h2>
        <p class="text-xs sm:text-sm text-amber-100/85">
            AJK semasa kekal berkuasa sehingga undian ditutup dan <strong>Ketua Blok</strong> mengesahkan serah menyerah di sini. Apabila disahkan, <strong>semua jawatan</strong> (Ketua, Penolong, Setiausaha, Bendahari &amp; AJK) akan dipindah milik secara automatik kepada pemenang undian unik.
        </p>
    </section>

    {{-- Election Picker (if multiple) --}}
    @if($elections->count() > 1)
        <form method="GET" action="{{ route('handover.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-3 shadow-xs">
            <input type="hidden" name="block_id" value="{{ $block->id }}">
            <label for="handover_election_id" class="text-xs font-semibold text-slate-700">Pilih Sesi Undian:</label>
            <select id="handover_election_id" name="election_id" onchange="this.form.submit()" class="flex-1 min-w-[200px] touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($elections as $e)
                    <option value="{{ $e->id }}" @selected($selectedElection?->id === $e->id)>
                        {{ $e->title }} ({{ $e->isHandedOver() ? 'Selesai Serah Tugas' : ($e->isOpen() ? 'Masih Dibuka' : 'Ditutup') }})
                    </option>
                @endforeach
            </select>
        </form>
    @endif

    @if(!$selectedElection)
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Tiada sesi undian ditemui untuk {{ $block->name }}.
        </div>
    @else
        {{-- Election Status Alert --}}
        @if($selectedElection->isHandedOver())
            <div class="rounded-2xl bg-emerald-50 border border-emerald-300 p-4 text-sm text-emerald-950 space-y-1">
                <div class="font-bold">Serah Menyerah Telah Selesai</div>
                <p class="text-xs">
                    Dilaksanakan oleh <strong>{{ $selectedElection->handedOverBy?->name ?? '-' }}</strong>
                    pada <strong>{{ $selectedElection->handed_over_at?->format('d/m/Y H:i') }}</strong>.
                </p>
                @if($selectedElection->handover_notes)
                    <p class="text-xs text-emerald-900"><strong>Catatan:</strong> {{ $selectedElection->handover_notes }}</p>
                @endif
            </div>
        @elseif($selectedElection->isOpen())
            <div class="rounded-2xl bg-amber-50 border border-amber-300 p-4 text-sm text-amber-950 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="font-bold">Undian Masih Dibuka</div>
                    <p class="text-xs mt-0.5">Sila tutup sesi undian terlebih dahulu sebelum melaksanakan serah menyerah jawatan. AJK semasa masih berkuasa penuh buat masa ini.</p>
                </div>
                <form method="POST" action="{{ route('polls.status', $selectedElection) }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="touch-target px-4 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold cursor-pointer">
                        Tutup Undian Sekarang
                    </button>
                </form>
            </div>
        @endif

        {{-- Handover Preview Table (Current -> Elected Unique Winner) --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Pratonton Pindahan Jawatan Automatik</h3>
                    <p class="text-xs text-slate-500">
                        {{ $selectedElection->title }} &bull; {{ $uniqueVoters }} pengundi &bull; {{ $winnerCount }} jawatan mempunyai pemenang unik.
                    </p>
                </div>
                <a href="{{ route('polls.show', $selectedElection) }}#keputusan-semasa" class="text-xs font-semibold text-teal-700 hover:underline">
                    Lihat Keputusan Penuh &rarr;
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($previewRows as $idx => $row)
                    @php
                        $current = $row['current'];
                        $winner = $row['winner'];
                    @endphp
                    <div class="py-3 grid grid-cols-1 md:grid-cols-12 gap-2 md:gap-3 items-center text-xs">
                        <div class="md:col-span-3">
                            <span class="font-bold text-slate-900">{{ $idx + 1 }}. {{ $row['position']->name }}</span>
                            @if($row['is_shifted'])
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-bold">Ke-{{ $row['winner_raw_rank'] }}</span>
                            @endif
                        </div>

                        <div class="md:col-span-4 rounded-xl bg-slate-50 border border-slate-200/80 px-3 py-2">
                            <div class="text-[9px] uppercase font-semibold text-slate-400">AJK Semasa</div>
                            @if($current?->user)
                                <div class="font-semibold text-slate-800 truncate">{{ $current->user->rank_grade }} {{ $current->user->name }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">{{ $current->user->currentOccupancy?->unit?->unit_code ?? '-' }}</div>
                            @else
                                <div class="text-slate-400 italic">Tiada pemegang</div>
                            @endif
                        </div>

                        <div class="hidden md:flex md:col-span-1 justify-center text-teal-600 font-bold text-base">&rarr;</div>

                        <div class="md:col-span-4 rounded-xl {{ $winner ? 'bg-emerald-50 border border-emerald-200' : 'bg-slate-50 border border-dashed border-slate-300' }} px-3 py-2">
                            <div class="text-[9px] uppercase font-semibold {{ $winner ? 'text-emerald-700' : 'text-slate-400' }}">Pemenang Baharu (Auto)</div>
                            @if($winner)
                                <div class="font-bold text-emerald-950 truncate">{{ $winner['user']->rank_grade }} {{ $winner['user']->name }}</div>
                                <div class="text-[10px] text-emerald-800">
                                    {{ $winner['user']->currentOccupancy?->unit?->unit_code ?? '-' }} &bull; {{ $winner['votes'] }} undi ({{ $winner['pct'] }}%)
                                </div>
                            @else
                                <div class="text-slate-400 italic">Tiada pemenang layak</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Confirm & Execute Handover Form --}}
        @if(!$selectedElection->isOpen() && !$selectedElection->isHandedOver() && $winnerCount > 0)
            <section class="bg-white rounded-2xl border-2 border-amber-400 p-5 shadow-sm space-y-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Pengesahan Serah Menyerah</h3>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Sebaik sahaja disahkan, kuasa anda sebagai Ketua Blok serta kuasa semua AJK 2026 lain akan <strong>dipindahkan serta-merta</strong> kepada barisan baharu di atas. Tindakan ini tidak boleh diundur secara kendiri.
                    </p>
                </div>

                <form method="POST" action="{{ route('handover.execute', $selectedElection) }}" class="space-y-4"
                      onsubmit="return confirm('Sahkan serah menyerah semua jawatan AJK {{ addslashes($block->name) }} kepada pemenang undian?')">
                    @csrf
                    <div>
                        <label for="handover_notes" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Serah Menyerah (Pilihan)</label>
                        <textarea id="handover_notes" name="handover_notes" rows="2" maxlength="1000"
                                  placeholder="Contoh: Baki tabung, kunci bilik gerakan &amp; rekod blok diserahkan secara rasmi."
                                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white"></textarea>
                    </div>

                    <label class="flex items-start gap-2.5 rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-950 cursor-pointer">
                        <input type="checkbox" name="confirm_handover" value="1" required class="mt-0.5 accent-amber-600">
                        <span>Saya, <strong>{{ $user->name }}</strong> (Ketua Blok {{ $block->name }}), mengesahkan serah menyerah rasmi semua jawatan AJK kepada pemenang undian mengikut keputusan di atas.</span>
                    </label>

                    <button type="submit" class="w-full touch-target px-5 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-sm cursor-pointer transition shadow-sm">
                        Sahkan Serah Menyerah &amp; Pindah Milik Semua Jawatan
                    </button>
                </form>
            </section>
        @endif
    @endif

    {{-- Current Active AJK Roster --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
        <h3 class="text-base font-bold text-slate-900">Barisan AJK Berkuasa Semasa ({{ $block->name }})</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
            @foreach($currentAssignments as $item)
                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3 text-xs">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-teal-700">{{ $item->role?->name }}</div>
                    <div class="font-bold text-slate-900 truncate mt-0.5">{{ $item->user?->rank_grade }} {{ $item->user?->name }}</div>
                    <div class="text-[11px] text-slate-500 font-mono">
                        {{ $item->user?->currentOccupancy?->unit?->unit_code ?? '-' }} &bull; {{ $item->user?->phone_e164 ?: '-' }}
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
