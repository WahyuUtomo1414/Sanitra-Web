<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>BAST {{ $bast->code }}</title>
    @include('pdf.partials.styles')
    <style>
        .ba { color: #111827; font-size: 10.5pt; line-height: 1.6; }
        .ba-title { text-align: center; font-size: 12pt; font-weight: bold; margin: 26px 0 4px; }
        .ba-no { text-align: center; color: #374151; font-size: 9.5pt; margin-bottom: 26px; }
        .ba p { margin: 0 0 16px; text-align: justify; }
        .ba-fields { margin: 4px 0 20px; }
        .ba-fields td { padding: 5px 0; }
        .ba-fields td.lbl { width: 26%; }
        .ba-fields td.sep { width: 3%; }
        .ba-sign { margin-top: 6px; page-break-inside: avoid; }
        .ba-sign td { width: 50%; padding-right: 16px; }
        .ba-sign-space { height: 92px; }
    </style>
</head>
<body>
    @include('pdf.partials.footer', ['label' => 'Berita Acara Serah Terima #'.$bast->code])
    @include('pdf.partials.header', ['title' => 'BAST', 'number' => $bast->code])

    <div class="ba">
        <div class="ba-title">BERITA ACARA SERAH TERIMA PEKERJAAN (BAST)</div>
        <div class="ba-no">No. : {{ $bast->code }}</div>

        <p>
            Pada hari {{ $dayName }}, tanggal {{ $dateText }} kami,
            {{ $company?->legal_name ?: $company?->name }} telah menyelesaikan pekerjaan sebagai berikut :
        </p>

        <table class="ba-fields">
            <tr>
                <td class="lbl">Nama Pekerjaan</td><td class="sep">:</td>
                <td>{{ $bast->work_name }}</td>
            </tr>
            <tr>
                <td class="lbl">Periode Pekerjaan</td><td class="sep">:</td>
                <td>{{ $period }}</td>
            </tr>
            <tr>
                <td class="lbl">Laporan Pekerjaan</td><td class="sep">:</td>
                <td>{!! $bast->work_report ? nl2br(e($bast->work_report)) : '-' !!}</td>
            </tr>
        </table>

        <p>Demikian Berita Acara Serah Terima ini dibuat, atas kerjasamanya kami ucapkan terima kasih.</p>

        <div>{{ $bast->place }}, {{ $dateText }}</div>
        <div style="margin-bottom: 8px;">Dibuat Oleh,</div>

        <table class="ba-sign">
            <tr>
                <td>(Pihak Yang Menyerahkan Pekerjaan)</td>
                <td>(Pihak Yang Menerima Pekerjaan)</td>
            </tr>
            <tr>
                <td>{{ $company?->legal_name ?: $company?->name }}</td>
                <td>{{ $bast->client?->name }}</td>
            </tr>
            <tr>
                <td><div class="ba-sign-space"></div></td>
                <td></td>
            </tr>
            <tr>
                <td>
                    {{ $bast->handoverBy?->name }}<br>
                    {{ $bast->handoverBy?->position }}
                </td>
                <td>
                    {{ $bast->receiver_name }}<br>
                    {{ $bast->receiver_position }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
