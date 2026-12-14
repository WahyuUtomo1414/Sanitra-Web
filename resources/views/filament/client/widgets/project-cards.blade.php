{{--
    Kartu project Beranda Portal Client (App\Filament\Client\Widgets\ClientProjectCards). Panel tidak memakai tema
    Vite sendiri, jadi gaya ditulis di sini (pola sama dengan gantt.blade.php), bukan kelas Tailwind bebas.
--}}
<x-filament-widgets::widget>
    @php($projects = $this->projects())

    @if ($projects === [])
        <x-filament::section>
            <p class="portal-empty">Belum ada project Konsultan atau Konstruksi yang bisa ditampilkan. Hubungi Marketing Sanitra bila ada project yang belum muncul.</p>
        </x-filament::section>
    @else
        <div class="portal-cards">
            @foreach ($projects as $project)
                <a href="{{ $project['url'] }}" class="portal-card" data-project-code="{{ $project['code'] }}">
                    <div class="portal-card-head">
                        <div class="portal-card-title">
                            <small>{{ $project['code'] }} &middot; {{ $project['category'] }}</small>
                            <strong>{{ $project['name'] }}</strong>
                        </div>
                        <x-filament::badge :color="$project['statusColor']">{{ $project['statusLabel'] }}</x-filament::badge>
                    </div>

                    <div class="portal-card-progress">
                        <span>Progres</span>
                        <strong>{{ \Illuminate\Support\Number::format($project['progress'], maxPrecision: 2, locale: 'id') }}%</strong>
                    </div>
                    <div class="portal-card-bar"><div style="width: {{ min(100, max(0, $project['progress'])) }}%"></div></div>

                    <div class="portal-card-foot">
                        <span>{{ $project['startDate'] ?? '—' }} s.d. {{ $project['endDate'] ?? '—' }}</span>
                        @if ($project['lateLabel'])
                            <x-filament::badge :color="$project['lateColor']" size="sm">{{ $project['lateLabel'] }}</x-filament::badge>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    <style>
        .portal-empty { font-size: 0.875rem; color: rgb(75 85 99); }
        .portal-cards { display: grid; grid-template-columns: 1fr; gap: 1rem; }
        @media (min-width: 768px) { .portal-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1280px) { .portal-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .portal-card { display: block; padding: 1rem; border-radius: 0.75rem; background: #fff; box-shadow: 0 1px 2px rgb(0 0 0 / 0.05); outline: 1px solid rgb(3 7 18 / 0.06); transition: outline-color 0.15s; }
        .portal-card:hover { outline-color: rgb(22 101 52); }
        .portal-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; }
        .portal-card-head > .fi-badge { flex-shrink: 0; }
        .portal-card-title { min-width: 0; display: flex; flex-direction: column; gap: 0.25rem; }
        .portal-card-title small { font-size: 0.75rem; color: rgb(107 114 128); }
        .portal-card-title strong { color: rgb(3 7 18); font-weight: 600; }
        .portal-card-progress { display: flex; justify-content: space-between; margin-top: 1rem; font-size: 0.875rem; color: rgb(75 85 99); }
        .portal-card-progress strong { color: rgb(3 7 18); }
        .portal-card-bar { margin-top: 0.25rem; height: 0.5rem; border-radius: 9999px; background: rgb(243 244 246); overflow: hidden; }
        .portal-card-bar div { height: 100%; border-radius: 9999px; background: rgb(22 101 52); }
        .portal-card-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-top: 0.75rem; font-size: 0.75rem; color: rgb(75 85 99); }
    </style>
</x-filament-widgets::widget>
