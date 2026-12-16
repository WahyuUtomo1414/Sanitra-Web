{{--
    Isi LKH seperti lembar kertas Sanitra: kop, tabel A → 1 → a dengan kolom Kondisi N/K/R dan Status S/B, catatan,
    keterangan singkatan, dan blok Dikerjakan / Diperiksa oleh. Di layar < 768px tabel diganti kartu per grup.
    Data dari BuildDailyReportSheetService. Panel tidak memakai tema Vite sendiri, jadi gaya ditulis di sini.
--}}
@php
    /** @var \App\Models\TransServiceDailyHd $report */
    $conditionClass = ['N' => 'is-normal', 'K' => 'is-kurang', 'R' => 'is-rusak'];
    $verifiedAt = $report->verified_at?->locale('id')->translatedFormat('d M Y H:i');
@endphp

<div class="lkh-sheet">
    <header class="lkh-head">
        <p class="lkh-title">LEMBAR KERJA HARIAN</p>
        <p class="lkh-subtitle">PEMELIHARAAN INSTALASI PENGOLAHAN AIR LIMBAH (IPAL)</p>
        <dl class="lkh-meta">
            <div><dt>Lokasi</dt><dd>{{ $report->contract?->location ?: '-' }}</dd></div>
            <div><dt>Hari / Tanggal</dt><dd>{{ $report->report_date->locale('id')->translatedFormat('l, d F Y') }}</dd></div>
        </dl>
    </header>

    <div class="lkh-chips" aria-label="Ringkasan kondisi">
        <span class="lkh-chip is-normal">{{ $summary['normal'] }} Normal</span>
        <span class="lkh-chip is-kurang">{{ $summary['kurang'] }} Kurang</span>
        <span class="lkh-chip is-rusak">{{ $summary['rusak'] }} Rusak</span>
        @if ($summary['belum'] > 0)
            <span class="lkh-chip is-belum">{{ $summary['belum'] }} Belum dikerjakan</span>
        @endif
        <span class="lkh-chip-total">{{ $summary['total'] }} pekerjaan</span>
    </div>

    @if ($sections === [])
        <p class="lkh-empty">Belum ada pekerjaan yang diisi.</p>
    @else
        {{-- Laptop / tablet: tabel seperti kertas. --}}
        <div class="lkh-table-wrap">
            <table class="lkh-table">
                <thead>
                    <tr>
                        <th rowspan="2" class="lkh-col-no">No.</th>
                        <th rowspan="2">Pekerjaan</th>
                        <th colspan="3">Kondisi</th>
                        <th colspan="2">Status</th>
                        <th rowspan="2" class="lkh-col-remarks">Keterangan</th>
                    </tr>
                    <tr>
                        <th class="lkh-col-mark" title="Normal">N</th>
                        <th class="lkh-col-mark" title="Kurang">K</th>
                        <th class="lkh-col-mark" title="Rusak">R</th>
                        <th class="lkh-col-mark" title="Sudah dikerjakan">S</th>
                        <th class="lkh-col-mark" title="Belum dikerjakan">B</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sections as $section)
                        <tr class="lkh-row-section">
                            <td class="lkh-col-no">{{ $section['code'] }}</td>
                            <td colspan="7">{{ $section['label'] }}</td>
                        </tr>
                        @foreach ($section['groups'] as $group)
                            @if ($group['name'] !== null)
                                <tr class="lkh-row-group">
                                    <td class="lkh-col-no">{{ $group['number'] }}</td>
                                    <td colspan="7">{{ $group['name'] }}</td>
                                </tr>
                            @endif
                            @foreach ($group['rows'] as $row)
                                <tr class="{{ $conditionClass[$row['condition']] ?? '' }}">
                                    <td class="lkh-col-no">{{ $group['name'] === null ? $group['number'] : '' }}</td>
                                    <td class="lkh-task">
                                        @if ($row['letter'])<span class="lkh-letter">{{ $row['letter'] }}.</span>@endif
                                        {{ $row['task'] }}
                                    </td>
                                    @foreach (['N', 'K', 'R'] as $code)
                                        <td class="lkh-col-mark">@if ($row['condition'] === $code)<span class="lkh-check {{ $conditionClass[$code] }}" aria-label="{{ $row['conditionLabel'] }}">✓</span>@endif</td>
                                    @endforeach
                                    @foreach (['S', 'B'] as $code)
                                        <td class="lkh-col-mark">@if ($row['workStatus'] === $code)<span class="lkh-check {{ $code === 'B' ? 'is-belum' : 'is-sudah' }}" aria-label="{{ $row['workStatusLabel'] }}">✓</span>@endif</td>
                                    @endforeach
                                    <td class="lkh-col-remarks">{{ $row['remarks'] ?: '' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- HP: kartu per bagian dan grup. --}}
        <div class="lkh-cards">
            @foreach ($sections as $section)
                <section class="lkh-card-section">
                    <h4>{{ $section['code'] }}. {{ $section['label'] }}</h4>
                    @foreach ($section['groups'] as $group)
                        <div class="lkh-card">
                            @if ($group['name'] !== null)
                                <p class="lkh-card-title">{{ $group['number'] }}. {{ $group['name'] }}</p>
                            @endif
                            <ul>
                                @foreach ($group['rows'] as $row)
                                    <li class="{{ $conditionClass[$row['condition']] ?? '' }}">
                                        <span class="lkh-card-task">
                                            @if ($row['letter'])<span class="lkh-letter">{{ $row['letter'] }}.</span>@endif{{ $row['task'] }}
                                        </span>
                                        <span class="lkh-card-badges">
                                            <span class="lkh-badge {{ $conditionClass[$row['condition']] ?? 'is-empty' }}">{{ $row['conditionLabel'] ?? 'Kondisi belum diisi' }}</span>
                                            @if ($row['workStatus'])
                                                <span class="lkh-badge {{ $row['workStatus'] === 'B' ? 'is-belum' : 'is-sudah' }}">{{ $row['workStatus'] === 'B' ? 'Belum' : 'Sudah' }}</span>
                                            @endif
                                        </span>
                                        @if ($row['remarks'])
                                            <span class="lkh-card-remarks">{{ $row['remarks'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>
    @endif

    <div class="lkh-notes">
        <p class="lkh-notes-label">Catatan</p>
        <p>{{ $report->notes ?: '-' }}</p>
    </div>

    <div class="lkh-foot">
        <dl class="lkh-legend">
            <dt>Keterangan</dt>
            <dd><b>N</b> Normal · <b>K</b> Kurang · <b>R</b> Rusak</dd>
            <dd><b>S</b> Sudah dikerjakan · <b>B</b> Belum dikerjakan</dd>
        </dl>
        <div class="lkh-signs">
            <div class="lkh-sign">
                <span>Dikerjakan oleh,</span>
                <strong>{{ $report->operator?->name ?? '..............................' }}</strong>
                <small>Operator IPAL{{ $report->submitted_at ? ' · dikirim '.$report->submitted_at->locale('id')->translatedFormat('d M Y H:i') : '' }}</small>
            </div>
            <div class="lkh-sign">
                <span>Diperiksa oleh,</span>
                <strong>{{ $verifiedAt ? ($report->verifiedBy?->name ?? '-') : '..............................' }}</strong>
                <small>Supervisor{{ $verifiedAt ? ' · '.$verifiedAt : ' · belum diperiksa' }}</small>
            </div>
        </div>
    </div>
</div>

<style>
    .lkh-sheet { color: rgb(17 24 39); font-size: 0.875rem; }
    .lkh-head { text-align: center; padding-bottom: 1rem; border-bottom: 2px solid rgb(17 24 39); }
    .lkh-title { margin: 0; font-size: 1.125rem; font-weight: 700; letter-spacing: 0.04em; }
    .lkh-subtitle { margin: 0.125rem 0 0; font-size: 0.8125rem; font-weight: 600; color: rgb(55 65 81); }
    .lkh-meta { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.25rem 2rem; margin: 0.875rem 0 0; }
    .lkh-meta > div { display: flex; gap: 0.375rem; }
    .lkh-meta dt { color: rgb(107 114 128); }
    .lkh-meta dt::after { content: ':'; }
    .lkh-meta dd { margin: 0; font-weight: 600; }

    .lkh-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin: 1rem 0; }
    .lkh-chip { padding: 0.125rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
    .lkh-chip.is-normal { background: rgb(220 252 231); color: rgb(22 101 52); }
    .lkh-chip.is-kurang { background: rgb(254 243 199); color: rgb(146 64 14); }
    .lkh-chip.is-rusak { background: rgb(254 226 226); color: rgb(153 27 27); }
    .lkh-chip.is-belum { background: rgb(243 244 246); color: rgb(55 65 81); }
    .lkh-chip-total { margin-left: auto; font-size: 0.75rem; color: rgb(107 114 128); }
    .lkh-empty { color: rgb(107 114 128); }

    .lkh-table-wrap { overflow-x: auto; }
    .lkh-table { width: 100%; border-collapse: collapse; }
    .lkh-table th, .lkh-table td { border: 1px solid rgb(209 213 219); padding: 0.4rem 0.5rem; vertical-align: top; }
    .lkh-table th { background: rgb(243 244 246); font-size: 0.75rem; font-weight: 700; text-align: center; }
    .lkh-col-no { width: 2.75rem; text-align: center; }
    .lkh-col-mark { width: 2.25rem; text-align: center; }
    .lkh-col-remarks { width: 32%; }
    .lkh-row-section td { background: rgb(229 231 235); font-weight: 700; }
    .lkh-row-group td { font-weight: 600; background: rgb(249 250 251); }
    .lkh-task { padding-left: 1.25rem !important; }
    .lkh-letter { display: inline-block; min-width: 1.25rem; color: rgb(107 114 128); }
    .lkh-table tr.is-kurang td { background: rgb(255 251 235); }
    .lkh-table tr.is-rusak td { background: rgb(254 242 242); }
    .lkh-check { font-weight: 700; }
    .lkh-check.is-normal, .lkh-check.is-sudah { color: rgb(22 101 52); }
    .lkh-check.is-kurang { color: rgb(180 83 9); }
    .lkh-check.is-rusak { color: rgb(185 28 28); }
    .lkh-check.is-belum { color: rgb(55 65 81); }

    .lkh-cards { display: none; }
    .lkh-card-section + .lkh-card-section { margin-top: 1.25rem; }
    .lkh-card-section h4 { margin: 0 0 0.5rem; font-size: 0.8125rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: rgb(55 65 81); }
    .lkh-card { border: 1px solid rgb(229 231 235); border-radius: 0.625rem; overflow: hidden; }
    .lkh-card + .lkh-card { margin-top: 0.5rem; }
    .lkh-card-title { margin: 0; padding: 0.5rem 0.75rem; background: rgb(249 250 251); font-weight: 600; border-bottom: 1px solid rgb(229 231 235); }
    .lkh-card ul { margin: 0; padding: 0; list-style: none; }
    .lkh-card li { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.375rem 0.75rem; padding: 0.625rem 0.75rem; }
    .lkh-card li + li { border-top: 1px solid rgb(243 244 246); }
    .lkh-card li.is-kurang { background: rgb(255 251 235); }
    .lkh-card li.is-rusak { background: rgb(254 242 242); }
    .lkh-card-task { flex: 1 1 12rem; min-width: 0; }
    .lkh-card-badges { display: flex; gap: 0.25rem; flex-shrink: 0; }
    .lkh-badge { padding: 0.0625rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
    .lkh-badge.is-normal, .lkh-badge.is-sudah { background: rgb(220 252 231); color: rgb(22 101 52); }
    .lkh-badge.is-kurang { background: rgb(254 243 199); color: rgb(146 64 14); }
    .lkh-badge.is-rusak { background: rgb(254 226 226); color: rgb(153 27 27); }
    .lkh-badge.is-belum, .lkh-badge.is-empty { background: rgb(243 244 246); color: rgb(55 65 81); }
    .lkh-card-remarks { flex-basis: 100%; font-size: 0.8125rem; color: rgb(75 85 99); }

    .lkh-notes { margin-top: 1rem; padding: 0.75rem 1rem; border: 1px solid rgb(229 231 235); border-radius: 0.5rem; }
    .lkh-notes p { margin: 0; }
    .lkh-notes-label { font-weight: 600; margin-bottom: 0.25rem !important; }

    .lkh-foot { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1.25rem; margin-top: 1rem; }
    .lkh-legend { margin: 0; font-size: 0.8125rem; color: rgb(55 65 81); }
    .lkh-legend dt { font-weight: 600; margin-bottom: 0.125rem; }
    .lkh-legend dd { margin: 0; }
    .lkh-signs { display: flex; gap: 2.5rem; }
    .lkh-sign { display: flex; flex-direction: column; align-items: center; min-width: 11rem; text-align: center; }
    .lkh-sign > span { color: rgb(75 85 99); }
    .lkh-sign strong { margin-top: 2rem; padding-top: 0.25rem; border-top: 1px solid rgb(156 163 175); min-width: 100%; }
    .lkh-sign small { color: rgb(107 114 128); font-size: 0.75rem; }

    @media (max-width: 767px) {
        .lkh-table-wrap { display: none; }
        .lkh-cards { display: block; }
        .lkh-meta { flex-direction: column; align-items: center; }
        .lkh-meta > div { flex-direction: column; gap: 0; }
        .lkh-meta dt::after { content: none; }
        .lkh-chip-total { margin-left: 0; flex-basis: 100%; }
        .lkh-foot { flex-direction: column; }
        .lkh-signs { flex-direction: column; gap: 1.25rem; }
        .lkh-sign { align-items: flex-start; text-align: left; }
        .lkh-sign strong { margin-top: 0.25rem; border-top: 0; padding-top: 0; }
    }
</style>
