<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kurva S {{ $project->code }}</title>
    @include('pdf.partials.styles')
    <style>
        @page { size: A4 landscape; margin: 14mm 14mm 18mm; }
        .sc-ident td { padding: 3px 0; font-size: 8.5pt; }
        .sc-ident td.lbl { width: 16%; color: #6b7280; }
        .sc-sum { margin: 12px 0 10px; }
        .sc-sum td { width: 25%; padding: 8px 10px; background: #f1f5f9; border-right: 3px solid #fff; }
        .sc-sum-lbl { color: #6b7280; font-size: 7.5pt; text-transform: uppercase; }
        .sc-sum-val { color: #111827; font-size: 12pt; font-weight: bold; }
        .sc-chart { width: 100%; margin: 4px 0 12px; }
        .sc-weeks td, .sc-weeks th { font-size: 8pt; padding: 5px 6px; }
        .sc-weeks tr.current td { background: #ecfdf5; font-weight: bold; }
        .sc-weeks tr.issue td.wk { color: #b45309; }
        .neg { color: #be123c; }
        .pos { color: #15803d; }
    </style>
</head>
<body>
    @include('pdf.partials.footer', ['label' => 'Kurva S #'.$project->code.' · dicetak '.$printedAt])
    @include('pdf.partials.header', ['title' => 'Kurva S', 'number' => $project->code])

    @php($reference = $result->referenceWeek())
    @php($status = $result->deviationStatus())

    <table class="sc-ident" style="margin-top: 10px;">
        <tr>
            <td class="lbl">Nama Project</td><td>{{ $project->project_name }}</td>
            <td class="lbl">Klien</td><td>{{ $project->client?->name }}</td>
        </tr>
        <tr>
            <td class="lbl">Periode</td>
            <td>{{ $project->start_date->locale('id')->translatedFormat('d M Y') }} – {{ $project->end_date->locale('id')->translatedFormat('d M Y') }}</td>
            <td class="lbl">PIC</td><td>{{ $project->picEmployee?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Planning</td>
            <td>Versi {{ $planning?->version }} · final {{ $planning?->finalized_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</td>
            <td class="lbl">Difinalisasi Oleh</td><td>{{ $planning?->finalizedBy?->name ?? '-' }}</td>
        </tr>
    </table>

    <table class="sc-sum"><tr>
        <td><div class="sc-sum-lbl">Minggu</div><div class="sc-sum-val">{{ $reference?->label() ?? '—' }} dari {{ $result->weekCount() }}</div></td>
        <td><div class="sc-sum-lbl">Rencana s.d. minggu ini</div><div class="sc-sum-val">{{ $percent($result->plannedToDate()) }}</div></td>
        <td><div class="sc-sum-lbl">Realisasi</div><div class="sc-sum-val">{{ $percent($result->actualToDate()) }}</div></td>
        <td><div class="sc-sum-lbl">Deviasi</div><div class="sc-sum-val {{ $result->deviation() < 0 ? 'neg' : 'pos' }}">{{ $signedPercent($result->deviation()) }} · {{ $status['label'] }}</div></td>
    </tr></table>

    <img class="sc-chart" src="{{ $chart }}" alt="Grafik Kurva S">

    <table class="lines sc-weeks">
        <thead><tr>
            <th>Minggu</th><th>Periode</th>
            <th class="right">Rencana (minggu)</th><th class="right">Rencana kumulatif</th>
            <th class="right">Realisasi (minggu)</th><th class="right">Realisasi kumulatif</th>
            <th class="right">Deviasi</th><th>Keterangan</th>
        </tr></thead>
        <tbody>
            @foreach ($result->weeks as $week)
                <tr class="{{ $week->isCurrent ? 'current' : '' }} {{ $week->hasIssue && ! ($hideIssues ?? false) ? 'issue' : '' }}">
                    <td class="wk">{{ $week->label() }}{{ $week->isCurrent ? ' (kini)' : '' }}</td>
                    <td class="nowrap">{{ $week->period() }}</td>
                    <td class="right">{{ $percent($week->plannedWeekly) }}</td>
                    <td class="right">{{ $percent($week->plannedCumulative) }}</td>
                    <td class="right">{{ $percent($week->actualWeekly) }}</td>
                    <td class="right">{{ $percent($week->actualCumulative) }}</td>
                    <td class="right {{ ($week->deviation ?? 0) < 0 ? 'neg' : (($week->deviation ?? 0) > 0 ? 'pos' : '') }}">{{ $signedPercent($week->deviation) }}</td>
                    <td>{{ $week->hasIssue && ! ($hideIssues ?? false) ? 'Terkendala' : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (! ($hideIssues ?? false) && $result->issues !== [])
        <div style="margin-top: 12px; font-weight: bold;">Kendala project</div>
        <table class="lines sc-weeks">
            <thead><tr><th>Mulai</th><th>Selesai</th><th class="right">Lama</th><th>Uraian</th><th>Tahap terkait</th></tr></thead>
            <tbody>
                @foreach ($result->issues as $issue)
                    <tr>
                        <td class="nowrap">{{ $issue->start->locale('id')->translatedFormat('d M Y') }}</td>
                        <td class="nowrap">{{ $issue->isOpen ? 'Masih terbuka' : $issue->end->locale('id')->translatedFormat('d M Y') }}</td>
                        <td class="right">{{ $issue->days() }} hari</td>
                        <td>{{ \Illuminate\Support\Str::limit($issue->description, 120) }}</td>
                        <td>{{ $issue->stageName ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
