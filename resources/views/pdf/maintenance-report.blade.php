@php
    use App\Services\ServiceContract\BuildMaintenanceReportService;
    $letters = range('a', 'z');
    $dayCount = $days->count();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pemeliharaan {{ $contract->code }} {{ $monthLabel }}</title>
    @include('pdf.partials.styles')
    <style>
        @page { size: A4 landscape; margin: 12mm 10mm 16mm; }
        .mr { color: #111827; font-size: 8pt; }
        .mr-title { text-align: center; font-size: 11pt; font-weight: bold; margin: 10px 0 0; }
        .mr-subtitle { text-align: center; font-size: 10pt; font-weight: bold; margin: 0 0 10px; }
        .mr-draft { text-align: center; color: #b91c1c; font-weight: bold; margin-bottom: 6px; }
        .mr-meta td { padding: 1px 0; font-size: 8.5pt; }
        .mr-grid { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .mr-grid th, .mr-grid td { border: 0.6px solid #6b7280; padding: 1.5px 2px; }
        .mr-grid th { background: #e5e7eb; font-weight: bold; text-align: center; }
        .mr-grid td.no { width: 20px; text-align: center; }
        .mr-grid td.task { width: 215px; }
        .mr-grid td.day, .mr-grid th.day { width: 15px; text-align: center; font-size: 6.5pt; padding: 1px 0; }
        /* Helvetica tidak punya glyph ✓; DejaVu Sans dibawa dompdf. */
        .mr-grid td.day, .mr-legend { font-family: 'DejaVu Sans', sans-serif; }
        .mr-grid td.off { background: #d1d5db; }
        .mr-grid tr.section td { background: #f3f4f6; font-weight: bold; }
        .mr-grid tr.group td.task { font-weight: bold; }
        .mr-sign { width: 100%; margin-top: 14px; page-break-inside: avoid; }
        .mr-sign td { width: 33%; text-align: center; vertical-align: top; font-size: 8.5pt; }
        .mr-sign-space { height: 52px; }
        .mr-legend { margin-top: 4px; font-size: 7pt; color: #374151; }
        .mr-notes { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 7.5pt; page-break-inside: auto; }
        .mr-notes th, .mr-notes td { border: 0.6px solid #6b7280; padding: 2px 4px; vertical-align: top; }
        .mr-notes th { background: #e5e7eb; text-align: left; }
        .mr-notes-title { margin-top: 10px; font-size: 8pt; font-weight: bold; }
    </style>
</head>
<body>
    @include('pdf.partials.footer', ['label' => 'Laporan Pemeliharaan '.$contract->code.' '.$monthLabel])

    <div class="mr">
        <div class="mr-title">LAPORAN</div>
        <div class="mr-subtitle">PEMELIHARAAN SISTEM INSTALASI PENGOLAHAN AIR LIMBAH (IPAL)</div>
        @if ($isDraft)
            <div class="mr-draft">DRAF — periode belum ditutup</div>
        @endif

        <table class="mr-meta">
            <tr><td style="width: 90px;">Lokasi</td><td>: {{ $contract->location }}</td></tr>
            <tr><td>Pelanggan</td><td>: {{ $client?->name }}</td></tr>
            <tr><td>Kontrak</td><td>: {{ $contract->code }} ({{ $contract->service_type?->label() }}{{ $contract->service_type?->value === 'half' ? ', '.$contract->serviceDaysLabel() : '' }})</td></tr>
        </table>

        <table class="mr-grid">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 20px;">No.</th>
                    <th rowspan="2" style="width: 215px;">Pekerjaan</th>
                    <th colspan="{{ $dayCount }}">Pelaksanaan (Bulan {{ $monthLabel }})</th>
                </tr>
                <tr>
                    @foreach ($days as $day)
                        <th class="day">{{ $day['day'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($sections as $section => $rows)
                    <tr class="section">
                        <td class="no">{{ $section }}</td>
                        <td colspan="{{ $dayCount + 1 }}">{{ BuildMaintenanceReportService::sectionLabel($section) }}</td>
                    </tr>
                    @php $groupNo = 0; @endphp
                    @foreach ($rows->groupBy(fn ($row) => $row['group_sequence'].'|'.$row['group_name']) as $groupRows)
                        @php $group = $groupRows->first(); $groupNo++; @endphp
                        @if ($group['is_single_row'] || $group['group_name'] === null)
                            @foreach ($groupRows as $row)
                                <tr>
                                    <td class="no">{{ $group['group_name'] === null ? '' : $groupNo }}</td>
                                    <td class="task">{{ $row['task_name'] }}</td>
                                    @foreach ($days as $day)
                                        <td class="day {{ $day['isServiceDay'] ? '' : 'off' }}">{{ in_array($day['date'], $row['done'], true) ? '✓' : '' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @else
                            <tr class="group">
                                <td class="no">{{ $groupNo }}</td>
                                <td class="task">{{ $group['group_name'] }}</td>
                                @foreach ($days as $day)
                                    <td class="day {{ $day['isServiceDay'] ? '' : 'off' }}"></td>
                                @endforeach
                            </tr>
                            @foreach ($groupRows->values() as $index => $row)
                                <tr>
                                    <td class="no"></td>
                                    <td class="task">{{ $letters[$index] ?? '-' }}. {{ $row['task_name'] }}</td>
                                    @foreach ($days as $day)
                                        <td class="day {{ $day['isServiceDay'] ? '' : 'off' }}">{{ in_array($day['date'], $row['done'], true) ? '✓' : '' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endif
                    @endforeach
                @endforeach
            </tbody>
        </table>
        <div class="mr-legend">✓ = sudah dikerjakan (LKH terverifikasi). Kolom berarsir = bukan hari layanan.</div>

        @if ($conditionNotes->isNotEmpty())
            <div class="mr-notes-title">Catatan Kondisi Kurang / Rusak</div>
            <table class="mr-notes">
                <thead>
                    <tr>
                        <th style="width: 70px;">Tanggal</th>
                        <th style="width: 260px;">Pekerjaan</th>
                        <th style="width: 50px;">Kondisi</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($conditionNotes as $note)
                        <tr>
                            <td>{{ $note['date'] }}</td>
                            <td>{{ $note['task'] }}</td>
                            <td>{{ $note['condition'] }}</td>
                            <td>{{ $note['remarks'] ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <table class="mr-sign">
            <tr>
                <td>Disiapkan oleh,</td>
                <td>Diperiksa oleh,</td>
                <td>Mengetahui (Pelanggan),</td>
            </tr>
            <tr>
                <td><div class="mr-sign-space"></div></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>( {{ $preparedBy?->name ?? '.................................' }} )<br>Operator IPAL</td>
                <td>( {{ $checkedBy?->name ?? '.................................' }} )<br>Supervisor</td>
                <td>( {{ $customerName ?: '.................................' }} )<br>Jabatan : {{ $customerPosition ?: '.........................' }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
