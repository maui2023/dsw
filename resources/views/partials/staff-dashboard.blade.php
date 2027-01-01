@php
    $uTotal = max(1, $staffStats['total_units']);
    $occPct = $staffStats['total_units'] > 0 ? round(($staffStats['occupied_units'] / $uTotal) * 100, 1) : 0;
    $vacPct = $staffStats['total_units'] > 0 ? round(($staffStats['vacant_units'] / $uTotal) * 100, 1) : 0;

    $tTotal = max(1, $staffStats['total_tickets']);
    $tDonePct = $staffStats['total_tickets'] > 0 ? round(($staffStats['tickets_completed'] / $tTotal) * 100, 1) : 0;
    $tProgPct = $staffStats['total_tickets'] > 0 ? round(($staffStats['tickets_in_progress'] / $tTotal) * 100, 1) : 0;
    $tPendPct = $staffStats['total_tickets'] > 0 ? round(($staffStats['tickets_pending'] / $tTotal) * 100, 1) : 0;
    $tRejPct = $staffStats['total_tickets'] > 0 ? max(0, 100 - $tDonePct - $tProgPct - $tPendPct) : 0;

    $circ = 2 * M_PI * 54;
    $monthlyTkr = $staffStats['monthly_tkr'];
    $maxMonthTkr = max(1, max($monthlyTkr));
    $monthLabels = [1 => 'Jan', 2 => 'Feb', 3 => 'Mac', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Ogs', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Dis'];
    $scopeLabel = $blocks->count() === 1 ? $blocks->first()->name : ($staffStats['blocks_count'] . ' Blok');
@endphp

