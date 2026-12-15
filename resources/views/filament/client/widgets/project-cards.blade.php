{{--
    Beranda Portal Client (App\Filament\Client\Widgets\ClientProjectCards): ringkasan jumlah project lalu kartu per
    project. Panel tidak memakai tema Vite sendiri, jadi gaya ditulis di sini (pola sama dengan gantt.blade.php),
    bukan kelas Tailwind bebas.
--}}
@php
    $projects = $this->projects();
    $summary = $this->summary();
    $percent = fn (float $value): string => \Illuminate\Support\Number::format($value, maxPrecision: 2, locale: 'id').'%';
@endphp

<x-filament-widgets::widget>
    @if ($projects === [])
        <div class="portal-empty">
            <x-filament::icon icon="heroicon-o-folder-open" class="portal-empty-icon" />
            <strong>Belum ada project yang bisa ditampilkan</strong>
            <p>Project Konsultan dan Konstruksi Anda akan muncul di sini. Hubungi Marketing Sanitra bila ada project yang belum muncul.</p>
        </div>
    @else
        <div class="portal-summary">
            <div class="portal-stat">
                <span class="portal-stat-icon is-info"><x-filament::icon icon="heroicon-o-arrow-path" /></span>
                <div><strong>{{ $summary['running'] }}</strong><small>Project berjalan</small></div>
            </div>
            <div class="portal-stat">
                <span class="portal-stat-icon is-success"><x-filament::icon icon="heroicon-o-check-badge" /></span>
                <div><strong>{{ $summary['completed'] }}</strong><small>Project selesai</small></div>
            </div>
            <div class="portal-stat">
                <span class="portal-stat-icon {{ $summary['needsAttention'] > 0 ? 'is-danger' : 'is-muted' }}"><x-filament::icon icon="heroicon-o-exclamation-triangle" /></span>
                <div><strong>{{ $summary['needsAttention'] }}</strong><small>Perlu perhatian</small></div>
            </div>
        </div>

        <h2 class="portal-section-title">Project Anda</h2>

        <div class="portal-cards">
            @foreach ($projects as $project)
                <a href="{{ $project['url'] }}" class="portal-card" data-project-code="{{ $project['code'] }}">
                    <div class="portal-card-body">
                    <div class="portal-card-main">
                    <div class="portal-card-head">
                        <div class="portal-card-title">
                            <small>{{ $project['code'] }} &middot; {{ $project['category'] }}</small>
                            <strong>{{ $project['name'] }}</strong>
                        </div>
                        <x-filament::badge :color="$project['statusColor']">{{ $project['statusLabel'] }}</x-filament::badge>
                    </div>

                    <div class="portal-card-progress">
                        <div class="portal-card-figures">
                            <div>
                                <small>Realisasi</small>
                                <strong class="portal-card-big">{{ $percent($project['progress']) }}</strong>
                            </div>
                            @if ($project['planned'] !== null)
                                <div class="is-right">
                                    <small>Rencana minggu ini</small>
                                    <strong>{{ $percent($project['planned']) }}</strong>
                                </div>
                            @endif
                        </div>
                        <div class="portal-card-bar" role="img" aria-label="Realisasi {{ $percent($project['progress']) }}{{ $project['planned'] !== null ? ', rencana '.$percent($project['planned']) : '' }}">
                            @if ($project['planned'] !== null)
                                <div class="is-planned" style="width: {{ min(100, max(0, $project['planned'])) }}%"></div>
                            @endif
                            <div class="is-actual" style="width: {{ min(100, max(0, $project['progress'])) }}%"></div>
                        </div>
                        @if ($project['scheduleLabel'])
                            <div class="portal-card-schedule">
                                <x-filament::badge :color="$project['scheduleColor']" size="sm">{{ $project['scheduleLabel'] }}</x-filament::badge>
                            </div>
                        @endif
                    </div>

                    </div>

                    <div class="portal-card-side">
                    @if ($project['stagesTotal'] > 0)
                        <div class="portal-card-stage">
                            <x-filament::icon icon="heroicon-o-wrench-screwdriver" class="portal-card-stage-icon" />
                            <div>
                                @if ($project['currentStage'])
                                    <small>{{ $project['currentStageLabel'] }}</small>
                                    <span>{{ $project['currentStage'] }}</span>
                                @else
                                    <small>Tahap pekerjaan</small>
                                @endif
                                <em>{{ $project['stagesDone'] }} dari {{ $project['stagesTotal'] }} tahap selesai</em>
                            </div>
                        </div>
                    @endif

                    <div class="portal-card-foot">
                        <span class="portal-card-dates">
                            <x-filament::icon icon="heroicon-o-calendar-days" />
                            {{ $project['startDate'] ?? '—' }} – {{ $project['endDate'] ?? '—' }}
                        </span>
                        @if ($project['timeLabel'])
                            <span class="portal-card-time is-{{ $project['timeColor'] }}">{{ $project['timeLabel'] }}</span>
                        @endif
                    </div>

                    <span class="portal-card-link">
                        Lihat detail
                        <x-filament::icon icon="heroicon-m-arrow-right" />
                    </span>
                    </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    <style>
        .portal-empty { display: flex; flex-direction: column; align-items: center; gap: 0.5rem; padding: 3rem 1.5rem; border-radius: 0.75rem; background: #fff; outline: 1px dashed rgb(209 213 219); text-align: center; }
        .portal-empty-icon { width: 2.5rem; height: 2.5rem; color: rgb(156 163 175); }
        .portal-empty strong { color: rgb(3 7 18); }
        .portal-empty p { max-width: 28rem; font-size: 0.875rem; color: rgb(75 85 99); }

        .portal-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; }
        .portal-stat { display: flex; align-items: center; gap: 0.75rem; padding: 0.875rem 1rem; border-radius: 0.75rem; background: #fff; box-shadow: 0 1px 2px rgb(0 0 0 / 0.05); outline: 1px solid rgb(3 7 18 / 0.06); min-width: 0; }
        .portal-stat > div { display: flex; flex-direction: column; min-width: 0; }
        .portal-stat strong { font-size: 1.5rem; line-height: 1.2; font-weight: 700; color: rgb(3 7 18); }
        .portal-stat small { font-size: 0.8125rem; color: rgb(75 85 99); }
        .portal-stat-icon { display: inline-flex; flex-shrink: 0; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: 0.625rem; }
        .portal-stat-icon svg { width: 1.375rem; height: 1.375rem; }
        .portal-stat-icon.is-info { background: rgb(219 234 254); color: rgb(29 78 216); }
        .portal-stat-icon.is-success { background: rgb(220 252 231); color: rgb(22 101 52); }
        .portal-stat-icon.is-danger { background: rgb(254 226 226); color: rgb(185 28 28); }
        .portal-stat-icon.is-muted { background: rgb(243 244 246); color: rgb(107 114 128); }
        @media (max-width: 639px) {
            .portal-summary { gap: 0.5rem; }
            .portal-stat { flex-direction: column; align-items: flex-start; gap: 0.5rem; padding: 0.75rem; }
            .portal-stat-icon { width: 2rem; height: 2rem; }
            .portal-stat-icon svg { width: 1.125rem; height: 1.125rem; }
            .portal-stat strong { font-size: 1.25rem; }
            .portal-stat small { font-size: 0.75rem; line-height: 1.2; }
        }

        .portal-section-title { margin: 1.75rem 0 0.75rem; font-size: 1rem; font-weight: 600; color: rgb(3 7 18); }

        .portal-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 26rem), 1fr)); gap: 1rem; }
        .portal-card { container-type: inline-size; display: block; padding: 1.25rem; border-radius: 0.875rem; background: #fff; box-shadow: 0 1px 2px rgb(0 0 0 / 0.05); outline: 1px solid rgb(3 7 18 / 0.06); transition: outline-color 0.15s, box-shadow 0.15s; }
        .portal-card-body, .portal-card-main, .portal-card-side { display: flex; flex-direction: column; gap: 1rem; }
        @container (min-width: 44rem) {
            .portal-card-body { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 1.5rem; align-items: stretch; }
            .portal-card-side { justify-content: space-between; padding-left: 1.5rem; border-left: 1px solid rgb(243 244 246); }
            .portal-card-side .portal-card-foot { border-top: 0; padding-top: 0; flex-direction: column; align-items: flex-start; }
        }
        .portal-card:hover { outline-color: rgb(22 101 52); box-shadow: 0 4px 12px rgb(0 0 0 / 0.06); }
        .portal-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; }
        .portal-card-head > .fi-badge { flex-shrink: 0; }
        .portal-card-title { min-width: 0; display: flex; flex-direction: column; gap: 0.25rem; }
        .portal-card-title small { font-size: 0.75rem; color: rgb(107 114 128); }
        .portal-card-title strong { color: rgb(3 7 18); font-size: 1.0625rem; line-height: 1.35; font-weight: 600; }

        .portal-card-progress { padding: 0.875rem 1rem; border-radius: 0.625rem; background: rgb(249 250 251); }
        .portal-card-figures { display: flex; align-items: flex-end; justify-content: space-between; gap: 0.75rem; }
        .portal-card-figures > div { display: flex; flex-direction: column; }
        .portal-card-figures .is-right { text-align: right; }
        .portal-card-figures small { font-size: 0.75rem; color: rgb(107 114 128); }
        .portal-card-figures strong { font-size: 0.9375rem; color: rgb(55 65 81); }
        .portal-card-figures strong.portal-card-big { font-size: 1.75rem; line-height: 1.15; font-weight: 700; color: rgb(22 101 52); }
        .portal-card-bar { position: relative; margin-top: 0.625rem; height: 0.625rem; border-radius: 9999px; background: rgb(229 231 235); overflow: hidden; }
        .portal-card-bar div { position: absolute; inset: 0 auto 0 0; border-radius: 9999px; }
        .portal-card-bar .is-planned { background: rgb(187 247 208); }
        .portal-card-bar .is-actual { background: rgb(22 101 52); }
        .portal-card-schedule { margin-top: 0.625rem; display: flex; }

        .portal-card-stage { display: flex; align-items: flex-start; gap: 0.625rem; }
        .portal-card-stage-icon { width: 1.25rem; height: 1.25rem; flex-shrink: 0; margin-top: 0.125rem; color: rgb(22 101 52); }
        .portal-card-stage > div { display: flex; flex-direction: column; min-width: 0; }
        .portal-card-stage small { font-size: 0.75rem; color: rgb(107 114 128); }
        .portal-card-stage span { font-size: 0.875rem; font-weight: 500; color: rgb(3 7 18); }
        .portal-card-stage em { font-style: normal; font-size: 0.75rem; color: rgb(75 85 99); }

        .portal-card-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; padding-top: 0.875rem; border-top: 1px solid rgb(243 244 246); font-size: 0.8125rem; color: rgb(75 85 99); }
        .portal-card-dates { display: inline-flex; align-items: center; gap: 0.375rem; }
        .portal-card-dates svg { width: 1rem; height: 1rem; color: rgb(156 163 175); }
        .portal-card-time { font-weight: 500; }
        .portal-card-time.is-warning { color: rgb(180 83 9); }
        .portal-card-time.is-danger { color: rgb(185 28 28); }
        .portal-card-link { display: inline-flex; align-items: center; gap: 0.25rem; margin-top: -0.25rem; font-size: 0.875rem; font-weight: 600; color: rgb(22 101 52); }
        .portal-card-link svg { width: 1rem; height: 1rem; transition: transform 0.15s; }
        .portal-card:hover .portal-card-link svg { transform: translateX(2px); }
    </style>
</x-filament-widgets::widget>
