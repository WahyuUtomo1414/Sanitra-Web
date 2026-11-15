<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->code }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.footer', ['label' => 'Sales Invoice #'.$invoice->code])
    @include('pdf.partials.header', ['title' => 'Faktur', 'number' => $invoice->code])

    <table><tr>
        <td class="party">
            <div class="party-lbl">Alamat Penagihan</div>
            <div class="party-name">{{ $invoice->client?->name }}</div>
            @if ($invoice->client?->address)
                <div class="party-addr">{{ $invoice->client->address }}</div>
            @endif
        </td>
        <td>
            <table class="band"><tr>
                <td>
                    <div class="band-lbl">Tanggal</div>
                    <div class="band-val">{{ $invoice->transaction_date?->format('d/m/Y') }}</div>
                </td>
                <td class="hi">
                    <div class="band-lbl">Mohon Bayar</div>
                    <div class="band-val">Rp. {{ $outstanding }}</div>
                </td>
                <td>
                    <div class="band-lbl">Jatuh Tempo</div>
                    <div class="band-val">{{ $invoice->due_date?->format('d/m/Y') }}</div>
                </td>
            </tr></table>
        </td>
    </tr></table>

    <table class="refs"><tr>
        <td>
            <div class="refs-lbl">No. Sales Order</div>
            <div class="refs-val">{{ $invoice->order?->code ?? '-' }}</div>
        </td>
        <td>
            <div class="refs-lbl">No. Project</div>
            <div class="refs-val">{{ $invoice->project?->code ?? '-' }}</div>
        </td>
        <td>
            <div class="refs-lbl">Nama Project</div>
            <div class="refs-val">{{ $invoice->project?->project_name ?? '-' }}</div>
        </td>
    </tr></table>

    <table class="lines">
        <thead>
            <tr>
                <th>Keterangan</th>
                <th class="center" style="width: 14%;">Termin</th>
                <th class="right" style="width: 22%;">Jumlah (Rp.)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>
                        <div class="line-name">{{ $row['name'] }}</div>
                        @if ($row['note'])
                            <div class="line-note">{{ $row['note'] }}</div>
                        @endif
                    </td>
                    <td class="center">{{ $row['qty'] }}</td>
                    <td class="right nowrap">{{ $row['amount'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="below"><tr>
        <td class="notes">
            * No : {{ $invoice->order?->code ?? '-' }}<br>
            * Pembayaran dapat dilakukan melalui transfer ke rekening Bank berikut ini :
            <div class="dash"></div>
            Nama Bank : {{ mb_strtoupper($invoice->bankAccount?->bank_name ?? '-') }}<br>
            A/N : {{ mb_strtoupper($invoice->bankAccount?->account_name ?? '-') }}<br>
            No. Rekening : {{ $invoice->bankAccount?->account_number ?? '-' }}
            <div class="dash"></div>
            @if ($company?->email)
                * Apabila sudah melakukan pembayaran, mohon konfirmasi ke alamat email berikut : {{ $company->email }}<br>
            @endif
            @if ($invoice->notes)
                <br>{!! nl2br(e($invoice->notes)) !!}<br>
            @endif
            <br>Terima kasih atas kerja samanya.
        </td>
        <td>
            <table class="totals">
                @foreach ($totals as $line)
                    <tr class="{{ $line['strong'] ? 'strong' : '' }}">
                        <td>{{ $line['label'] }}</td>
                        <td class="amt">{{ $line['amount'] }}</td>
                    </tr>
                @endforeach
                <tr class="last">
                    <td>SISA TAGIHAN</td>
                    <td class="amt">{{ $outstanding }}</td>
                </tr>
            </table>
        </td>
    </tr></table>

    @include('pdf.partials.signature')
</body>
</html>
