{{-- Tabel Kurva S per minggu (paket C). Kelas sanitra-scurve-* ada di hooks/admin-theme.blade.php. --}}
@php
    $percent = fn (?float $value): string => $value === null ? '—' : number_format($value, 2, ',', '.').'%';
    $signed = fn (?float $value): string => $value === null ? '—' : ($value > 0 ? '+' : ($value < 0 ? '−' : '')).number_format(abs($value), 2, ',', '.').'%';
@endphp
<div class="sanitra-scurve-wrap">
    <table class="sanitra-scurve-table">
        <thead>
            <tr>
                <th>Minggu</th>
                <th>Periode</th>
                <th class="num">Rencana (minggu)</th>
                <th class="num">Rencana kumulatif</th>
                <th class="num">Realisasi (minggu)</th>
                <th class="num">Realisasi kumulatif</th>
                <th class="num">Deviasi</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($result->weeks as $week)
                <tr @class(['is-current' => $week->isCurrent, 'has-issue' => $week->hasIssue])>
                    <td>{{ $week->label() }}@if ($week->isCurrent) ▶@endif</td>
                    <td>{{ $week->period() }}</td>
                    <td class="num">{{ $percent($week->plannedWeekly) }}</td>
                    <td class="num">{{ $percent($week->plannedCumulative) }}</td>
                    <td class="num">{{ $percent($week->actualWeekly) }}</td>
                    <td class="num">{{ $percent($week->actualCumulative) }}</td>
                    <td @class(['num', 'is-negative' => ($week->deviation ?? 0) < 0, 'is-positive' => ($week->deviation ?? 0) > 0])>{{ $signed($week->deviation) }}</td>
                    <td>@if ($week->hasIssue) ⚠ Terkendala @endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($result->issues !== [])
    <div class="sanitra-scurve-wrap" style="margin-top: 1rem;">
        <p class="sanitra-scurve-caption">Kendala project (penanda; tidak mengubah angka)</p>
        <table class="sanitra-scurve-table">
            <thead>
                <tr><th>Mulai</th><th>Selesai</th><th class="num">Lama</th><th>Uraian</th><th>Tahap terkait</th></tr>
            </thead>
            <tbody>
                @foreach ($result->issues as $issue)
                    <tr>
                        <td>{{ $issue->start->locale('id')->translatedFormat('d M Y') }}</td>
                        <td>{{ $issue->isOpen ? 'Masih terbuka' : $issue->end->locale('id')->translatedFormat('d M Y') }}</td>
                        <td class="num">{{ $issue->days() }} hari</td>
                        <td>{{ \Illuminate\Support\Str::limit($issue->description, 120) }}</td>
                        <td>{{ $issue->stageName ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
