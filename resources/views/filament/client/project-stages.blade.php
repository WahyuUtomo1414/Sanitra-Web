{{--
    Tahap project di Portal Client, baca saja. Kartu bertumpuk agar nyaman di HP; sub-pekerjaan Konstruksi menjorok.
    Data dari App\Services\Client\BuildClientPortalProjectService::stages().
--}}
@if ($stages === [])
    <p class="portal-muted">Belum ada tahap.</p>
@else
    <div class="portal-stages">
        @foreach ($stages as $stage)
            <div @class(['portal-stage', 'is-sub' => $stage['isSub']])>
                <div class="portal-stage-name">
                    <span class="portal-stage-no">{{ $stage['number'] }}</span>
                    <span>{{ $stage['name'] }}</span>
                </div>
                <div class="portal-stage-meta">
                    <span>Bobot {{ $stage['weight'] }}</span>
                    <span>Rencana selesai {{ $stage['plannedEnd'] ?? '—' }}</span>
                    <span>Selesai {{ $stage['completedAt'] ?? '—' }}</span>
                    <x-filament::badge :color="$stage['statusColor']" size="sm">{{ $stage['statusLabel'] }}</x-filament::badge>
                </div>
            </div>
        @endforeach
    </div>
@endif
<style>
    .portal-muted { font-size: 0.875rem; color: rgb(107 114 128); }
    .portal-stages { display: flex; flex-direction: column; gap: 0.5rem; }
    .portal-stage { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem 1rem; padding: 0.625rem 0.75rem; border-radius: 0.5rem; background: rgb(249 250 251); }
    .portal-stage.is-sub { margin-inline-start: 1.25rem; background: #fff; outline: 1px solid rgb(243 244 246); }
    .portal-stage-name { display: flex; gap: 0.5rem; font-size: 0.875rem; font-weight: 500; color: rgb(3 7 18); }
    .portal-stage-no { min-width: 2rem; color: rgb(107 114 128); }
    .portal-stage-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 0.25rem 0.75rem; font-size: 0.75rem; color: rgb(75 85 99); }
</style>
