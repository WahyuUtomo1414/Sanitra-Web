{{-- Rincian tahap Kurva S: rencana planning vs tanggal selesai aktual. --}}
<div class="sanitra-scurve-wrap">
    <table class="sanitra-scurve-table">
        <thead>
            <tr><th>No</th><th>Tahap</th><th class="num">Bobot</th><th>Rencana</th><th>Selesai aktual</th><th class="num">Selisih (hari)</th></tr>
        </thead>
        <tbody>
            @foreach ($stages as $stage)
                <tr>
                    <td>{{ $stage['sequence'] }}</td>
                    <td @if ($stage['isSub'] ?? false) style="padding-inline-start: 1.5rem" @endif>{{ $stage['name'] }}</td>
                    <td class="num">{{ $stage['weight'] }}%</td>
                    <td>{{ $stage['planned'] }}</td>
                    <td>{{ $stage['actual'] ?? '—' }}</td>
                    <td @class(['num', 'is-negative' => ($stage['lateDays'] ?? 0) > 0, 'is-positive' => ($stage['lateDays'] ?? 0) < 0])>
                        {{ $stage['lateDays'] === null ? '—' : ($stage['lateDays'] > 0 ? '+' : '').$stage['lateDays'] }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
