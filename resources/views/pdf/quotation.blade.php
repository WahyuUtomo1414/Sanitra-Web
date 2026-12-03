<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Penawaran {{ $quotation->code }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.footer', ['label' => 'Sales Quotation #'.$quotation->code])
    @include('pdf.partials.header', ['title' => 'Penawaran', 'number' => $quotation->code])

    <table><tr>
        <td class="party">
            <div class="party-lbl">Kepada Yth.</div>
            <div class="party-name">{{ $quotation->client->name }}</div>
            @if ($quotation->client->address)
                <div class="party-addr">{{ $quotation->client->address }}</div>
            @endif
        </td>
        <td>
            <table class="band"><tr>
                <td>
                    <div class="band-lbl">Tanggal</div>
                    <div class="band-val">{{ $quotation->transaction_date->format('d/m/Y') }}</div>
                </td>
                <td class="hi">
                    <div class="band-lbl">Total Penawaran</div>
                    <div class="band-val">Rp. {{ $grandTotal }}</div>
                </td>
                <td>
                    <div class="band-lbl">Berlaku Sampai</div>
                    <div class="band-val">{{ $quotation->transaction_date->copy()->addDays(30)->format('d/m/Y') }}</div>
                </td>
            </tr></table>
        </td>
    </tr></table>

    <table class="refs"><tr>
        <td>
            <div class="refs-lbl">Jenis Pekerjaan</div>
            <div class="refs-val">{{ $quotation->projectType?->name ?? '-' }}</div>
        </td>
        <td>
            <div class="refs-lbl">Kontak Kami</div>
            <div class="refs-val">{{ $quotation->client->picEmployee?->name ?? '-' }}</div>
        </td>
        <td>
            <div class="refs-lbl">Telepon</div>
            <div class="refs-val">{{ $company?->phone ?? '-' }}</div>
        </td>
    </tr></table>

    <table class="lines">
        <thead>
            <tr>
                <th>Keterangan</th>
                <th class="center" style="width: 13%;">Qty</th>
                <th class="right" style="width: 18%;">Harga (Rp.)</th>
                @if ($hasDiscount)
                    <th class="right" style="width: 15%;">Diskon (Rp.)</th>
                @endif
                <th class="right" style="width: 19%;">Jumlah (Rp.)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quotation->items as $item)
                <tr>
                    <td>
                        <div class="line-name">{{ $item->item->name }}</div>
                        @if ($item->notes)
                            <div class="line-note">{{ $item->notes }}</div>
                        @endif
                    </td>
                    <td class="center nowrap">{{ rtrim(rtrim((string) $item->qty, '0'), '.') }} {{ $item->unit->name }}</td>
                    <td class="right nowrap">{{ $money($item->unit_price) }}</td>
                    @if ($hasDiscount)
                        <td class="right nowrap">{{ (float) $item->discount > 0 ? $money($item->discount) : '-' }}</td>
                    @endif
                    <td class="right nowrap">{{ $money($item->total_price) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="below"><tr>
        <td class="notes">
            * Harga penawaran berlaku 30 (tiga puluh) hari kalender sejak tanggal dokumen ini.<br>
            * Pembayaran dilakukan melalui transfer bank ke rekening resmi perusahaan.<br>
            * Pekerjaan dimulai setelah SPK/PO diterima.<br>
            * Perubahan lingkup pekerjaan diatur dalam addendum tersendiri.
            @if ($quotation->notes)
                <div class="dash"></div>
                {!! nl2br(e($quotation->notes)) !!}
            @endif
        </td>
        <td>
            <table class="totals">
                @if ((float) $quotation->discount_total > 0)
                    <tr>
                        <td>TOTAL DISKON</td>
                        <td class="amt">{{ $money($quotation->discount_total) }}</td>
                    </tr>
                @endif
                @foreach ($totals as $line)
                    <tr class="{{ $line['strong'] ? 'strong' : '' }} {{ $loop->last ? 'last' : '' }}">
                        <td>{{ $line['label'] }}</td>
                        <td class="amt">{{ $line['amount'] }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr></table>

    @if ($terms->isNotEmpty())
        <div class="box-title">Skema Pembayaran</div>
        <table class="plain">
            @foreach ($terms as $term)
                <tr>
                    <td>{{ $term->term_name }}</td>
                    <td class="center" style="width: 12%;">{{ \App\Support\Terms\TermPercentage::format($term->percentage) }}</td>
                    <td style="width: 30%;">
                        {{ (int) $term->progress_threshold === 0 ? 'Saat pekerjaan dimulai' : 'Progress pekerjaan '.$term->progress_threshold.'%' }}
                    </td>
                    <td class="right nowrap" style="width: 22%;">{{ $money($term->amount) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @include('pdf.partials.signature')
</body>
</html>
