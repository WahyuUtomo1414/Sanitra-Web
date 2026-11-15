{{-- Blok tanda tangan perusahaan di kanan bawah. --}}
<table class="sign"><tr>
    <td class="gap"></td>
    <td class="sig">
        <div>{{ $place ?? 'Hormat kami,' }}</div>
        <div>{{ mb_strtoupper($company?->legal_name ?: $company?->name ?: '') }}</div>
        <div class="sign-space"></div>
        <div class="sign-name">{{ $signerName ?: '( ................................ )' }}</div>
        @if ($signerTitle)
            <div>{{ $signerTitle }}</div>
        @endif
    </td>
</tr></table>
