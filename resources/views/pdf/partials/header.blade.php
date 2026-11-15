{{-- Kop dokumen: logo, identitas perusahaan, dan judul dokumen di kanan. --}}
<table><tr>
    <td class="kop-logo">
        @if ($logoData)
            <img src="{{ $logoData }}" alt="Logo {{ $company?->name }}">
        @endif
    </td>
    <td class="kop-co">
        <div class="kop-co-name">{{ mb_strtoupper($company?->legal_name ?: $company?->name ?: '') }}</div>
        <div class="kop-co-detail">
            {{ $company?->address }}@if ($company?->postal_code), {{ $company->postal_code }}@endif
        </div>
    </td>
    <td class="kop-title">{{ $title }}<br>{{ $number }}</td>
</tr></table>
<hr class="rule">
