@php
    $severityLabels = [
        'low' => 'Rendah',
        'medium' => 'Sederhana',
        'high' => 'Tinggi',
        'urgent' => 'Kecemasan',
    ];
    $refNo = 'LK-' . str_pad((string) $ticket->id, 5, '0', STR_PAD_LEFT);
@endphp
<!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Laporan Kerosakan {{ $refNo }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.4;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .logo {
            width: 58px;
            height: 58px;
        }
        .org-sub {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
        }
        .org-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            margin: 2px 0;
        }
        .doc-title {
            font-size: 8.5pt;
            font-weight: bold;
            color: #115e59;
        }
        .ref-label {
            font-size: 7.5pt;
            color: #64748b;
        }
        .ref-no {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            font-family: DejaVu Sans Mono, monospace;
        }
        .status-badge {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 8px;
            border-radius: 10px;
            background: #ccfbf1;
            color: #134e4a;
            font-size: 7.5pt;
            font-weight: bold;
        }
        h2 {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
            margin: 14px 0 6px 0;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        table.data th,
        table.data td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
            text-align: left;
        }
        table.data th {
            background: #f8fafc;
            color: #334155;
            font-weight: bold;
        }
        .desc-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            font-size: 9.5pt;
            color: #1e293b;
        }
        .photos-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
        }
        .photo-cell {
            width: 33.33%;
            border: 1px solid #cbd5e1;
            padding: 4px;
            text-align: center;
            vertical-align: middle;
        }
        .photo-img {
            max-width: 100%;
            max-height: 155px;
        }
        .photo-cap {
            font-size: 7.5pt;
            color: #64748b;
            margin-top: 3px;
        }
        .video-note {
            margin-top: 6px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 8px;
            font-size: 8pt;
            color: #334155;
        }
        table.sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26px;
            font-size: 8.5pt;
            page-break-inside: avoid;
        }
        table.sign-table td {
            width: 33.33%;
            padding-right: 14px;
            vertical-align: top;
        }
        .sign-line {
            border-top: 1px solid #475569;
            margin-top: 42px;
            padding-top: 4px;
        }
        .footer {
            margin-top: 18px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            font-size: 7.5pt;
            color: #64748b;
        }
        .avoid-break {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    {{-- Header --}}
    <table class="header-table">
        <tr>
            @if(! empty($logoDataUri))
                <td style="width: 68px; vertical-align: middle; padding-bottom: 8px;">
                    <img src="{{ $logoDataUri }}" class="logo" alt="Logo RKAT">
                </td>
            @endif
            <td style="vertical-align: middle; padding-bottom: 8px;">
                <div class="org-sub">Rumah Keluarga Angkatan Tentera (RKAT)</div>
                <div class="org-title">{{ $ticket->rkat?->name ?? 'RKAT Desa Setia Wira' }}</div>
                <div class="doc-title">BORANG LAPORAN KEROSAKAN (UNTUK TINDAKAN WAKIL PERUMAHAN)</div>
            </td>
            <td style="width: 120px; text-align: right; vertical-align: middle; padding-bottom: 8px;">
                <div class="ref-label">No. Rujukan</div>
                <div class="ref-no">{{ $refNo }}</div>
                <span class="status-badge">{{ $ticket->statusLabel() }}</span>
            </td>
        </tr>
    </table>

    {{-- Section 1: Summary --}}
    <div class="avoid-break">
        <h2>1. Maklumat Laporan &amp; Pengadu</h2>
        <table class="data">
            <tr>
                <th style="width: 22%;">Tajuk Kerosakan</th>
                <td colspan="3" style="font-weight: bold;">{{ $ticket->title }}</td>
            </tr>
            <tr>
                <th>Blok / Unit</th>
                <td style="width: 28%;">
                    {{ $ticket->block?->name ?? '-' }}
                    @if($ticket->unit) / <strong>{{ $ticket->unit->unit_code }}</strong> @endif
                </td>
                <th style="width: 22%;">Tarikh Laporan</th>
                <td style="width: 28%;">{{ $ticket->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <th>Kategori</th>
                <td>{{ $ticket->category }}</td>
                <th>Tahap Keterukan</th>
                <td style="font-weight: bold;">{{ $severityLabels[$ticket->severity] ?? strtoupper($ticket->severity) }}</td>
            </tr>
            <tr>
                <th>Lokasi Terperinci</th>
                <td colspan="3">{{ $ticket->location_detail ?: '-' }}</td>
            </tr>
            <tr>
                <th>Nama Pengadu</th>
                <td>{{ $ticket->user->name }}</td>
                <th>No. Telefon</th>
                <td>{{ $ticket->user->phone_e164 ?: '-' }}</td>
            </tr>
        </table>
    </div>

    {{-- Section 2: Description --}}
    <div class="avoid-break">
        <h2>2. Penerangan Kerosakan</h2>
        <div class="desc-box">{!! nl2br(e($ticket->description)) !!}</div>
    </div>

    {{-- Section 3: Photos / Video --}}
    @if(! empty($embeddedPhotos) || $videoAttachment)
        <div class="avoid-break">
            <h2>3. Bukti Gambar &amp; Lampiran</h2>
            @if(! empty($embeddedPhotos))
                <table class="photos-table">
                    @foreach(array_chunk($embeddedPhotos, 3) as $row)
                        <tr>
                            @foreach($row as $photo)
                                <td class="photo-cell">
                                    <img src="{{ $photo['src'] }}" class="photo-img" alt="{{ $photo['caption'] }}">
                                    <div class="photo-cap">{{ $photo['caption'] }}</div>
                                </td>
                            @endforeach
                            @for($i = count($row); $i < 3; $i++)
                                <td style="width: 33.33%;"></td>
                            @endfor
                        </tr>
                    @endforeach
                </table>
            @endif
            @if($videoAttachment)
                <div class="video-note">
                    <strong>Video Lampiran:</strong> Tersedia dalam sistem
                    @if($videoAttachment->duration_seconds) ({{ $videoAttachment->duration_seconds }} saat) @endif
                    &mdash; {{ route('tickets.show', $ticket) }}
                </div>
            @endif
        </div>
    @endif

    {{-- Section 4: Timeline --}}
    <div class="avoid-break">
        <h2>{{ (! empty($embeddedPhotos) || $videoAttachment) ? '4.' : '3.' }} Garis Masa &amp; Rekod Tindakan</h2>
        <table class="data" style="font-size: 8.5pt;">
            <thead>
                <tr>
                    <th style="width: 20%;">Tarikh / Masa</th>
                    <th style="width: 20%;">Status</th>
                    <th style="width: 38%;">Catatan Tindakan</th>
                    <th style="width: 22%;">Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ticket->updates as $upd)
                    <tr>
                        <td>{{ $upd->created_at->format('d/m/Y H:i') }}</td>
                        <td style="font-weight: bold;">
                            {{ \App\Models\MaintenanceTicket::STATUS_LABELS[$upd->status_to] ?? $upd->status_to }}
                        </td>
                        <td>{{ $upd->notes ?: '-' }}</td>
                        <td>{{ $upd->user->name }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Signatures --}}
    <table class="sign-table">
        <tr>
            <td>
                <strong>Disediakan oleh (Pengadu):</strong>
                <div class="sign-line">
                    <strong>{{ $ticket->user->name }}</strong><br>
                    Tarikh: {{ $ticket->created_at->format('d/m/Y') }}
                </div>
            </td>
            <td>
                <strong>Disemak oleh (Pengurus Blok):</strong>
                <div class="sign-line">
                    Nama:<br>
                    Tarikh:
                </div>
            </td>
            <td style="padding-right: 0;">
                <strong>Diterima oleh (Wakil Perumahan):</strong>
                <div class="sign-line">
                    Nama:<br>
                    Tarikh:
                </div>
            </td>
        </tr>
    </table>

    <table class="footer" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td>Dijana oleh Portal {{ $ticket->rkat?->name ?? 'RKAT' }} ({{ request()->getHost() }})</td>
            <td style="text-align: right;">Tarikh Cetakan: {{ now()->format('d/m/Y H:i') }}</td>
        </tr>
    </table>
</body>
</html>