<div class="space-y-6">
    {{-- Analytics Header Banner --}}
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md">
        <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-semibold mb-2">
            <span>{{ $user->role === 'admin' ? 'Analitik Admin RKAT' : 'Analitik Pengurus Blok' }}</span>
            <span>&bull;</span>
            <span>{{ $scopeLabel }}</span>
        </div>
        <h2 class="text-xl md:text-2xl font-bold">Dashboard Analitik {{ $rkat->name ?? 'RKAT' }}</h2>
        <p class="text-xs sm:text-sm text-teal-100/80 mt-0.5">
            Ringkasan penghunian rumah, unjuran tamat TKR {{ $staffStats['current_year'] }}, laporan kerosakan dan penyertaan.
        </p>
    </div>

    {{-- KPI Number Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Kadar Penghunian</div>
            <div class="text-2xl md:text-3xl font-extrabold text-teal-700 mt-1">{{ $staffStats['occupancy_rate'] }}%</div>
            <div class="text-[11px] text-slate-600 mt-1">{{ $staffStats['occupied_units'] }} / {{ $staffStats['total_units'] }} dihuni</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Rumah Kosong</div>
            <div class="text-2xl md:text-3xl font-extrabold text-amber-600 mt-1">{{ $staffStats['vacant_units'] }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $vacPct }}% daripada jumlah unit</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Tamat TKR {{ $staffStats['current_year'] }}</div>
            <div class="text-2xl md:text-3xl font-extrabold text-rose-600 mt-1">{{ $staffStats['tkr_this_year'] }}</div>
            <div class="text-[11px] text-slate-600 mt-1">
                @if($staffStats['tkr_overdue'] > 0)
                    <span class="font-semibold text-rose-700">{{ $staffStats['tkr_overdue'] }} tamat tempoh</span>
                @else
                    {{ $staffStats['missing_tmr_tkr'] }} belum isi TMR/TKR
                @endif
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Kerosakan Aktif</div>
            <div class="text-2xl md:text-3xl font-extrabold text-slate-900 mt-1">{{ $staffStats['open_tickets'] }}</div>
            <div class="text-[11px] text-slate-600 mt-1">{{ $staffStats['tickets_completed'] }} selesai &bull; {{ $staffStats['total_tickets'] }} jumlah</div>
        </div>
    </div>

    {{-- Secondary Metric Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Jumlah Unit</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $staffStats['total_units'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $staffStats['blocks_count'] }} blok dipantau</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Belum Isi TMR / TKR</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $staffStats['missing_tmr_tkr'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Perlu dikemas kini penghuni</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">AJK Aktif</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $staffStats['active_committees'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Jawatan berdaftar semasa</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Undian Dibuka</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $staffStats['open_polls'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Sesi undian aktif</div>
        </div>
    </div>

    {{-- Donut Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Donut 1: Status Unit --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-4">Status Penghunian Rumah</h3>
            <div class="flex flex-col sm:flex-row items-center gap-6">
                <div class="relative w-36 h-36 shrink-0">
                    <svg viewBox="0 0 140 140" class="w-full h-full -rotate-90" role="img" aria-label="Carta donut status rumah">
                        <circle cx="70" cy="70" r="54" fill="none" stroke="#e2e8f0" stroke-width="18"/>
                        @if($staffStats['total_units'] > 0)
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#0d9488" stroke-width="18"
                                    stroke-dasharray="{{ ($occPct / 100) * $circ }} {{ $circ }}"
                                    stroke-dashoffset="0"/>
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#f59e0b" stroke-width="18"
                                    stroke-dasharray="{{ ($vacPct / 100) * $circ }} {{ $circ }}"
                                    stroke-dashoffset="-{{ ($occPct / 100) * $circ }}"/>
                        @endif
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-2xl font-bold text-slate-900">{{ $staffStats['total_units'] }}</span>
                        <span class="text-[10px] text-slate-500 uppercase tracking-wide">Unit</span>
                    </div>
                </div>

                <div class="flex-1 w-full space-y-2.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-teal-600"></span> Dihuni
                        </span>
                        <span class="font-bold text-slate-900">{{ $staffStats['occupied_units'] }} ({{ $occPct }}%)</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-amber-500"></span> Kosong
                        </span>
                        <span class="font-bold text-slate-900">{{ $staffStats['vacant_units'] }} ({{ $vacPct }}%)</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-slate-300"></span> Lain-lain
                        </span>
                        <span class="font-bold text-slate-900">{{ $staffStats['other_units'] }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Donut 2: Status Kerosakan --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-4">Status Laporan Kerosakan</h3>
            <div class="flex flex-col sm:flex-row items-center gap-6">
                <div class="relative w-36 h-36 shrink-0">
                    <svg viewBox="0 0 140 140" class="w-full h-full -rotate-90" role="img" aria-label="Carta donut status kerosakan">
                        <circle cx="70" cy="70" r="54" fill="none" stroke="#e2e8f0" stroke-width="18"/>
                        @if($staffStats['total_tickets'] > 0)
                            @php $off = 0; @endphp
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#10b981" stroke-width="18"
                                    stroke-dasharray="{{ ($tDonePct / 100) * $circ }} {{ $circ }}"
                                    stroke-dashoffset="-{{ $off }}"/>
                            @php $off += ($tDonePct / 100) * $circ; @endphp
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#3b82f6" stroke-width="18"
                                    stroke-dasharray="{{ ($tProgPct / 100) * $circ }} {{ $circ }}"
                                    stroke-dashoffset="-{{ $off }}"/>
                            @php $off += ($tProgPct / 100) * $circ; @endphp
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#f59e0b" stroke-width="18"
                                    stroke-dasharray="{{ ($tPendPct / 100) * $circ }} {{ $circ }}"
                                    stroke-dashoffset="-{{ $off }}"/>
                            @php $off += ($tPendPct / 100) * $circ; @endphp
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#ef4444" stroke-width="18"
                                    stroke-dasharray="{{ ($tRejPct / 100) * $circ }} {{ $circ }}"
                                    stroke-dashoffset="-{{ $off }}"/>
                        @endif
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-2xl font-bold text-slate-900">{{ $staffStats['total_tickets'] }}</span>
                        <span class="text-[10px] text-slate-500 uppercase tracking-wide">Laporan</span>
                    </div>
                </div>

                <div class="flex-1 w-full space-y-2.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-3 h-3 rounded-full bg-emerald-500"></span> Selesai</span>
                        <span class="font-bold text-slate-900">{{ $staffStats['tickets_completed'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-3 h-3 rounded-full bg-blue-500"></span> Dalam Tindakan</span>
                        <span class="font-bold text-slate-900">{{ $staffStats['tickets_in_progress'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-3 h-3 rounded-full bg-amber-500"></span> Baharu / Disemak</span>
                        <span class="font-bold text-slate-900">{{ $staffStats['tickets_pending'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-3 h-3 rounded-full bg-rose-500"></span> Ditolak</span>
                        <span class="font-bold text-slate-900">{{ $staffStats['tickets_rejected'] }}</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Bar Chart: Unjuran Tamat TKR Tahun Semasa (Jan - Dis) --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-slate-900">Graf Unjuran Tamat TKR Mengikut Bulan ({{ $staffStats['current_year'] }})</h3>
                <p class="text-xs text-slate-500">Bilangan rumah yang dijadualkan keluar / tamat TKR sepanjang tahun {{ $staffStats['current_year'] }}.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                Jumlah: {{ $staffStats['tkr_this_year'] }} unit
            </span>
        </div>

        <div class="grid grid-cols-12 gap-1.5 sm:gap-2.5 items-end h-40 pt-6">
            @foreach($monthlyTkr as $m => $count)
                @php
                    $barH = $count > 0 ? max(12, round(($count / $maxMonthTkr) * 100)) : 4;
                    $isCurrentMonth = $m === (int) now()->month;
                @endphp
                <div class="flex flex-col items-center justify-end h-full gap-1.5">
                    <span class="text-[10px] font-bold {{ $count > 0 ? 'text-slate-800' : 'text-slate-300' }}">{{ $count }}</span>
                    <div class="w-full max-w-[32px] rounded-t-lg transition-all {{ $count > 0 ? ($isCurrentMonth ? 'bg-rose-500' : 'bg-teal-600') : 'bg-slate-100' }}"
                         style="height: {{ $barH }}%"
                         title="{{ $monthLabels[$m] }}: {{ $count }} unit"></div>
                    <span class="text-[10px] font-semibold {{ $isCurrentMonth ? 'text-rose-700' : 'text-slate-500' }}">{{ $monthLabels[$m] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Bar Chart: Mengikut Tingkat (jika 1 blok) atau Mengikut Blok --}}
    @if(!empty($staffStats['floor_stats']))
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Graf Penghunian Mengikut Tingkat ({{ $blocks->first()->name }})</h3>
                <p class="text-xs text-slate-500">Hijau: dihuni &bull; Kuning: kosong.</p>
            </div>
            <div class="space-y-2.5">
                @foreach($staffStats['floor_stats'] as $fs)
                    @php
                        $fTotal = max(1, $fs['total']);
                        $fOccPct = round(($fs['occupied'] / $fTotal) * 100);
                        $fVacPct = round(($fs['vacant'] / $fTotal) * 100);
                    @endphp
                    <div class="grid grid-cols-12 items-center gap-3 text-xs">
                        <div class="col-span-3 sm:col-span-2 font-semibold text-slate-800">Tingkat {{ $fs['floor'] }}</div>
                        <div class="col-span-6 sm:col-span-8">
                            <div class="w-full h-3.5 rounded-full bg-slate-100 overflow-hidden flex">
                                <div class="bg-teal-600 h-full" style="width: {{ $fOccPct }}%" title="Dihuni: {{ $fs['occupied'] }}"></div>
                                <div class="bg-amber-400 h-full" style="width: {{ $fVacPct }}%" title="Kosong: {{ $fs['vacant'] }}"></div>
                            </div>
                        </div>
                        <div class="col-span-3 sm:col-span-2 text-right font-medium text-slate-600">
                            {{ $fs['occupied'] }}/{{ $fs['total'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @elseif($blocks->count() > 1)
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Graf Penghunian Mengikut Blok</h3>
                <p class="text-xs text-slate-500">Perbandingan unit dihuni dan kosong.</p>
            </div>
            <div class="space-y-2.5">
                @foreach($blocks as $blk)
                    @php
                        $bTotal = max(1, $blk->units_count);
                        $bOccPct = $blk->units_count > 0 ? round(($blk->occupied_units_count / $bTotal) * 100) : 0;
                        $bVacPct = $blk->units_count > 0 ? round(($blk->vacant_units_count / $bTotal) * 100) : 0;
                    @endphp
                    <div class="grid grid-cols-12 items-center gap-3 text-xs">
                        <div class="col-span-3 sm:col-span-2 font-semibold text-slate-800">{{ $blk->name }}</div>
                        <div class="col-span-6 sm:col-span-8">
                            <div class="w-full h-3.5 rounded-full bg-slate-100 overflow-hidden flex">
                                @if($blk->units_count > 0)
                                    <div class="bg-teal-600 h-full" style="width: {{ $bOccPct }}%" title="Dihuni: {{ $blk->occupied_units_count }}"></div>
                                    <div class="bg-amber-400 h-full" style="width: {{ $bVacPct }}%" title="Kosong: {{ $blk->vacant_units_count }}"></div>
                                @endif
                            </div>
                        </div>
                        <div class="col-span-3 sm:col-span-2 text-right font-medium text-slate-600">
                            @if($blk->units_count > 0)
                                {{ $blk->occupied_units_count }}/{{ $blk->units_count }}
                            @else
                                <span class="text-slate-400">Kosong</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
