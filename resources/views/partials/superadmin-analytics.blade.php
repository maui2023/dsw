@php
    $uTotal = max(1, $analytics['total_units']);
    $occPct = round(($analytics['occupied_units'] / $uTotal) * 100, 1);
    $vacPct = round(($analytics['vacant_units'] / $uTotal) * 100, 1);
    $mntPct = max(0, 100 - $occPct - $vacPct);

    $tTotal = max(1, $analytics['total_tickets']);
    $tDonePct = round(($analytics['tickets_completed'] / $tTotal) * 100, 1);
    $tProgPct = round(($analytics['tickets_in_progress'] / $tTotal) * 100, 1);
    $tPendPct = round(($analytics['tickets_pending'] / $tTotal) * 100, 1);
    $tRejPct = max(0, 100 - $tDonePct - $tProgPct - $tPendPct);

    $circ = 2 * M_PI * 54; // r = 54, circumference ~= 339.29
@endphp

<div class="space-y-6">
    {{-- Superadmin Hero --}}
    <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-teal-950 to-slate-900 text-white p-5 md:p-6 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white/15 text-xs font-medium mb-2">
                <span>Paparan Analitik Global</span>
                <span>&bull;</span>
                <span>Superadmin</span>
            </div>
            <h2 class="text-xl md:text-2xl font-bold">Analitik Keseluruhan RKAT</h2>
            <p class="text-sm text-teal-100/80 mt-0.5">Pemantauan penghunian unit, laporan kerosakan &amp; penglibatan komuniti merentas semua RKAT.</p>
        </div>
        <a href="{{ route('superadmin.rkats.index') }}" class="touch-target inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-semibold text-sm transition shrink-0">
            + Urus / Tambah RKAT
        </a>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Jumlah RKAT</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $analytics['total_rkats'] }}</div>
            <div class="text-xs text-emerald-700 mt-1">{{ $analytics['active_rkats'] }} aktif &bull; {{ $analytics['total_blocks'] }} blok</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Kadar Penghunian</div>
            <div class="text-2xl font-bold text-teal-700 mt-1">{{ $analytics['occupancy_rate'] }}%</div>
            <div class="text-xs text-slate-600 mt-1">{{ $analytics['occupied_units'] }} / {{ $analytics['total_units'] }} unit dihuni</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Laporan Kerosakan</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $analytics['total_tickets'] }}</div>
            <div class="text-xs text-slate-600 mt-1">{{ $analytics['tickets_completed'] }} selesai &bull; {{ $analytics['tickets_in_progress'] + $analytics['tickets_pending'] }} aktif</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Undian &amp; Penyertaan</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $analytics['total_votes'] }}</div>
            <div class="text-xs text-slate-600 mt-1">{{ $analytics['open_polls'] }} undian dibuka ({{ $analytics['total_polls'] }} jumlah)</div>
        </div>
    </div>

    {{-- Wasapla API v2.0 Status & Test Panel --}}
    @php
        $wspCfg = $wasaplaConfig ?? [];
        $wspCheck = session('wasapla_check');
        $wspTest = session('wasapla_test_send');
        $wspEffectiveDemo = (bool) ($wspCfg['effective_demo'] ?? true);
    @endphp
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-bold text-slate-900">Sambungan WhatsApp (Wasapla API v2.0)</h3>
                    @if($wspEffectiveDemo)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">MOD DEMO</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">MOD LIVE</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Semak status sambungan 4-Layer Guard dan hantar mesej ujian terus daripada dashboard superadmin.</p>
            </div>
            <form method="POST" action="{{ route('superadmin.wasapla.check') }}">
                @csrf
                <button type="submit" class="touch-target inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold transition cursor-pointer">
                    Semak Sambungan API
                </button>
            </form>
        </div>

        {{-- Non-secret Config Summary --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-slate-500 font-medium">Matching Base URL</div>
                <div class="font-mono text-slate-800 mt-1 break-all">{{ ($wspCfg['matching_base_url'] ?? '') ?: 'Belum ditetapkan' }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-slate-500 font-medium">Paired Domain</div>
                <div class="font-mono text-slate-800 mt-1 break-all">{{ ($wspCfg['paired_domain'] ?? '') ?: 'Belum ditetapkan' }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-slate-500 font-medium">API Key Pelanggan</div>
                <div class="mt-1 font-semibold {{ ($wspCfg['has_api_key'] ?? false) ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ ($wspCfg['has_api_key'] ?? false) ? 'Ditetapkan (Bearer)' : 'Belum ditetapkan' }}
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-slate-500 font-medium">Webhook Secret</div>
                <div class="mt-1 font-semibold {{ ($wspCfg['has_webhook_secret'] ?? false) ? 'text-emerald-700' : 'text-amber-700' }}">
                    {{ ($wspCfg['has_webhook_secret'] ?? false) ? 'Ditetapkan (X-Bot-Token)' : 'Belum ditetapkan' }}
                </div>
            </div>
        </div>

        {{-- Check Status Result --}}
        @if($wspCheck)
            @php
                $isConnected = ($wspCheck['success'] ?? false) && ($wspCheck['status'] ?? null) === 'connected';
                $boxClass = $wspCheck['demo']
                    ? 'bg-amber-50 border-amber-200 text-amber-900'
                    : ($isConnected ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900');
            @endphp
            <div class="rounded-xl border p-4 text-sm {{ $boxClass }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-bold">
                        @if($wspCheck['demo'])
                            Mod Demo Aktif — Panggilan API sebenar tidak dijalankan.
                        @elseif($isConnected)
                            API Bersambung (CONNECTED)
                        @elseif($wspCheck['success'])
                            API Bertindak Balas — Status Peranti: {{ strtoupper($wspCheck['status'] ?? 'UNKNOWN') }}
                        @else
                            Sambungan API Gagal (HTTP {{ $wspCheck['http_code'] ?? '-' }})
                        @endif
                    </div>
                    <div class="text-xs opacity-80">
                        Disemak: {{ $wspCheck['checked_at'] ?? '-' }}
                        @if(! is_null($wspCheck['latency_ms'] ?? null))
                            &bull; {{ $wspCheck['latency_ms'] }} ms
                        @endif
                    </div>
                </div>
                @if(! empty($wspCheck['error']))
                    <p class="text-xs mt-1.5">{{ $wspCheck['error'] }}</p>
                @elseif(! empty($wspCheck['instance_id']))
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">
                        <span>Instance: <strong class="font-mono">{{ $wspCheck['instance_id'] }}</strong></span>
                        <span>Domain: <strong class="font-mono">{{ $wspCheck['domain'] ?? '-' }}</strong></span>
                        @if(is_array($wspCheck['stats'] ?? null))
                            <span>Dihantar: <strong>{{ $wspCheck['stats']['messages_sent'] ?? 0 }}</strong></span>
                            <span>Diterima: <strong>{{ $wspCheck['stats']['messages_received'] ?? 0 }}</strong></span>
                            <span>Webhook OK: <strong>{{ $wspCheck['stats']['webhooks_ok'] ?? 0 }}</strong></span>
                            <span>Webhook Gagal: <strong>{{ $wspCheck['stats']['webhooks_failed'] ?? 0 }}</strong></span>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        {{-- Test Send Result --}}
        @if($wspTest)
            @php
                $testClass = $wspTest['demo']
                    ? 'bg-amber-50 border-amber-200 text-amber-900'
                    : ($wspTest['sent'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900');
            @endphp
            <div class="rounded-xl border px-4 py-3 text-sm {{ $testClass }}">
                <div class="font-semibold">
                    @if($wspTest['demo'])
                        Ujian Mesej (Mod Demo) disimulasikan ke {{ $wspTest['phone_masked'] }}.
                    @elseif($wspTest['sent'])
                        Mesej ujian berjaya dihantar ke {{ $wspTest['phone_masked'] }}
                        @if(! is_null($wspTest['latency_ms'] ?? null))
                            ({{ $wspTest['latency_ms'] }} ms)
                        @endif
                    @else
                        Gagal menghantar mesej ujian ke {{ $wspTest['phone_masked'] }}: {{ $wspTest['error'] ?? 'Ralat tidak diketahui.' }}
                    @endif
                </div>
            </div>
        @endif

        {{-- Test Send Form --}}
        <form method="POST" action="{{ route('superadmin.wasapla.test-send') }}" class="pt-3 border-t border-slate-100 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="md:col-span-4">
                <label for="test_phone" class="block text-xs font-medium text-slate-700 mb-1">No. WhatsApp Penerima Ujian</label>
                <input id="test_phone" name="test_phone" type="text" value="{{ old('test_phone') }}" required
                       placeholder="012-3456789"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none">
            </div>
            <div class="md:col-span-5">
                <label for="test_message" class="block text-xs font-medium text-slate-700 mb-1">Mesej Ujian (Pilihan)</label>
                <input id="test_message" name="test_message" type="text" value="{{ old('test_message') }}"
                       placeholder="Biarkan kosong untuk mesej ujian automatik"
                       class="w-full touch-target rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none">
            </div>
            <div class="md:col-span-3">
                <button type="submit" class="w-full touch-target rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold py-2 px-4 transition cursor-pointer">
                    Hantar Mesej Ujian
                </button>
            </div>
        </form>
    </section>

    {{-- Gemini API Photo Verification Status & Test Panel --}}
    @php
        $gemCfg = $geminiConfig ?? [];
        $gemCheck = session('gemini_check');
        $gemPhotoTest = session('gemini_photo_test');
        $gemActive = (bool) ($gemCfg['active'] ?? false);
    @endphp
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-bold text-slate-900">Semakan Gambar Profil AI (Gemini API)</h3>
                    @if($gemActive)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">AKTIF</span>
                    @elseif(! ($gemCfg['enabled'] ?? true))
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-700">DIMATIKAN</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">BELUM DIKONFIGURASI</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Menapis gambar kosong, bukan manusia, kabur, atau lebih daripada seorang semasa muat naik gambar profil &amp; ahli keluarga.</p>
            </div>
            <form method="POST" action="{{ route('superadmin.gemini.check') }}">
                @csrf
                <button type="submit" class="touch-target inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold transition cursor-pointer">
                    Semak Sambungan Gemini
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-slate-500 font-medium">API Key Gemini</div>
                <div class="mt-1 font-semibold {{ ($gemCfg['has_api_key'] ?? false) ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ ($gemCfg['has_api_key'] ?? false) ? 'Ditetapkan' : 'Belum ditetapkan (.env)' }}
                </div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-slate-500 font-medium">Model Decisions API</div>
                <div class="font-mono text-slate-800 mt-1 break-all">{{ $gemCfg['model'] ?? 'gemini-decision-2' }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                <div class="text-slate-500 font-medium">Status Semakan</div>
                <div class="mt-1 font-semibold {{ ($gemCfg['enabled'] ?? true) ? 'text-emerald-700' : 'text-slate-600' }}">
                    {{ ($gemCfg['enabled'] ?? true) ? 'Dihidupkan (GEMINI_PHOTO_CHECK_ENABLED=true)' : 'Dimatikan' }}
                </div>
            </div>
        </div>

        @if($gemCheck)
            <div class="rounded-xl border p-4 text-sm {{ $gemCheck['success'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-bold">
                        {{ $gemCheck['success'] ? 'Gemini API Bersambung & Sedia Digunakan' : 'Sambungan Gemini API Gagal' }}
                    </div>
                    <div class="text-xs opacity-80">
                        Disemak: {{ $gemCheck['checked_at'] ?? '-' }}
                        @if(! is_null($gemCheck['latency_ms'] ?? null))
                            &bull; {{ $gemCheck['latency_ms'] }} ms
                        @endif
                    </div>
                </div>
                @if(! empty($gemCheck['error']))
                    <p class="text-xs mt-1.5">{{ $gemCheck['error'] }}</p>
                @endif
            </div>
        @endif

        @if($gemPhotoTest)
            <div class="rounded-xl border p-4 text-sm space-y-2 {{ $gemPhotoTest['ok'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-bold">
                        {{ $gemPhotoTest['ok'] ? 'LULUS — Gambar Profil Sah (Seorang & Jelas)' : 'DITOLAK — ' . ($gemPhotoTest['reason'] ?? $gemPhotoTest['code']) }}
                    </div>
                    @if(! is_null($gemPhotoTest['latency_ms'] ?? null))
                        <span class="text-xs opacity-80">{{ $gemPhotoTest['latency_ms'] }} ms</span>
                    @endif
                </div>
                @if(! empty($gemPhotoTest['details']))
                    @php $gd = $gemPhotoTest['details']; @endphp
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs">
                        <span>Bilangan Wajah: <strong class="uppercase">{{ $gd['person_count'] ?? '-' }}</strong></span>
                        <span>Manusia Sebenar: <strong>{{ isset($gd['is_real_photo']) ? round($gd['is_real_photo'] * 100) . '%' : '-' }}</strong></span>
                        <span>Wajah Jelas: <strong>{{ isset($gd['face_clear']) ? round($gd['face_clear'] * 100) . '%' : '-' }}</strong></span>
                        <span>Blank/Rosak: <strong>{{ isset($gd['is_blank_or_unusable']) ? round($gd['is_blank_or_unusable'] * 100) . '%' : '-' }}</strong></span>
                    </div>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('superadmin.gemini.test-photo') }}" enctype="multipart/form-data"
              class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-end gap-3">
            @csrf
            <div class="flex-1 min-w-0">
                <label for="test_photo" class="block text-xs font-medium text-slate-700 mb-1">Uji Semakan Gambar (Selfie / Berdua / Objek / Blank)</label>
                <input id="test_photo" name="test_photo" type="file" accept="image/*" required
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-800 hover:file:bg-slate-200">
            </div>
            <button type="submit" class="touch-target rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold py-2 px-4 transition cursor-pointer shrink-0">
                Uji Gambar Ini
            </button>
        </form>
    </section>

    {{-- Donut Charts Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Donut 1: Unit Occupancy --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-4">Carta Donut: Status Penghunian Unit</h3>
            <div class="flex flex-col sm:flex-row items-center gap-6">
                <div class="relative w-40 h-40 shrink-0">
                    <svg viewBox="0 0 140 140" class="w-full h-full -rotate-90" role="img" aria-label="Carta donut penghunian unit">
                        <circle cx="70" cy="70" r="54" fill="none" stroke="#e2e8f0" stroke-width="18"/>
                        @if($analytics['total_units'] > 0)
                            {{-- Occupied --}}
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#0d9488" stroke-width="18"
                                    stroke-dasharray="{{ ($occPct / 100) * $circ }} {{ $circ }}"
                                    stroke-dashoffset="0"/>
                            {{-- Vacant --}}
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#f59e0b" stroke-width="18"
                                    stroke-dasharray="{{ ($vacPct / 100) * $circ }} {{ $circ }}"
                                    stroke-dashoffset="-{{ ($occPct / 100) * $circ }}"/>
                        @endif
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-2xl font-bold text-slate-900">{{ $analytics['total_units'] }}</span>
                        <span class="text-[11px] text-slate-500">Jumlah Unit</span>
                    </div>
                </div>

                <div class="flex-1 w-full space-y-2.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-teal-600"></span> Dihuni
                        </span>
                        <span class="font-bold text-slate-900">{{ $analytics['occupied_units'] }} ({{ $occPct }}%)</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-amber-500"></span> RUMAH KOSONG
                        </span>
                        <span class="font-bold text-slate-900">{{ $analytics['vacant_units'] }} ({{ $vacPct }}%)</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="w-3 h-3 rounded-full bg-slate-300"></span> Lain-lain
                        </span>
                        <span class="font-bold text-slate-900">{{ $analytics['maintenance_units'] }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Donut 2: Maintenance Tickets Status --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-4">Carta Donut: Status Laporan Kerosakan</h3>
            <div class="flex flex-col sm:flex-row items-center gap-6">
                <div class="relative w-40 h-40 shrink-0">
                    <svg viewBox="0 0 140 140" class="w-full h-full -rotate-90" role="img" aria-label="Carta donut status kerosakan">
                        <circle cx="70" cy="70" r="54" fill="none" stroke="#e2e8f0" stroke-width="18"/>
                        @if($analytics['total_tickets'] > 0)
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
                        <span class="text-2xl font-bold text-slate-900">{{ $analytics['total_tickets'] }}</span>
                        <span class="text-[11px] text-slate-500">Laporan</span>
                    </div>
                </div>

                <div class="flex-1 w-full space-y-2.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-3 h-3 rounded-full bg-emerald-500"></span> Selesai</span>
                        <span class="font-bold text-slate-900">{{ $analytics['tickets_completed'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-3 h-3 rounded-full bg-blue-500"></span> Dalam Tindakan</span>
                        <span class="font-bold text-slate-900">{{ $analytics['tickets_in_progress'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-3 h-3 rounded-full bg-amber-500"></span> Baharu / Disemak</span>
                        <span class="font-bold text-slate-900">{{ $analytics['tickets_pending'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-2 text-slate-700"><span class="w-3 h-3 rounded-full bg-rose-500"></span> Ditolak</span>
                        <span class="font-bold text-slate-900">{{ $analytics['tickets_rejected'] }}</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Bar Chart: Block Occupancy (A-J) --}}
    @if($rkat)
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Graf Bar: Penghunian Mengikut Blok ({{ $rkat->name }})</h3>
                    <p class="text-xs text-slate-500">Perbandingan unit dihuni dan kosong bagi Blok A–J.</p>
                </div>
                <a href="{{ route('blocks.index', ['rkat_id' => $rkat->id]) }}" class="text-xs font-semibold text-teal-700 hover:underline">Lihat Blok &rarr;</a>
            </div>

            <div class="space-y-3">
                @foreach($blocks as $blk)
                    @php
                        $bTotal = max(1, $blk->units_count);
                        $bOccPct = $blk->units_count > 0 ? round(($blk->occupied_units_count / $bTotal) * 100) : 0;
                        $bVacPct = $blk->units_count > 0 ? round(($blk->vacant_units_count / $bTotal) * 100) : 0;
                    @endphp
                    <div class="grid grid-cols-12 items-center gap-3 text-xs">
                        <div class="col-span-3 sm:col-span-2 font-semibold text-slate-800">{{ $blk->name }}</div>
                        <div class="col-span-6 sm:col-span-8">
                            <div class="w-full h-4 rounded-full bg-slate-100 overflow-hidden flex">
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

    {{-- RKAT Comparison Table --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <h3 class="text-base font-bold text-slate-900 mb-3">Ringkasan Semua RKAT</h3>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Jadual ringkasan RKAT">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 pr-4">Nama RKAT</th>
                        <th class="py-2.5 px-3">Blok</th>
                        <th class="py-2.5 px-3">Unit Dihuni</th>
                        <th class="py-2.5 px-3">Kerosakan</th>
                        <th class="py-2.5 px-3">Undian</th>
                        <th class="py-2.5 pl-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rkats as $item)
                        @php
                            $rUnits = $item->blocks->sum('units_count');
                            $rOcc = $item->blocks->sum('occupied_units_count');
                        @endphp
                        <tr>
                            <td class="py-3 pr-4 font-semibold text-slate-900">{{ $item->name }}</td>
                            <td class="py-3 px-3">{{ $item->blocks_count }}</td>
                            <td class="py-3 px-3">{{ $rOcc }} / {{ $rUnits }}</td>
                            <td class="py-3 px-3">{{ $item->maintenance_tickets_count }}</td>
                            <td class="py-3 px-3">{{ $item->polls_count }}</td>
                            <td class="py-3 pl-3 text-right">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
