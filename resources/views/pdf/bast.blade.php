@php
    /*
     * $blank = form isian manual: kotak Ya/Tidak dan catatan dikosongkan, isian yang belum ada diganti garis titik.
     * Foto butir tidak dicetak.
     */
    $line = '<span class="dots"></span>';
    $value = fn (?string $text): string => filled($text) ? e($text) : $line;
    $companyName = $company?->legal_name ?: $company?->name;
    $upperTitle = mb_strtoupper($title);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>BAST {{ $bast->code }}</title>
    @include('pdf.partials.styles')
    <style>
        .ba { color: #111827; font-size: 10pt; line-height: 1.55; }
        .ba-title { text-align: center; font-size: 12pt; font-weight: bold; letter-spacing: 0.3px; margin: 22px 0 2px; }
        .ba-no { text-align: center; color: #374151; font-size: 9.5pt; margin-bottom: 20px; }
        .ba p { margin: 0 0 12px; text-align: justify; }
        .ba-fields { margin: 2px 0 16px; }
        .ba-fields td { padding: 4px 0; }
        .ba-fields td.lbl { width: 24%; color: #374151; }
        .ba-fields td.sep { width: 3%; }
        .dots { display: inline-block; width: 100%; border-bottom: 1px dotted #6b7280; height: 13px; }
        .dots-short { display: inline-block; width: 150px; border-bottom: 1px dotted #6b7280; height: 13px; }

        .ba-items { width: 100%; border-collapse: collapse; margin: 0 0 6px; font-size: 9.5pt; line-height: 1.4; }
        .ba-items th { background: #7f8ea8; color: #ffffff; font-size: 8.5pt; font-weight: bold; text-transform: uppercase;
            letter-spacing: 0.3px; padding: 7px 6px; border: 1px solid #7f8ea8; text-align: center; }
        .ba-items td { border: 1px solid #cbd5e1; padding: 7px 6px; vertical-align: middle; }
        .ba-items tr.alt td { background: #f8fafc; }
        .ba-items td.no, .ba-items td.chk { text-align: center; }
        .ba-items td.note { color: #374151; }
        .ba-items.blank td { height: 30px; }
        .cb { display: inline-block; width: 12px; height: 12px; border: 1.2px solid #334155; text-align: center;
            font-size: 9pt; font-weight: bold; line-height: 12px; color: #111827; }
        .req { color: #b91c1c; font-weight: bold; }
        .legend { color: #6b7280; font-size: 8pt; margin: 0 0 14px; }

        .ba-sign { margin-top: 8px; page-break-inside: avoid; }
        .ba-sign td { width: 50%; padding-right: 16px; text-align: center; }
        .ba-sign .role { color: #374151; font-size: 9pt; }
        .ba-sign .org { font-weight: bold; }
        .ba-sign-space { height: 78px; }
        .ba-sign .name { font-weight: bold; text-decoration: underline; }
        .ba-sign .pos { color: #374151; font-size: 9pt; }
    </style>
</head>
<body>
    @include('pdf.partials.footer', ['label' => $bast->code ? 'Berita Acara Serah Terima #'.$bast->code : $title])
    @include('pdf.partials.header', ['title' => $blank ? 'FORM BAST' : 'BAST', 'number' => $bast->code ?? ''])

    <div class="ba">
        <div class="ba-title">{{ $upperTitle }}{{ str_contains($upperTitle, 'BAST') ? '' : ' (BAST)' }}</div>
        <div class="ba-no">No. : {!! $bast->code ? e($bast->code) : '<span class="dots-short"></span>' !!}</div>

        <p>
            Pada hari {!! $dayName ? e($dayName) : '<span class="dots-short"></span>' !!},
            tanggal {!! $dateText ? e($dateText) : '<span class="dots-short"></span>' !!} kami,
            {{ $companyName }} telah menyelesaikan pekerjaan sebagai berikut :
        </p>

        <table class="ba-fields">
            <tr>
                <td class="lbl">Pemberi Kerja</td><td class="sep">:</td>
                <td>{!! $value($bast->client?->name) !!}</td>
            </tr>
            <tr>
                <td class="lbl">Nama Pekerjaan</td><td class="sep">:</td>
                <td>{!! $value($bast->work_name) !!}</td>
            </tr>
            @if (! $bast->exists || ($bast->stage && $bast->stage->work_name !== $bast->work_name))
                <tr>
                    <td class="lbl">Tahap Pekerjaan</td><td class="sep">:</td>
                    <td>{!! $value($bast->stage?->work_name) !!}</td>
                </tr>
            @endif
            <tr>
                <td class="lbl">Periode Pekerjaan</td><td class="sep">:</td>
                <td>{!! $value($period) !!}</td>
            </tr>
            <tr>
                <td class="lbl">Laporan Pekerjaan</td><td class="sep">:</td>
                <td>{!! $bast->work_report ? nl2br(e($bast->work_report)) : ($bast->exists ? '-' : $line.'<br>'.$line) !!}</td>
            </tr>
        </table>

        @if ($bast->items->isNotEmpty())
            <p style="margin-bottom: 8px;">Dengan hasil pemeriksaan sebagai berikut :</p>
            <table class="ba-items {{ $blank ? 'blank' : '' }}">
                <thead>
                    <tr>
                        <th style="width: 6%;">No</th>
                        <th>Butir Pemeriksaan</th>
                        <th style="width: 8%;">Ya</th>
                        <th style="width: 8%;">Tidak</th>
                        <th style="width: 30%;">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bast->items as $item)
                        <tr class="{{ $loop->even ? 'alt' : '' }}">
                            <td class="no">{{ $loop->iteration }}</td>
                            <td>
                                {{ $item->question }}
                                @if ($blank && $item->is_required)<span class="req">*</span>@endif
                            </td>
                            <td class="chk"><span class="cb">{{ ! $blank && $item->answer === \App\Enums\BastAnswer::Ya ? 'V' : '' }}</span></td>
                            <td class="chk"><span class="cb">{{ ! $blank && $item->answer === \App\Enums\BastAnswer::Tidak ? 'V' : '' }}</span></td>
                            <td class="note">{{ $blank ? '' : ($item->notes ?: '-') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($blank)
                <div class="legend">Beri tanda V pada kolom Ya atau Tidak. Butir bertanda <span class="req">*</span> wajib diisi.</div>
            @else
                <div style="height: 10px;"></div>
            @endif
        @endif

        <p>Demikian Berita Acara Serah Terima ini dibuat, atas kerjasamanya kami ucapkan terima kasih.</p>

        <div>{!! $bast->place ? e($bast->place) : '<span class="dots-short"></span>' !!}, {!! $dateText ? e($dateText) : '<span class="dots-short"></span>' !!}</div>
        <div style="margin-bottom: 4px;">Dibuat Oleh,</div>

        <table class="ba-sign">
            <tr>
                <td class="role">Pihak Yang Menyerahkan Pekerjaan</td>
                <td class="role">Pihak Yang Menerima Pekerjaan</td>
            </tr>
            <tr>
                <td class="org">{{ $companyName }}</td>
                <td class="org">{!! $value($bast->client?->name) !!}</td>
            </tr>
            <tr>
                <td><div class="ba-sign-space"></div></td>
                <td></td>
            </tr>
            <tr>
                <td>
                    <div class="name">{!! $bast->handoverBy?->name ? e($bast->handoverBy->name) : '<span class="dots-short"></span>' !!}</div>
                    <div class="pos">{{ $bast->handoverBy?->position }}</div>
                </td>
                <td>
                    <div class="name">{!! $bast->receiver_name ? e($bast->receiver_name) : '<span class="dots-short"></span>' !!}</div>
                    <div class="pos">{{ $bast->receiver_position }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
