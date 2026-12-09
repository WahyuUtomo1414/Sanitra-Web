{{-- LKH hari ini untuk Operator (mobile-first). Data dari OperatorDailyReportsWidget::getViewData(). --}}
<x-filament-widgets::widget>
    <x-filament::section heading="LKH Hari Ini">
        @forelse ($today as $item)
            <div class="sanitra-lkh-item">
                <div class="sanitra-lkh-text">
                    <div class="sanitra-lkh-title">{{ $item['location'] }}</div>
                    <div class="sanitra-lkh-muted">{{ $item['client'] }}</div>
                    <x-filament::badge :color="$item['color']" class="sanitra-lkh-badge">{{ $item['label'] }}</x-filament::badge>
                </div>
                @if ($item['url'])
                    <x-filament::button tag="a" :href="$item['url']" :outlined="$item['action'] === 'Lihat'">{{ $item['action'] }}</x-filament::button>
                @endif
            </div>
        @empty
            <p class="sanitra-lkh-muted">Anda belum ditugaskan di kontrak layanan yang aktif. Hubungi Teknis Support Service agar ditambahkan sebagai operator.</p>
        @endforelse

        @if ($rejected !== [])
            <div class="sanitra-lkh-subheading">Ditolak, perlu diperbaiki</div>
            @foreach ($rejected as $item)
                <div class="sanitra-lkh-item">
                    <div class="sanitra-lkh-text">
                        <div class="sanitra-lkh-title">{{ $item['location'] }}</div>
                        <div class="sanitra-lkh-muted">{{ $item['date'] }}</div>
                    </div>
                    <x-filament::button tag="a" :href="$item['url']" color="danger">Perbaiki</x-filament::button>
                </div>
            @endforeach
        @endif
    </x-filament::section>

    <style>
        .sanitra-lkh-item { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 0; border-bottom: 1px solid #f3f4f6; }
        .sanitra-lkh-item:last-of-type { border-bottom: 0; }
        .sanitra-lkh-text { flex: 1 1 12rem; min-width: 0; }
        .sanitra-lkh-title { font-weight: 600; overflow-wrap: anywhere; }
        .sanitra-lkh-muted { font-size: 0.875rem; color: #6b7280; }
        .sanitra-lkh-badge { margin-top: 0.375rem; width: fit-content; white-space: normal; }
        .sanitra-lkh-subheading { margin-top: 1rem; font-weight: 600; color: #be123c; }
    </style>
</x-filament-widgets::widget>
