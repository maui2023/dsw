@php
    $severityLabels = [
        'low' => 'Rendah',
        'medium' => 'Sederhana',
        'high' => 'Tinggi',
        'urgent' => 'Kecemasan',
    ];
    $refNo = 'LK-' . str_pad((string) $ticket->id, 5, '0', STR_PAD_LEFT);
    $imageAttachments = $ticket->attachments->where('file_type', 'image');
    $videoAttachment = $ticket->attachments->firstWhere('file_type', 'video');
@endphp
<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <title>Laporan Kerosakan {{ $refNo }} — {{ $ticket->rkat?->name ?? 'RKAT' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm;
        }
        @media print {
            body {
                background: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: none !important;
            }
            .avoid-break {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased min-h-dvh py-6 px-4 print:p-0">
    {{-- Toolbar (hidden when printing) --}}
    <div class="no-print max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-2 bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-xs">
        <a href="{{ route('tickets.show', $ticket) }}" class="text-sm font-semibold text-teal-700 hover:underline">
            &larr; Kembali ke Laporan
        </a>
        <div class="flex items-center gap-2">
            <span class="hidden sm:inline text-xs text-slate-500">Pilih <strong>Simpan sebagai PDF</strong> pada dialog cetakan.</span>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold cursor-pointer">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    {{-- A4 Sheet --}}
    <article class="sheet max-w-[210mm] mx-auto bg-white border border-slate-200 shadow-sm rounded-xl p-6 sm:p-10 space-y-6">
        {{-- Official Header --}}
        <header class="flex items-center justify-between gap-4 border-b-2 border-slate-900 pb-4">
            <div class="flex items-center gap-3.5">
                <img src="/icons/logo-rkat.png" alt="Logo RKAT" class="w-16 h-16 object-contain shrink-0">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Rumah Keluarga Angkatan Tentera (RKAT)
                    </div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">
                        {{ $ticket->rkat?->name ?? 'RKAT Desa Setia Wira' }}
                    </h1>
                    <div class="text-xs font-semibold text-teal-800 mt-0.5">
                        BORANG LAPORAN KEROSAKAN (UNTUK TINDAKAN WAKIL PERUMAHAN)
                    </div>
                </div>
            </div>
            <div class="text-right shrink-0 text-xs">
                <div class="text-slate-500">No. Rujukan</div>
                <div class="font-mono font-bold text-base text-slate-900">{{ $refNo }}</div>
                <div class="mt-1 inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-teal-100 text-teal-900">
                    {{ $ticket->statusLabel() }}
                </div>
            </div>
        </header>

        {{-- Summary Details Table --}}
        <section class="avoid-break">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">1. Maklumat Laporan &amp; Pengadu</h2>
            <table class="w-full text-sm border border-slate-300 border-collapse">
                <tbody>
                    <tr>
                        <th class="w-1/4 bg-slate-50 border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Tajuk Kerosakan</th>
                        <td class="border border-slate-300 px-3 py-2 font-semibold text-slate-900" colspan="3">{{ $ticket->title }}</td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Blok / Unit</th>
                        <td class="w-1/4 border border-slate-300 px-3 py-2">
                            {{ $ticket->block?->name ?? '-' }}
                            @if($ticket->unit) / <strong>{{ $ticket->unit->unit_code }}</strong> @endif
                        </td>
                        <th class="w-1/4 bg-slate-50 border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Tarikh Laporan</th>
                        <td class="w-1/4 border border-slate-300 px-3 py-2">{{ $ticket->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Kategori</th>
                        <td class="border border-slate-300 px-3 py-2">{{ $ticket->category }}</td>
                        <th class="bg-slate-50 border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Tahap Keterukan</th>
                        <td class="border border-slate-300 px-3 py-2 font-semibold">{{ $severityLabels[$ticket->severity] ?? strtoupper($ticket->severity) }}</td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Lokasi Terperinci</th>
                        <td class="border border-slate-300 px-3 py-2" colspan="3">{{ $ticket->location_detail ?: '-' }}</td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">Nama Pengadu</th>
                        <td class="border border-slate-300 px-3 py-2">{{ $ticket->user->name }}</td>
                        <th class="bg-slate-50 border border-slate-300 px-3 py-2 text-left font-semibold text-slate-700">No. Telefon</th>
                        <td class="border border-slate-300 px-3 py-2 font-mono">{{ $ticket->user->phone_e164 ?: '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        {{-- Description --}}
        <section class="avoid-break">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">2. Penerangan Kerosakan</h2>
            <div class="border border-slate-300 rounded-md p-3.5 text-sm text-slate-800 whitespace-pre-line leading-relaxed">{{ $ticket->description }}</div>
        </section>

        {{-- Photo / Video Evidence --}}
        @if($imageAttachments->isNotEmpty() || $ticket->photo_path || $videoAttachment)
            <section class="avoid-break">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">3. Bukti Gambar &amp; Lampiran</h2>
                @if($imageAttachments->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($imageAttachments as $idx => $att)
                            <figure class="border border-slate-300 rounded-md overflow-hidden avoid-break">
                                <img src="{{ asset('storage/' . $att->file_path) }}" alt="Gambar {{ $idx + 1 }}" class="w-full h-44 object-cover">
                                <figcaption class="text-[11px] text-slate-600 px-2 py-1 bg-slate-50 border-t border-slate-200">
                                    Gambar {{ $idx + 1 }}
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                @elseif($ticket->photo_path)
                    <figure class="border border-slate-300 rounded-md overflow-hidden inline-block">
                        <img src="{{ asset('storage/' . $ticket->photo_path) }}" alt="Gambar kerosakan" class="max-h-72 object-contain">
                    </figure>
                @endif

                @if($videoAttachment)
                    <p class="mt-2.5 text-xs text-slate-700 border border-slate-300 rounded-md px-3 py-2 bg-slate-50">
                        <strong>Video Lampiran:</strong> Tersedia dalam sistem
                        @if($videoAttachment->duration_seconds) ({{ $videoAttachment->duration_seconds }} saat) @endif
                        &mdash; <span class="font-mono break-all">{{ route('tickets.show', $ticket) }}</span>
                    </p>
                @endif
            </section>
        @endif

        {{-- Action Timeline --}}
        <section class="avoid-break">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                {{ ($imageAttachments->isNotEmpty() || $ticket->photo_path || $videoAttachment) ? '4.' : '3.' }} Garis Masa &amp; Rekod Tindakan
            </h2>
            <table class="w-full text-xs border border-slate-300 border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-700">
                        <th class="border border-slate-300 px-2.5 py-2 text-left w-32">Tarikh / Masa</th>
                        <th class="border border-slate-300 px-2.5 py-2 text-left w-32">Status</th>
                        <th class="border border-slate-300 px-2.5 py-2 text-left">Catatan Tindakan</th>
                        <th class="border border-slate-300 px-2.5 py-2 text-left w-36">Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ticket->updates as $upd)
                        <tr>
                            <td class="border border-slate-300 px-2.5 py-2 align-top font-mono">{{ $upd->created_at->format('d/m/Y H:i') }}</td>
                            <td class="border border-slate-300 px-2.5 py-2 align-top font-semibold">
                                {{ \App\Models\MaintenanceTicket::STATUS_LABELS[$upd->status_to] ?? $upd->status_to }}
                            </td>
                            <td class="border border-slate-300 px-2.5 py-2 align-top">
                                {{ $upd->notes ?: '-' }}
                                @if($upd->photo_path)
                                    <div class="mt-1.5">
                                        <img src="{{ asset('storage/' . $upd->photo_path) }}" alt="Bukti tindakan" class="max-h-32 rounded border border-slate-200">
                                    </div>
                                @endif
                            </td>
                            <td class="border border-slate-300 px-2.5 py-2 align-top">{{ $upd->user->name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        {{-- Sign-off Boxes --}}
        <section class="avoid-break pt-6 grid grid-cols-3 gap-6 text-xs text-slate-700">
            <div>
                <div class="font-semibold mb-12">Disediakan oleh (Pengadu):</div>
                <div class="border-t border-slate-500 pt-1">
                    <div class="font-semibold text-slate-900">{{ $ticket->user->name }}</div>
                    <div>Tarikh: {{ $ticket->created_at->format('d/m/Y') }}</div>
                </div>
            </div>
            <div>
                <div class="font-semibold mb-12">Disemak oleh (Pengurus Blok):</div>
                <div class="border-t border-slate-500 pt-1">
                    <div>Nama:</div>
                    <div>Tarikh:</div>
                </div>
            </div>
            <div>
                <div class="font-semibold mb-12">Diterima oleh (Wakil Perumahan):</div>
                <div class="border-t border-slate-500 pt-1">
                    <div>Nama:</div>
                    <div>Tarikh:</div>
                </div>
            </div>
        </section>

        {{-- Footer --}}
        <footer class="pt-3 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-500">
            <span>Dijana oleh Portal {{ $ticket->rkat?->name ?? 'RKAT' }} ({{ request()->getHost() }})</span>
            <span>Tarikh Cetakan: {{ now()->format('d/m/Y H:i') }}</span>
        </footer>
    </article>
</body>
</html>
