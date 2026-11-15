<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kwitansi {{ $payment->code }}</title>
    @include('pdf.partials.styles')
    <style>
        .rc-co-name { color: #111827; font-size: 10pt; font-weight: bold; margin-bottom: 4px; }
        .rc-co-detail { color: #111827; font-size: 9pt; line-height: 1.7; }
        .rc-logo { width: 200px; text-align: right; vertical-align: top; }
        .rc-logo img { max-width: 185px; max-height: 80px; }
        .rc-title { border-top: 1px solid #9ca3af; border-bottom: 1px solid #9ca3af; text-align: center; color: #111827; font-size: 11.5pt; font-weight: bold; padding: 8px 0; margin-top: 6px; }
        .rc-no { text-align: center; color: #374151; margin: 8px 0 14px; }
        .rc-fields td { padding: 7px 4px; color: #374151; }
        .rc-fields td.lbl { width: 30%; padding-left: 36px; }
        .rc-fields td.sep { width: 3%; }
        .rc-amount { width: 88%; margin-top: 34px; }
        .rc-amount td { white-space: nowrap; padding: 14px 10px; border-top: 1px solid #9ca3af; border-bottom: 1px solid #9ca3af; text-align: center; font-size: 10.5pt; font-weight: bold; color: #111827; }
        .rc-amount td.val { background: #d9952b; }
    </style>
</head>
<body>
    @include('pdf.partials.footer', ['label' => 'Receive Payment #'.$payment->code])

    <table><tr>
        <td>
            <div class="rc-co-name">{{ mb_strtoupper($company?->legal_name ?: $company?->name ?: '') }}</div>
            <div class="rc-co-detail">
                {{ $company?->address }}@if ($company?->postal_code), {{ $company->postal_code }}@endif<br>
                @if ($company?->phone)Telp: {{ $company->phone }}<br>@endif
                @if ($company?->email)Email: {{ $company->email }}<br>@endif
                @if ($company?->website)Website: {{ preg_replace('#^https?://#i', '', rtrim($company->website, '/')) }}@endif
            </div>
        </td>
        <td class="rc-logo">
            @if ($logoData)
                <img src="{{ $logoData }}" alt="Logo {{ $company?->name }}">
            @endif
        </td>
    </tr></table>

    <div class="rc-title">KWITANSI</div>
    <div class="rc-no">No. : {{ $payment->code }}</div>

    <table class="rc-fields">
        <tr>
            <td class="lbl">Telah Diterima Dari</td><td class="sep">:</td>
            <td>{{ $invoice?->client?->name }}</td>
        </tr>
        <tr>
            <td class="lbl">Banyaknya Uang</td><td class="sep">:</td>
            <td>{{ $amountInWords }}</td>
        </tr>
        <tr>
            <td class="lbl">Untuk Pembayaran</td><td class="sep">:</td>
            <td>Sales Invoice #{{ $invoice?->code }}</td>
        </tr>
    </table>

    <table style="margin-top: 14px;"><tr>
        <td>
            <table class="rc-amount"><tr>
                <td style="width: 32%;">Jumlah</td>
                <td class="val">Rp. {{ $amount }}</td>
            </tr></table>
        </td>
        <td style="width: 40%;" class="center">
            <div>{{ $payment->transaction_date?->locale('id')->translatedFormat('d F Y') }}</div>
            <div>{{ mb_strtoupper($company?->legal_name ?: $company?->name ?: '') }}</div>
            <div class="sign-space" style="height: 96px;"></div>
            <div class="sign-name">{{ $signerName ?: '( ................................ )' }}</div>
            @if ($signerTitle)
                <div>{{ $signerTitle }}</div>
            @endif
        </td>
    </tr></table>
</body>
</html>
