{{-- Pratinjau Lembar Kerja Harian dari master Daftar Pekerjaan IPAL. Tata letak mengikuti Sheet2 "Lembar Kerja Harian (1).xlsx". --}}
@php
    $letters = range('a', 'z');
    $emptyCells = '<td class="cell-check"></td><td class="cell-check"></td><td class="cell-check"></td><td class="cell-check"></td><td class="cell-check"></td><td class="cell-note"></td>';
@endphp
<x-filament-panels::page>
    <div class="lkh-sheet-wrap">
        <div class="lkh-sheet">
            <div class="lkh-title">
                <div class="lkh-title-main">LEMBAR KERJA HARIAN</div>
                <div class="lkh-title-sub">PEMELIHARAAN INSTALASI PENGOLAHAN AIR LIMBAH (IPAL)</div>
            </div>

            <table class="lkh-meta">
                <tr><td class="meta-label">Lokasi</td><td class="meta-sep">:</td><td class="meta-line"></td></tr>
                <tr><td class="meta-label">Hari / Tanggal</td><td class="meta-sep">:</td><td class="meta-line"></td></tr>
            </table>

            <table class="lkh-table">
                <colgroup>
                    <col style="width: 6%">
                    <col style="width: 44%">
                    <col span="5" style="width: 5%">
                    <col style="width: 25%">
                </colgroup>
                <thead>
                    <tr>
                        <th rowspan="2">No.</th>
                        <th rowspan="2">Pekerjaan</th>
                        <th colspan="3">Kondisi</th>
                        <th colspan="2">Status</th>
                        <th rowspan="2">Keterangan</th>
                    </tr>
                    <tr>
                        <th>N</th><th>K</th><th>R</th><th>S</th><th>B</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->sections() as $section)
                        {{-- Bagian yang isinya satu grup satu baris (C. Analisa Lab) dicentang langsung di baris bagian, seperti Excel. --}}
                        @php($inline = count($section['groups']) === 1 && $section['groups'][0]['single'])
                        <tr class="row-section">
                            <td class="cell-center">{{ $section['code'] }}</td>
                            @if ($inline)
                                <td>{{ $section['groups'][0]['tasks'][0] ?? $section['label'] }}</td>
                                {!! $emptyCells !!}
                            @else
                                <td colspan="7">{{ $section['label'] }}</td>
                            @endif
                        </tr>

                        @forelse ($inline ? [] : $section['groups'] as $group)
                            @if ($group['single'])
                                <tr>
                                    <td class="cell-center">{{ $group['number'] }}</td>
                                    <td>{{ $group['tasks'][0] ?? $group['name'] }}</td>
                                    {!! $emptyCells !!}
                                </tr>
                            @else
                                <tr class="row-group">
                                    <td class="cell-center">{{ $group['number'] }}</td>
                                    <td>{{ $group['name'] }}</td>
                                    <td colspan="6" class="cell-blank"></td>
                                </tr>
                                @foreach ($group['tasks'] as $index => $task)
                                    <tr>
                                        <td></td>
                                        <td class="cell-task"><span class="task-letter">{{ $letters[$index] ?? ($index + 1) }}.</span> {{ $task }}</td>
                                        {!! $emptyCells !!}
                                    </tr>
                                @endforeach
                            @endif
                        @empty
                            @foreach ($inline ? [] : range(1, 3) as $blank)
                                <tr>
                                    <td class="cell-center">{{ $blank }}</td>
                                    <td class="cell-fill"></td>
                                    {!! $emptyCells !!}
                                </tr>
                            @endforeach
                        @endforelse
                    @endforeach
                </tbody>
            </table>

            <div class="lkh-notes">
                <div class="notes-label">Catatan:</div>
                <div class="notes-box"></div>
            </div>

            <div class="lkh-footer">
                <table class="lkh-legend">
                    <tr><td colspan="3" class="legend-title">Keterangan:</td></tr>
                    <tr><td>N</td><td>:</td><td>Normal</td></tr>
                    <tr><td>K</td><td>:</td><td>Kurang</td></tr>
                    <tr><td>R</td><td>:</td><td>Rusak</td></tr>
                    <tr><td>S</td><td>:</td><td>Sudah</td></tr>
                    <tr><td>B</td><td>:</td><td>Belum</td></tr>
                </table>

                <div class="lkh-signs">
                    <div class="sign">
                        <div>Dikerjakan oleh,</div>
                        <div class="sign-space"></div>
                        <div class="sign-line">( ............................ )</div>
                        <div class="sign-role">Operator</div>
                    </div>
                    <div class="sign">
                        <div>Diperiksa oleh,</div>
                        <div class="sign-space"></div>
                        <div class="sign-line">( ............................ )</div>
                        <div class="sign-role">Supervisor</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .lkh-sheet-wrap { overflow-x: auto; }
        .lkh-sheet {
            --lkh-line: #1f2937;
            --lkh-soft: #f3f4f6;
            --lkh-head: #e5e7eb;
            max-width: 900px;
            min-width: 640px;
            margin: 0 auto;
            padding: 2rem 2.25rem;
            background: #fff;
            color: #111827;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px rgb(0 0 0 / 0.08);
            font-family: Calibri, Arial, sans-serif;
            font-size: 0.875rem;
        }
        .dark .lkh-sheet {
            --lkh-line: #9ca3af;
            --lkh-soft: rgb(255 255 255 / 0.05);
            --lkh-head: rgb(255 255 255 / 0.1);
            background: rgb(17 24 39);
            color: #f3f4f6;
            border-color: rgb(255 255 255 / 0.1);
        }
        .lkh-title { text-align: center; margin-bottom: 1.25rem; }
        .lkh-title-main { font-size: 1.25rem; font-weight: 700; letter-spacing: 0.04em; text-decoration: underline; }
        .lkh-title-sub { font-weight: 700; margin-top: 0.25rem; }
        .lkh-meta { margin-bottom: 0.75rem; border-collapse: collapse; }
        .lkh-meta td { padding: 0.2rem 0; }
        .lkh-meta .meta-label { width: 8rem; font-weight: 600; }
        .lkh-meta .meta-sep { width: 1rem; }
        .lkh-meta .meta-line { width: 22rem; border-bottom: 1px dotted var(--lkh-line); }
        .lkh-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .lkh-table th, .lkh-table td { border: 1px solid var(--lkh-line); padding: 0.3rem 0.45rem; vertical-align: middle; }
        .lkh-table thead th { background: var(--lkh-head); font-weight: 700; text-align: center; }
        .lkh-table .row-section td { background: var(--lkh-soft); font-weight: 700; text-transform: uppercase; }
        .lkh-table .row-group td { font-weight: 600; }
        .lkh-table .cell-center { text-align: center; }
        .lkh-table .cell-task { padding-left: 1.25rem; }
        .lkh-table .task-letter { display: inline-block; min-width: 1.1rem; }
        .lkh-table .cell-check, .lkh-table .cell-note, .lkh-table .cell-fill { height: 1.75rem; }
        .lkh-table .cell-blank { background: var(--lkh-soft); }
        .lkh-notes { margin-top: 1rem; }
        .lkh-notes .notes-label { font-weight: 600; margin-bottom: 0.25rem; }
        .lkh-notes .notes-box { height: 4.5rem; border: 1px solid var(--lkh-line); }
        .lkh-footer { display: flex; justify-content: space-between; gap: 2rem; margin-top: 1.25rem; }
        .lkh-legend { border-collapse: collapse; }
        .lkh-legend td { padding: 0.05rem 0.35rem 0.05rem 0; }
        .lkh-legend .legend-title { font-weight: 600; padding-bottom: 0.25rem; }
        .lkh-signs { display: flex; gap: 3rem; }
        .lkh-signs .sign { text-align: center; min-width: 10rem; }
        .lkh-signs .sign-space { height: 4rem; }
        .lkh-signs .sign-role { font-weight: 600; }
    </style>
</x-filament-panels::page>
