<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>BAST {{ $bast->code }}</title>
    <style>
        @page { size: A4 portrait; margin: 15mm 15mm 18mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #111827; font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .right { text-align: right; }
        .center { text-align: center; }
        .nowrap { white-space: nowrap; }
        .bold { font-weight: bold; }
        .muted { color: #6b7280; }
        .small { font-size: 7.5pt; }

        /* ── HEADER ── */
        .hdr-logo { width: 120px; padding-right: 6px; vertical-align: middle; }
        .hdr-logo img { max-width: 115px; max-height: 85px; }
        .hdr-co { vertical-align: middle; }
        .hdr-co-name { color: #1e3a8a; font-size: 12.5pt; font-weight: bold; line-height: 1.2; }
        .hdr-co-detail { color: #6b7280; font-size: 7pt; margin-top: 4px; line-height: 1.55; }
        .hdr-title { text-align: right; vertical-align: middle; width: 175px; }
        .hdr-doc-kicker { color: #6b7280; font-size: 6.5pt; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; }
        .hdr-doc-title { color: #1e3a8a; font-size: 13pt; font-weight: bold; line-height: 1; }
        .hdr-divider { border: 0; border-top: 2.5px solid #1e3a8a; margin: 10px 0 0; }

        /* ── META BAND ── */
        .meta-band { border: 1px solid #bfdbfe; margin: 12px 0; }
        .meta-band td { padding: 9px 12px; border-right: 1px solid #bfdbfe; }
        .meta-band td:last-child { border-right: none; }
        .meta-lbl { color: #6b7280; font-size: 6.5pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 3px; }
        .meta-val { color: #111827; font-size: 9pt; font-weight: bold; }
        .meta-hi-cell { background: #eff6ff; }
        .meta-hi-cell .meta-val { color: #1e3a8a; }

        /* ── CLIENT ── */
        .block-lbl { color: #6b7280; font-size: 6.5pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 4px; }
        .client-name { color: #111827; font-size: 10.5pt; font-weight: bold; }
        .client-addr { color: #374151; font-size: 7.5pt; margin-top: 3px; line-height: 1.55; }

        /* ── SECTION LABEL ── */
        .sec-lbl { color: #1e3a8a; font-size: 7.5pt; font-weight: bold; letter-spacing: 0.8px; text-transform: uppercase; border-bottom: 1.5px solid #bfdbfe; padding-bottom: 4px; margin: 14px 0 8px; page-break-after: avoid; }

        /* ── ITEMS TABLE ── */
        .items-tbl { font-size: 8pt; }
        .items-tbl thead { display: table-header-group; }
        .items-tbl tr { page-break-inside: avoid; }
        .items-tbl th { background: #1e3a8a; color: #ffffff; font-size: 7pt; font-weight: bold; padding: 7px 8px; border: 1px solid #1e3a8a; }
        .items-tbl td { border: 1px solid #e5e7eb; padding: 8px 8px; }
        .items-tbl tbody tr:nth-child(even) td { background: #f0f4ff; }
        .term-name { font-weight: bold; color: #111827; }
        .term-desc { color: #6b7280; font-size: 7pt; margin-top: 2px; }

        /* ── NOTES ── */
        .notes-box { border-left: 3px solid #bfdbfe; padding: 7px 10px; color: #374151; font-size: 8pt; white-space: pre-line; page-break-inside: avoid; margin-top: 12px; text-align: justify; }

        /* ── SIGNATURE ── */
        .sig-tbl { margin-top: 22px; page-break-inside: avoid; }
        .sig-tbl td { width: 50%; text-align: center; vertical-align: bottom; padding: 0 12px; }
        .sig-tbl td:first-child { padding-left: 0; }
        .sig-tbl td:last-child { padding-right: 0; }
        .sig-box { border: 1px solid #e5e7eb; padding: 10px 10px 0; }
        .sig-lbl { color: #6b7280; font-size: 7.5pt; }
        .sig-party { color: #1e3a8a; font-size: 8.5pt; font-weight: bold; margin-top: 2px; }
        .sig-space { height: 58px; }
        .sig-line { border-top: 1px solid #6b7280; margin: 0 18px; padding-top: 4px; color: #374151; font-size: 7pt; }

        /* ── FOOTER ── */
        .doc-footer { border-top: 1px solid #e5e7eb; color: #9ca3af; font-size: 6.5pt; margin-top: 16px; padding-top: 5px; text-align: center; }
    </style>
</head>
<body>
    {{-- HEADER --}}
    <table><tr>
        <td class="hdr-logo">
            @if ($logoData)
                <img src="{{ $logoData }}" alt="Logo {{ $company?->name }}">
            @endif
        </td>
        <td class="hdr-co">
            <div class="hdr-co-name">{{ $company?->legal_name ?: $company?->name }}</div>
            @if ($company?->address)
                <div class="hdr-co-detail">
                    {{ $company->address }}@if ($company->postal_code), {{ $company->postal_code }}@endif<br>
                    @if ($company->phone)Tel: {{ $company->phone }}@endif
                    @if ($company->phone && $company->website) &nbsp;·&nbsp; @endif
                    @if ($company->website){{ preg_replace('#^https?://#i', '', rtrim($company->website, '/')) }}@endif
                </div>
            @endif
        </td>
        <td class="hdr-title">
            <div class="hdr-doc-kicker">BAST</div>
            <div class="hdr-doc-title">{{ $template->document_title }}</div>
        </td>
    </tr></table>
    <hr class="hdr-divider">

    <table class="meta-band"><tr>
        <td>
            <div class="meta-lbl">Nomor BAST</div>
            <div class="meta-val">{{ $bast->code }}</div>
        </td>
        <td>
            <div class="meta-lbl">Tanggal</div>
            <div class="meta-val">{{ $bast->transaction_date?->locale('id')->translatedFormat('d F Y') }}</div>
        </td>
        <td class="meta-hi-cell">
            <div class="meta-lbl">Nomor Project</div>
            <div class="meta-val">{{ $project->code }}</div>
        </td>
    </tr></table>

    <div class="block-lbl">Project</div>
    <div class="client-name">{{ $project->project_name }}</div>
    <div class="client-addr">{{ $client?->name }}@if ($client?->address) · {{ $client->address }}@endif</div>

    <div class="sec-lbl">Pemeriksaan Serah Terima</div>
    <table class="items-tbl">
        <colgroup>
            <col style="width: 8%;">
            <col style="width: 49%;">
            <col style="width: 13%;">
            <col style="width: 30%;">
        </colgroup>
        <thead>
            <tr>
                <th class="center">No.</th>
                <th>Pernyataan</th>
                <th class="center">Jawaban</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $item->question }}</td>
                    <td class="center">{{ $item->answer?->label() ?? '–' }}</td>
                    <td>{{ $item->notes ?: '–' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (filled($bast->notes))
        <div class="sec-lbl">Catatan Umum</div>
        <div class="notes-box">{{ $bast->notes }}</div>
    @endif

    <table class="sig-tbl"><tr>
        <td><div class="sig-box">
            <div class="sig-lbl">Pihak yang Menyerahkan</div>
            <div class="sig-party">{{ $company?->legal_name ?: $company?->name }}</div>
            <div class="sig-space"></div>
            <div class="sig-line">{{ $handoverBy?->name }}</div>
            <div class="sig-lbl">{{ $handoverBy?->position }}</div>
        </div></td>
        <td><div class="sig-box">
            <div class="sig-lbl">Pihak Penerima</div>
            <div class="sig-party">{{ $client?->name }}</div>
            <div class="sig-space"></div>
            <div class="sig-line">{{ $bast->receiver_name }}</div>
            <div class="sig-lbl">{{ $bast->receiver_position }}</div>
        </div></td>
    </tr></table>
</body>
</html>
