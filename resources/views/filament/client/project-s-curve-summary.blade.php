{{-- Ringkasan Kurva S Portal Client (tanpa data termin). --}}
@if ($summary !== null)
    <div class="portal-summary">
        <div><small>Rencana s.d. minggu ini</small><strong>{{ $summary['planned'] }}</strong></div>
        <div><small>Realisasi</small><strong>{{ $summary['actual'] }}</strong></div>
        <div><small>Deviasi</small><strong>{{ $summary['deviation'] }}</strong>
            <x-filament::badge :color="$summary['color']" size="sm">{{ $summary['label'] }}</x-filament::badge>
        </div>
    </div>
    <style>
        .portal-summary { display: grid; grid-template-columns: 1fr; gap: 0.75rem; }
        @media (min-width: 768px) { .portal-summary { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .portal-summary > div { display: flex; flex-direction: column; align-items: flex-start; gap: 0.25rem; padding: 0.75rem; border-radius: 0.5rem; background: rgb(249 250 251); }
        .portal-summary small { font-size: 0.75rem; color: rgb(107 114 128); }
        .portal-summary strong { font-size: 1.125rem; color: rgb(3 7 18); }
    </style>
@endif
