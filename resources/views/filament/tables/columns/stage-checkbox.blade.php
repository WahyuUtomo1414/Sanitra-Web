{{-- Checkbox realisasi tahap Konstruksi (ConstructionStagesRelationManager). Klik membuka modal lewat aksi kolom. --}}
@php
    $state = $getState();
    $title = match ($state) {
        'empty' => 'Tandai selesai',
        'done' => 'Selesai. Klik untuk membatalkan',
        'done-auto' => 'Selesai otomatis dari sub-pekerjaan',
        'partial' => 'Sebagian sub-pekerjaan selesai',
        'auto-empty' => 'Dihitung otomatis dari sub-pekerjaan',
        'locked' => 'Sudah ditagih, terkunci',
        'frozen' => 'Centang dibekukan',
        default => '',
    };
@endphp
<span @class([
    'sanitra-stage-box',
    'is-done' => in_array($state, ['done', 'done-auto'], true),
    'is-partial' => $state === 'partial',
    'is-auto' => in_array($state, ['done-auto', 'partial', 'auto-empty'], true),
    'is-locked' => $state === 'locked',
    'is-frozen' => $state === 'frozen',
]) title="{{ $title }}" aria-label="{{ $title }}" role="checkbox" aria-checked="{{ in_array($state, ['done', 'done-auto', 'locked'], true) ? 'true' : ($state === 'partial' ? 'mixed' : 'false') }}">
    @if (in_array($state, ['done', 'done-auto', 'locked'], true))
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0L3.3 9.7a1 1 0 1 1 1.4-1.4l3.8 3.79 6.8-6.8a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
    @elseif ($state === 'partial')
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><rect x="4" y="9" width="12" height="2.4" rx="1.2"/></svg>
    @endif
</span>
@if ($state === 'locked')
    <span class="sanitra-stage-box-lock" aria-hidden="true">🔒</span>
@endif
