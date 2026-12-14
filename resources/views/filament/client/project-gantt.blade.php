{{-- Gantt Portal Client: view Gantt internal dalam mode baca (tanpa $editableDates), data tanpa penanda kendala. --}}
@if ($gantt === null)
    <p class="portal-muted">Jadwal belum tersedia. Jadwal tampil setelah planning project difinalisasi tim Sanitra.</p>
    <style>.portal-muted { font-size: 0.875rem; color: rgb(107 114 128); }</style>
@else
    <div class="portal-gantt-scroll">
        @include('filament.resources.trans-project-hds.gantt', ['gantt' => $gantt, 'hideIssues' => true])
    </div>
    <style>.portal-gantt-scroll { max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }</style>
@endif
