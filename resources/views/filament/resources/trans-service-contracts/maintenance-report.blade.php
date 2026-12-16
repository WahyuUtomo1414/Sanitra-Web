{{--
    Laporan Pemeliharaan di layar: isi sama dengan PDF (resources/views/pdf/maintenance-report.blade.php), data dari
    BuildMaintenanceReportService::execute(). Tabel tanggal bisa digeser ke samping dengan kolom pekerjaan tetap di kiri.
--}}
@php
    use App\Services\ServiceContract\BuildMaintenanceReportService;

    $letters = range('a', 'z');
    $days = $report['days'];
    $contract = $report['contract'];
    $notes = $report['conditionNotes'];
    $doneDates = $report['sections']->flatten(1)->pluck('done')->flatten()->unique();
    $serviceDayCount = $days->where('isServiceDay', true)->count();
    $kurangCount = $notes->where('condition', 'Kurang')->count();
    $rusakCount = $notes->where('condition', 'Rusak')->count();
@endphp

<div class="mr-sheet">
    <header class="mr-head">
        <p class="mr-title">LAPORAN</p>
        <p class="mr-subtitle">PEMELIHARAAN SISTEM INSTALASI PENGOLAHAN AIR LIMBAH (IPAL)</p>
        @if ($report['isDraft'])
            <p class="mr-draft">DRAF · periode belum ditutup</p>
        @endif
        <dl class="mr-meta">
            <div><dt>Lokasi</dt><dd>{{ $contract->location ?: '-' }}</dd></div>
            <div><dt>Pelanggan</dt><dd>{{ $report['client']?->name ?? '-' }}</dd></div>
            <div><dt>Kontrak</dt><dd>{{ $contract->code }} ({{ $contract->service_type?->label() }}{{ $contract->service_type?->value === 'half' ? ', '.$contract->serviceDaysLabel() : '' }})</dd></div>
            <div><dt>Bulan</dt><dd>{{ $report['monthLabel'] }}</dd></div>
        </dl>
    </header>

    <div class="mr-stats">
        <div><strong>{{ $doneDates->count() }}<small> / {{ $serviceDayCount }}</small></strong><span>Hari dikerjakan</span></div>
        <div class="{{ $kurangCount > 0 ? 'is-kurang' : '' }}"><strong>{{ $kurangCount }}</strong><span>Kondisi Kurang</span></div>
        <div class="{{ $rusakCount > 0 ? 'is-rusak' : '' }}"><strong>{{ $rusakCount }}</strong><span>Kondisi Rusak</span></div>
    </div>

    <p class="mr-scroll-hint">Geser tabel ke samping untuk melihat semua tanggal.</p>
    <div class="mr-grid-wrap">
        <table class="mr-grid">
            <thead>
                <tr>
                    <th rowspan="2" class="mr-sticky mr-col-no">No.</th>
                    <th rowspan="2" class="mr-sticky mr-col-task">Pekerjaan</th>
                    <th colspan="{{ $days->count() }}">Pelaksanaan (Bulan {{ $report['monthLabel'] }})</th>
                </tr>
                <tr>
                    @foreach ($days as $day)
                        <th class="mr-day {{ $day['isServiceDay'] ? '' : 'is-off' }}">{{ $day['day'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($report['sections'] as $section => $rows)
                    <tr class="mr-row-section">
                        <td class="mr-sticky mr-col-no">{{ $section }}</td>
                        <td class="mr-sticky mr-col-task">{{ BuildMaintenanceReportService::sectionLabel($section) }}</td>
                        <td colspan="{{ $days->count() }}"></td>
                    </tr>
                    @php $groupNo = 0; @endphp
                    @foreach ($rows->groupBy(fn ($row) => $row['group_sequence'].'|'.$row['group_name']) as $groupRows)
                        @php $group = $groupRows->first(); $groupNo++; $isFlat = $group['is_single_row'] || $group['group_name'] === null; @endphp
                        @unless ($isFlat)
                            <tr class="mr-row-group">
                                <td class="mr-sticky mr-col-no">{{ $groupNo }}</td>
                                <td class="mr-sticky mr-col-task">{{ $group['group_name'] }}</td>
                                @foreach ($days as $day)
                                    <td class="mr-day {{ $day['isServiceDay'] ? '' : 'is-off' }}"></td>
                                @endforeach
                            </tr>
                        @endunless
                        @foreach ($groupRows->values() as $index => $row)
                            <tr>
                                <td class="mr-sticky mr-col-no">{{ $isFlat && $group['group_name'] !== null ? $groupNo : '' }}</td>
                                <td class="mr-sticky mr-col-task">
                                    @unless ($isFlat)<span class="mr-letter">{{ $letters[$index] ?? '-' }}.</span>@endunless{{ $row['task_name'] }}
                                </td>
                                @foreach ($days as $day)
                                    <td class="mr-day {{ $day['isServiceDay'] ? '' : 'is-off' }}">@if (in_array($day['date'], $row['done'], true))<span class="mr-check" aria-label="Dikerjakan {{ $day['day'] }}">✓</span>@endif</td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mr-legend">✓ = sudah dikerjakan (LKH terverifikasi). Kolom berarsir = bukan hari layanan.</p>

    <section class="mr-notes">
        <h4>Catatan Kondisi Kurang / Rusak</h4>
        @if ($notes->isEmpty())
            <p class="mr-empty">Tidak ada kondisi Kurang atau Rusak di LKH terverifikasi bulan ini.</p>
        @else
            <ul>
                @foreach ($notes as $note)
                    <li class="{{ $note['condition'] === 'Rusak' ? 'is-rusak' : 'is-kurang' }}">
                        <span class="mr-note-date">{{ $note['date'] }}</span>
                        <span class="mr-note-task">{{ $note['task'] }}</span>
                        <span class="mr-badge">{{ $note['condition'] }}</span>
                        <span class="mr-note-remarks">{{ $note['remarks'] ?: '-' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <div class="mr-signs">
        <div><span>Disiapkan oleh,</span><strong>{{ $report['preparedBy']?->name ?? '..............................' }}</strong><small>Operator IPAL</small></div>
        <div><span>Diperiksa oleh,</span><strong>{{ $report['checkedBy']?->name ?? '..............................' }}</strong><small>Supervisor</small></div>
        <div><span>Mengetahui (Pelanggan),</span><strong>{{ $report['customerName'] ?: '..............................' }}</strong><small>Jabatan: {{ $report['customerPosition'] ?: '-' }}</small></div>
    </div>
</div>

<style>
    .mr-sheet { color: rgb(17 24 39); font-size: 0.875rem; background: white; border: 1px solid rgb(229 231 235); border-radius: 0.75rem; padding: 1.5rem; }
    .mr-head { text-align: center; padding-bottom: 1rem; border-bottom: 2px solid rgb(17 24 39); }
    .mr-title { margin: 0; font-size: 1.125rem; font-weight: 700; letter-spacing: 0.06em; }
    .mr-subtitle { margin: 0.125rem 0 0; font-size: 0.8125rem; font-weight: 600; color: rgb(55 65 81); }
    .mr-draft { display: inline-block; margin: 0.5rem 0 0; padding: 0.125rem 0.625rem; border-radius: 9999px; background: rgb(254 226 226); color: rgb(153 27 27); font-size: 0.75rem; font-weight: 700; }
    .mr-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 0.25rem 1.5rem; margin: 0.875rem 0 0; text-align: left; }
    .mr-meta > div { display: flex; gap: 0.375rem; }
    .mr-meta dt { color: rgb(107 114 128); min-width: 4.75rem; }
    .mr-meta dt::after { content: ':'; }
    .mr-meta dd { margin: 0; font-weight: 600; }

    .mr-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; margin: 1rem 0; }
    .mr-stats > div { padding: 0.625rem 0.875rem; border: 1px solid rgb(229 231 235); border-radius: 0.625rem; }
    .mr-stats strong { display: block; font-size: 1.375rem; line-height: 1.2; }
    .mr-stats small { font-size: 0.8125rem; font-weight: 500; color: rgb(107 114 128); }
    .mr-stats span { font-size: 0.75rem; color: rgb(107 114 128); }
    .mr-stats .is-kurang { background: rgb(255 251 235); border-color: rgb(253 230 138); }
    .mr-stats .is-rusak { background: rgb(254 242 242); border-color: rgb(254 202 202); }

    .mr-scroll-hint { display: none; margin: 0 0 0.375rem; font-size: 0.75rem; color: rgb(107 114 128); }
    .mr-grid-wrap { overflow-x: auto; border: 1px solid rgb(209 213 219); border-radius: 0.5rem; }
    .mr-grid { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 0.8125rem; }
    .mr-grid th, .mr-grid td { border-right: 1px solid rgb(229 231 235); border-bottom: 1px solid rgb(229 231 235); padding: 0.3rem 0.4rem; background: white; }
    .mr-grid th { background: rgb(243 244 246); font-size: 0.75rem; font-weight: 700; text-align: center; }
    .mr-sticky { position: sticky; z-index: 1; }
    .mr-col-no { left: 0; width: 2.5rem; min-width: 2.5rem; text-align: center; }
    .mr-col-task { left: 2.5rem; min-width: 13rem; max-width: 16rem; box-shadow: 1px 0 0 rgb(209 213 219); }
    .mr-day { min-width: 1.5rem; text-align: center; padding: 0.3rem 0 !important; }
    .mr-grid td.is-off, .mr-grid th.is-off { background: rgb(229 231 235); }
    .mr-row-section td { background: rgb(229 231 235) !important; font-weight: 700; }
    .mr-row-group td.mr-sticky { font-weight: 600; background: rgb(249 250 251); }
    .mr-letter { display: inline-block; min-width: 1.25rem; padding-left: 0.5rem; margin-right: 0.25rem; color: rgb(107 114 128); }
    .mr-check { color: rgb(22 101 52); font-weight: 700; }
    .mr-legend { margin: 0.375rem 0 0; font-size: 0.75rem; color: rgb(75 85 99); }

    .mr-notes { margin-top: 1.25rem; }
    .mr-notes h4 { margin: 0 0 0.5rem; font-size: 0.875rem; font-weight: 700; }
    .mr-notes ul { margin: 0; padding: 0; list-style: none; border: 1px solid rgb(229 231 235); border-radius: 0.5rem; overflow: hidden; }
    .mr-notes li { display: grid; grid-template-columns: 7rem minmax(0, 1.2fr) 4.5rem minmax(0, 2fr); gap: 0.75rem; align-items: start; padding: 0.5rem 0.75rem; }
    .mr-notes li + li { border-top: 1px solid rgb(243 244 246); }
    .mr-notes li.is-kurang { background: rgb(255 251 235); }
    .mr-notes li.is-rusak { background: rgb(254 242 242); }
    .mr-note-date { color: rgb(75 85 99); }
    .mr-badge { justify-self: start; padding: 0.0625rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: rgb(254 243 199); color: rgb(146 64 14); }
    .is-rusak .mr-badge { background: rgb(254 226 226); color: rgb(153 27 27); }
    .mr-empty { margin: 0; color: rgb(107 114 128); }

    .mr-signs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.5rem; margin-top: 1.5rem; text-align: center; }
    .mr-signs > div { display: flex; flex-direction: column; align-items: center; }
    .mr-signs span { color: rgb(75 85 99); }
    .mr-signs strong { margin-top: 2.5rem; padding-top: 0.25rem; border-top: 1px solid rgb(156 163 175); min-width: 70%; }
    .mr-signs small { color: rgb(107 114 128); font-size: 0.75rem; }

    @media (max-width: 767px) {
        .mr-sheet { padding: 1rem; }
        .mr-scroll-hint { display: block; }
        .mr-stats { gap: 0.5rem; }
        .mr-stats > div { padding: 0.5rem 0.625rem; }
        .mr-stats strong { font-size: 1.125rem; }
        .mr-col-no { width: 2rem; min-width: 2rem; }
        .mr-col-task { left: 2rem; min-width: 9.5rem; max-width: 9.5rem; white-space: normal; }
        .mr-notes li { grid-template-columns: 1fr auto; gap: 0.25rem 0.5rem; }
        .mr-note-date { font-size: 0.75rem; }
        .mr-note-task { grid-column: 1; grid-row: 2; font-weight: 600; }
        .mr-badge { grid-column: 2; grid-row: 1 / span 2; align-self: center; }
        .mr-note-remarks { grid-column: 1 / -1; font-size: 0.8125rem; color: rgb(75 85 99); }
        .mr-signs { grid-template-columns: 1fr; gap: 1rem; text-align: left; }
        .mr-signs > div { align-items: flex-start; }
        .mr-signs strong { margin-top: 0.25rem; border-top: 0; padding-top: 0; }
    }
</style>
