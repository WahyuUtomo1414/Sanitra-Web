{{-- Baris alur dan kartu ringkasan project Konstruksi (paket 05 §5.1). Data dari BuildStageGanttService::summary(). --}}
@php
    $percent = fn (float $value): string => \Illuminate\Support\Number::format($value, maxPrecision: 1, locale: 'id').'%';
    $deviationClass = ['success' => 'is-good', 'warning' => 'is-warn', 'danger' => 'is-bad'][$summary['deviationColor']] ?? '';
@endphp
<div class="sanitra-construction-summary">
    <ol class="sanitra-steps">
        @foreach ($summary['steps'] as $step)
            <li class="is-{{ $step['state'] }}">
                <span class="dot">{{ $step['state'] === 'done' ? '✓' : $loop->iteration }}</span>
                <span>{{ $step['label'] }}</span>
            </li>
        @endforeach
    </ol>
    <div class="sanitra-kpis">
        <div><small>Rencana s.d. minggu ini</small><strong>{{ $percent($summary['plannedToDate']) }}</strong></div>
        <div><small>Realisasi</small><strong>{{ $percent($summary['actualToDate']) }}</strong></div>
        <div class="{{ $deviationClass }}"><small>Deviasi</small><strong>{{ $summary['deviation'] > 0 ? '+' : '' }}{{ $percent($summary['deviation']) }}</strong><em>{{ $summary['deviationLabel'] }}</em></div>
        <div><small>Termin siap tagih</small><strong>{{ $summary['termsReady'] }} dari {{ $summary['termsTotal'] }}</strong><em>{{ $summary['termsBilled'] }} sudah ditagih</em></div>
    </div>
</div>

@once
    <style>
        .sanitra-steps { display: flex; flex-wrap: wrap; gap: 0.5rem 1.5rem; margin-block-end: 1rem; font-size: 0.85rem; }
        .sanitra-steps li { display: inline-flex; align-items: center; gap: 0.4rem; color: rgb(113 113 122); }
        .sanitra-steps li:not(:last-child)::after { content: '→'; margin-inline-start: 1rem; color: rgb(212 212 216); }
        .sanitra-steps .dot { display: inline-flex; align-items: center; justify-content: center; inline-size: 1.4rem; block-size: 1.4rem; border-radius: 999px; border: 2px solid rgb(212 212 216); font-size: 0.7rem; }
        .sanitra-steps .is-done { color: rgb(22 101 52); }
        .sanitra-steps .is-done .dot { background: rgb(22 163 74); border-color: rgb(22 163 74); color: #fff; }
        .sanitra-steps .is-current { color: rgb(24 24 27); font-weight: 600; }
        .sanitra-steps .is-current .dot { border-color: rgb(22 163 74); color: rgb(22 101 52); }
        .sanitra-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: 0.75rem; }
        .sanitra-kpis > div { display: flex; flex-direction: column; gap: 0.15rem; padding: 0.75rem 1rem; border: 1px solid rgb(228 228 231); border-radius: 0.75rem; }
        .sanitra-kpis small { color: rgb(113 113 122); font-size: 0.75rem; }
        .sanitra-kpis strong { font-size: 1.35rem; }
        .sanitra-kpis em { font-style: normal; font-size: 0.75rem; color: rgb(113 113 122); }
        .sanitra-kpis .is-good strong { color: rgb(22 163 74); }
        .sanitra-kpis .is-warn strong { color: rgb(202 138 4); }
        .sanitra-kpis .is-bad strong { color: rgb(220 38 38); }
    </style>
@endonce
