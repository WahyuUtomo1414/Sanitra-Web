{{-- BAST bertanda tangan (Signed) di Portal Client. Data dari BuildClientPortalProjectService::signedBasts(). --}}
@if ($basts === [])
    <p class="portal-muted">Belum ada dokumen.</p>
@else
    <div class="portal-docs">
        @foreach ($basts as $bast)
            <div class="portal-doc">
                <div>
                    <strong>{{ $bast['title'] }}</strong>
                    <small>{{ $bast['code'] }} &middot; {{ $bast['kind'] }} &middot; {{ $bast['date'] ?? '—' }}</small>
                </div>
                @if ($bast['url'])
                    <x-filament::button tag="a" :href="$bast['url']" icon="heroicon-o-arrow-down-tray" size="sm" color="gray">Unduh</x-filament::button>
                @else
                    <small>File belum tersedia</small>
                @endif
            </div>
        @endforeach
    </div>
@endif
<style>
    .portal-muted { font-size: 0.875rem; color: rgb(107 114 128); }
    .portal-docs { display: flex; flex-direction: column; gap: 0.5rem; }
    .portal-doc { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.625rem 0.75rem; border-radius: 0.5rem; background: rgb(249 250 251); }
    .portal-doc > div { display: flex; flex-direction: column; gap: 0.125rem; }
    .portal-doc strong { font-size: 0.875rem; color: rgb(3 7 18); }
    .portal-doc small { font-size: 0.75rem; color: rgb(107 114 128); }
</style>
