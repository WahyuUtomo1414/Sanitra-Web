{{--
    Gantt tahap Konstruksi (paket 05, dirombak paket 08). Data dari App\Services\Project\BuildStageGanttService.
    $showDates: mode halaman Planning (baris lebih besar, footer ringkasan, bar ringkasan tahap induk).
    $editableDates: planning Draft yang boleh dikelola: seret bar, tarik ujung kiri/kanan, isi baris kosong, menu ⋯.
    $deletableIds: baris yang boleh dihapus dari menu ⋯ (null = semua).
    $withActionModals: render wadah modal aksi Filament. Halaman ber-tabel hanya merender wadah itu di dalam tabel,
    sehingga saat tampilan Gantt aktif (tabel tidak dirender) modal menu ⋯ dan header butuh wadah ini.
    Di detail project dipakai tanpa parameter tambahan (mode baca, bar Realisasi).
    $hideIssues: Portal Client, legenda kendala tidak ditampilkan (kendala adalah catatan internal).
--}}
@php
    $gantt ??= null;
    $showDates ??= false;
    $editableDates ??= false;
    $deletableIds ??= null;
    $withActionModals ??= false;
    $hideIssues ??= false;
    $weightLabel = fn (float $weight): string => \Illuminate\Support\Number::format($weight, maxPrecision: 2, locale: 'id').'%';
    $dateLabel = fn (?string $date, string $format = 'd M Y'): string => $date ? \Illuminate\Support\Carbon::parse($date)->translatedFormat($format) : '—';
@endphp

@if ($withActionModals)
    <x-filament-actions::modals />
@endif

@if ($gantt === null || $gantt['rows'] === [])
    <p class="text-sm text-gray-500">Belum ada tahap.</p>
@else
    @php
        $rows = collect($gantt['rows']);
        $hasActual = $rows->contains(fn ($row) => $row['actual'] !== null);
        $leafRows = $rows->reject(fn ($row) => $row['isParent']);
        $unscheduled = $leafRows->filter(fn ($row) => $row['plan'] === null)->count();
        $dated = $rows->filter(fn ($row) => $row['start'] !== null);
        $weekends = collect($gantt['dayLabels'])->keys()->filter(fn ($index) => $gantt['dayLabels'][$index]['isWeekend'])->values();
    @endphp
    <div
        @class(['sanitra-gantt', 'is-planning' => $showDates, 'is-editable' => $editableDates])
        x-data="{
            scale: 'day',
            collapsed: {},
            selected: null,
            tip: null,
            showTip(event, data) { this.tip = data; this.moveTip(event) },
            moveTip(event) {
                if (! this.tip) { return }
                const box = this.$root.getBoundingClientRect();
                const x = event.clientX - box.left + 14;
                this.tip = { ...this.tip, x: Math.min(x, box.width - 300), y: event.clientY - box.top + 16 };
            },
            dayWidth() { return { day: 34, week: 12, month: 5 }[this.scale] },
            toggle(id) { this.collapsed[id] = ! this.collapsed[id] },
            select(id) { this.selected = this.selected === id ? null : id },
            toToday() {
                const today = this.$refs.today;
                if (today) { this.$refs.scroller.scrollLeft = Math.max(0, today.offsetLeft - 320); }
            },
        }"
        x-init="$nextTick(() => toToday())"
        {{-- --gantt-days ikut binding: :style Alpine menimpa atribut style statis. --}}
        :style="`--gantt-day: ${dayWidth()}px; --gantt-days: {{ $gantt['days'] }}`"
        :class="`is-scale-${scale}`"
        style="--gantt-day: 34px; --gantt-days: {{ $gantt['days'] }}"
    >
        <div class="sanitra-gantt-toolbar">
            <span class="sanitra-gantt-legend">
                <span><i class="is-plan"></i> Rencana</span>
                @if ($rows->contains(fn ($row) => $row['isParent']))
                    <span><i class="is-parent"></i> Tahap induk</span>
                @endif
                @if ($hasActual)
                    <span><i class="is-actual"></i> Realisasi</span>
                    <span><i class="is-running"></i> Berjalan</span>
                @endif
                @if ($editableDates && $unscheduled > 0)
                    <span><i class="is-empty"></i> Belum dijadwalkan</span>
                @endif
                @unless ($hideIssues)
                    <span><i class="is-issue"></i> Kendala terbuka</span>
                @endunless
            </span>
            <div class="sanitra-gantt-scale" role="group" aria-label="Skala">
                @foreach (['day' => 'Hari', 'week' => 'Minggu', 'month' => 'Bulan'] as $value => $label)
                    <button type="button" x-on:click="scale = '{{ $value }}'" :class="{ 'is-active': scale === '{{ $value }}' }">{{ $label }}</button>
                @endforeach
            </div>
            @if ($gantt['todayIndex'] !== null)
                <button type="button" class="sanitra-gantt-button" x-on:click="toToday()">Hari ini</button>
            @endif
        </div>

        <div class="sanitra-gantt-scroll" x-ref="scroller">
            <div class="sanitra-gantt-grid">
                {{-- Judul: bulan, minggu, tanggal --}}
                <div class="sanitra-gantt-head">
                    <div class="sanitra-gantt-left">
                        <span class="c-no">No</span><span class="c-name">Tahap</span><span class="c-weight">Bobot</span>
                        @if ($editableDates)
                            <span class="c-menu"></span>
                        @endif
                    </div>
                    <div class="sanitra-gantt-track is-head">
                        <div class="sanitra-gantt-band is-months">
                            @foreach ($gantt['months'] as $month)
                                <span style="width: calc({{ $month['span'] }} * var(--gantt-day))">{{ $month['label'] }}</span>
                            @endforeach
                        </div>
                        <div class="sanitra-gantt-band">
                            @foreach ($gantt['weeks'] as $week)
                                <span style="width: calc({{ $week['span'] }} * var(--gantt-day))">{{ $week['label'] }}</span>
                            @endforeach
                        </div>
                        <div class="sanitra-gantt-band is-days" x-show="scale === 'day'">
                            @foreach ($gantt['dayLabels'] as $index => $day)
                                <span @class(['is-weekend' => $day['isWeekend'], 'is-today' => $index === $gantt['todayIndex']])><small>{{ $day['weekday'] }}</small>{{ $day['day'] }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Latar hari Sabtu/Minggu dan garis minggu/bulan sepanjang tabel (garis hari lewat latar setiap baris). --}}
                @php
                    $weekLines = [];
                    $monthLines = [];
                    $position = 0;
                    foreach ($gantt['weeks'] as $week) {
                        $position += $week['span'];
                        $weekLines[] = $position;
                    }
                    $position = 0;
                    foreach ($gantt['months'] as $month) {
                        $position += $month['span'];
                        $monthLines[] = $position;
                    }
                @endphp
                <div class="sanitra-gantt-lines" aria-hidden="true">
                    @foreach ($weekends as $index)
                        <b class="is-weekend" style="left: calc(var(--gantt-left) + {{ $index }} * var(--gantt-day))"></b>
                    @endforeach
                    @foreach ($weekLines as $line)
                        <i class="is-week" style="left: calc(var(--gantt-left) + {{ $line }} * var(--gantt-day) - 1px)"></i>
                    @endforeach
                    @foreach ($monthLines as $line)
                        <i class="is-month" style="left: calc(var(--gantt-left) + {{ $line }} * var(--gantt-day) - 1px)"></i>
                    @endforeach
                    @if ($gantt['todayIndex'] !== null)
                        <i class="is-today" x-ref="today" style="left: calc(var(--gantt-left) + {{ $gantt['todayIndex'] }} * var(--gantt-day) + var(--gantt-day) / 2 - 1px)"></i>
                    @endif
                </div>

                {{-- Baris tahap --}}
                @foreach ($gantt['rows'] as $row)
                    @php
                        $isLeafEditable = $editableDates && ! $row['isParent'];
                        $isDrawable = $isLeafEditable && $row['plan'] === null;
                        $isReorderable = $editableDates && $row['isSub'];
                        $canDelete = $deletableIds === null || in_array($row['id'], $deletableIds, true);
                        $tip = [
                            'title' => $row['number'].' '.$row['name'],
                            'lines' => array_values(array_filter([
                                $row['start'] ? 'Rencana: '.$dateLabel($row['start']).' – '.$dateLabel($row['end']).' ('.$row['duration'].' hari)' : 'Rencana: belum dijadwalkan',
                                'Bobot: '.$weightLabel($row['weight']).($row['isSub'] ? ' (dari bobot tahap)' : ''),
                                match (true) {
                                    $row['actualDone'] => 'Selesai: '.$dateLabel($row['checkedAt']),
                                    $row['actual'] !== null => 'Sedang berjalan, belum dicentang',
                                    default => null,
                                },
                                $row['hasIssue'] ? '⚠ Ada kendala terbuka' : ($row['issueInChild'] ? '⚠ Sub-pekerjaan terkendala' : null),
                            ])),
                            'points' => $row['points'],
                        ];
                    @endphp
                    <div
                        @class(['sanitra-gantt-row', 'is-sub' => $row['isSub'], 'is-parent' => $row['isParent']])
                        :class="{ 'is-selected': selected === {{ $row['id'] }} }"
                        @if ($row['isSub']) x-show="! collapsed[{{ $row['parentId'] }}]" @endif
                        @if ($editableDates) x-data="{ menu: false }" :style="menu ? 'z-index: 30' : ''" @endif
                        wire:key="gantt-row-{{ $row['id'] }}"
                        data-stage="{{ $row['number'] }}"
                        data-id="{{ $row['id'] }}"
                        @if ($isReorderable) data-parent="{{ $row['parentId'] }}" @endif
                    >
                        <div class="sanitra-gantt-left">
                            <span class="c-no" x-on:click="select({{ $row['id'] }})">{{ $row['number'] }}</span>
                            <span
                                class="c-name"
                                title="{{ $row['name'] }}"
                                @if ($isReorderable) x-on:pointerdown="ganttReorder($event, $wire, true)" @endif
                            >
                                @if ($isReorderable)
                                    <span class="sanitra-gantt-grip" title="Seret untuk memindah urutan" aria-hidden="true">⋮⋮</span>
                                @endif
                                @if ($row['isParent'])
                                    <button type="button" class="sanitra-gantt-fold" x-on:click="toggle({{ $row['id'] }})" :aria-expanded="! collapsed[{{ $row['id'] }}]" aria-label="Lipat {{ $row['name'] }}">
                                        <span x-text="collapsed[{{ $row['id'] }}] ? '▸' : '▾'">▾</span>
                                    </button>
                                @endif
                                <button type="button" class="sanitra-gantt-name" x-on:click="select({{ $row['id'] }})">{{ $row['name'] }}</button>
                                @if ($row['hasIssue'] || $row['issueInChild'])
                                    <span class="sanitra-gantt-issue-dot" title="{{ $row['hasIssue'] ? 'Kendala terbuka' : 'Ada sub-pekerjaan dengan kendala terbuka' }}">!</span>
                                @endif
                            </span>
                            <span class="c-weight">{{ $weightLabel($row['weight']) }}</span>
                            @if ($editableDates)
                                <span class="c-menu" x-on:click.outside="menu = false" x-on:keydown.escape.window="menu = false">
                                    <button type="button" class="sanitra-gantt-dots" x-on:click="menu = ! menu" :aria-expanded="menu" aria-label="Aksi {{ $row['name'] }}">
                                        <x-filament::icon icon="heroicon-m-ellipsis-horizontal" class="h-5 w-5" />
                                    </button>
                                    <span class="sanitra-gantt-menu" x-show="menu" x-cloak x-transition.opacity.duration.100ms role="menu">
                                        @unless ($row['isSub'])
                                            <button type="button" role="menuitem" x-on:click="menu = false; $wire.mountAction('ganttAddSubStage', { stage: {{ $row['id'] }} })">
                                                <x-filament::icon icon="heroicon-m-plus" class="h-4 w-4" /> Tambah sub-pekerjaan
                                            </button>
                                        @endunless
                                        <button type="button" role="menuitem" x-on:click="menu = false; $wire.mountAction('ganttEditStage', { stage: {{ $row['id'] }} })">
                                            <x-filament::icon icon="heroicon-m-pencil-square" class="h-4 w-4" /> {{ $row['isSub'] ? 'Ubah sub-pekerjaan' : 'Ubah tahap' }}
                                        </button>
                                        @if ($canDelete)
                                            <hr>
                                            <button type="button" role="menuitem" class="is-danger" x-on:click="menu = false; $wire.mountAction('ganttDeleteStage', { stage: {{ $row['id'] }} })">
                                                <x-filament::icon icon="heroicon-m-trash" class="h-4 w-4" /> Hapus
                                            </button>
                                        @endif
                                    </span>
                                </span>
                            @endif
                        </div>
                        <div
                            @class(['sanitra-gantt-track', 'is-drawable' => $isDrawable])
                            @if ($isDrawable)
                                x-data="ganttDraw({{ $row['id'] }}, @js($gantt['start']), {{ $gantt['days'] }})"
                                x-on:pointerdown="start($event)"
                                title="Klik lalu seret untuk mengisi tanggal {{ $row['name'] }}"
                            @endif
                        >
                            @if ($isDrawable)
                                <span class="sanitra-gantt-empty">Belum dijadwalkan · klik lalu seret untuk mengisi tanggal</span>
                            @endif
                            @if ($row['plan'])
                                <span
                                    @class(['sanitra-gantt-bar is-plan', 'is-parent' => $row['isParent'], 'is-draggable' => $isLeafEditable])
                                    style="left: calc({{ $row['plan']['offset'] }} * var(--gantt-day)); width: calc({{ $row['plan']['length'] }} * var(--gantt-day))"
                                    x-on:mouseenter="showTip($event, @js($tip))" x-on:mousemove="moveTip($event)" x-on:mouseleave="tip = null"
                                    @if ($isLeafEditable)
                                        x-data="ganttDrag({{ $row['id'] }}, {{ $row['plan']['offset'] }}, {{ $row['plan']['length'] }}, {{ $gantt['days'] }}, @js($gantt['start']))"
                                        x-on:pointerdown="tip = null; selected = {{ $row['id'] }}; start($event)"
                                    @endif
                                >
                                    {{-- Bar 1 hari terlalu sempit untuk label ("1 h…"); durasinya tetap ada di tooltip. --}}
                                    @if (! $row['isParent'] && $row['duration'] > 1)
                                        <span class="sanitra-gantt-bar-label" x-show="scale === 'day'">{{ $row['duration'] }} hari</span>
                                    @endif
                                    @if ($isLeafEditable)
                                        <i class="sanitra-gantt-handle is-start" data-handle="start" title="Tarik untuk mengubah tanggal mulai"></i>
                                        <i class="sanitra-gantt-handle is-end" data-handle="end" title="Tarik untuk mengubah tanggal selesai"></i>
                                    @endif
                                </span>
                            @endif
                            @if ($row['actual'])
                                <span
                                    @class(['sanitra-gantt-bar is-actual', 'is-running' => ! $row['actualDone'], 'is-issue' => $row['hasIssue'] && ! $row['actualDone']])
                                    style="left: calc({{ $row['actual']['offset'] }} * var(--gantt-day)); width: calc({{ $row['actual']['length'] }} * var(--gantt-day))"
                                    x-on:mouseenter="showTip($event, @js($tip))" x-on:mousemove="moveTip($event)" x-on:mouseleave="tip = null"
                                ></span>
                            @endif
                        </div>
                    </div>
                @endforeach

                {{-- Σ kumulatif per minggu (sama dengan Kurva S) --}}
                @foreach ([['key' => 'plannedWeekly', 'label' => 'Σ Rencana per minggu'], ['key' => 'planned', 'label' => 'Σ Rencana kumulatif'], ['key' => 'actual', 'label' => 'Σ Realisasi kumulatif']] as $line)
                    @continue($line['key'] === 'actual' && collect($gantt['cumulative'])->every(fn ($week) => $week['actual'] === null))
                    <div class="sanitra-gantt-row is-total">
                        <div class="sanitra-gantt-left"><span class="c-total">{{ $line['label'] }}</span></div>
                        <div class="sanitra-gantt-track is-head">
                            <div class="sanitra-gantt-band">
                                @foreach ($gantt['cumulative'] as $week)
                                    <span style="width: calc({{ $week['span'] }} * var(--gantt-day))" title="{{ $week['label'] }}">
                                        {{ $week[$line['key']] === null ? '' : \Illuminate\Support\Number::format($week[$line['key']], maxPrecision: 1, locale: 'id') }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($showDates)
            <div class="sanitra-gantt-footer">
                <span>Jumlah <b>{{ $rows->where('isSub', false)->count() }} tahap, {{ $rows->where('isSub', true)->count() }} sub-pekerjaan</b></span>
                @php $totalWeight = $rows->where('isSub', false)->sum('weight'); @endphp
                <span>Total bobot <b @class(['is-danger' => abs($totalWeight - 100) > 0.001])>{{ $weightLabel($totalWeight) }}</b></span>
                <span>Paling awal <b>{{ $dateLabel($dated->min('start')) }}</b></span>
                <span>Paling akhir <b>{{ $dateLabel($dated->max('end')) }}</b></span>
                @if ($unscheduled > 0)
                    <span class="is-warning">⚠ {{ $unscheduled }} pekerjaan belum dijadwalkan</span>
                @endif
            </div>
        @endif

        <div class="sanitra-gantt-tip" x-show="tip" x-cloak x-transition.opacity :style="tip ? `left: ${tip.x}px; top: ${tip.y}px` : ''">
            <strong x-text="tip?.title"></strong>
            <template x-for="line in tip?.lines ?? []"><div x-text="line"></div></template>
            <template x-if="(tip?.points ?? []).length">
                <ul><template x-for="point in tip.points"><li x-text="point"></li></template></ul>
            </template>
        </div>
    </div>

    @once
        <style>
            .sanitra-gantt { --gantt-left: 340px; --gantt-row: 2.5rem; position: relative; font-size: 0.8rem; }
            .sanitra-gantt.is-planning { --gantt-left: 380px; --gantt-row: 2.875rem; font-size: 0.875rem; }
            .sanitra-gantt.is-planning.is-editable { --gantt-left: 410px; }
            /* Laptop (<1536px): kolom kiri lebih ramping agar area jadwal lebih lega. */
            @media (max-width: 1535px) {
                .sanitra-gantt.is-planning { --gantt-left: 320px; }
                .sanitra-gantt.is-planning.is-editable { --gantt-left: 350px; }
            }
            .sanitra-gantt-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.75rem; margin-block-end: 0.75rem; }
            .sanitra-gantt-scale { display: inline-flex; border: 1px solid rgb(212 212 216); border-radius: 0.5rem; overflow: hidden; }
            .sanitra-gantt-scale button { padding: 0.3rem 0.8rem; font-size: 0.8rem; }
            .sanitra-gantt-scale button.is-active { background: rgb(220 252 231); color: rgb(22 101 52); font-weight: 600; }
            .sanitra-gantt-button { padding: 0.3rem 0.8rem; border: 1px solid rgb(212 212 216); border-radius: 0.5rem; font-size: 0.8rem; }
            .sanitra-gantt-legend { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.9rem; color: rgb(113 113 122); font-size: 0.75rem; margin-inline-end: auto; }
            .sanitra-gantt-legend i { display: inline-block; inline-size: 1.1rem; block-size: 0.55rem; border-radius: 3px; margin-inline-end: 0.3rem; vertical-align: middle; }
            .sanitra-gantt-legend .is-plan, .sanitra-gantt-bar.is-plan { background: rgb(147 197 253); }
            .sanitra-gantt.is-planning .sanitra-gantt-legend .is-plan, .sanitra-gantt.is-planning .sanitra-gantt-bar.is-plan { background: rgb(59 130 246); }
            .sanitra-gantt-legend .is-parent { background: rgb(30 58 138); block-size: 0.3rem; }
            .sanitra-gantt-legend .is-empty { border: 1.5px dashed rgb(147 197 253); background: transparent; }
            .sanitra-gantt-legend .is-actual, .sanitra-gantt-bar.is-actual { background: rgb(22 163 74); }
            .sanitra-gantt-legend .is-running, .sanitra-gantt-bar.is-running { background: rgb(250 204 21); }
            .sanitra-gantt-legend .is-issue, .sanitra-gantt-bar.is-actual.is-issue { background: repeating-linear-gradient(135deg, rgb(220 38 38) 0 4px, rgb(254 202 202) 4px 7px); }
            .sanitra-gantt-scroll { overflow-x: auto; border: 1px solid rgb(228 228 231); border-radius: 0.75rem; }
            .sanitra-gantt-grid { position: relative; inline-size: max-content; min-inline-size: 100%; }
            .sanitra-gantt-lines { position: absolute; inset: 0; pointer-events: none; z-index: 0; }
            .sanitra-gantt-lines > i { position: absolute; inset-block: 0; inline-size: 1px; background: rgb(212 212 216); }
            .sanitra-gantt-lines > i.is-month { background: rgb(113 113 122); }
            .sanitra-gantt-lines > i.is-today { inline-size: 2px; background: rgb(22 163 74); z-index: 1; }
            .sanitra-gantt-lines > b.is-weekend { position: absolute; inset-block: 0; inline-size: var(--gantt-day); background: rgb(254 242 242 / 0.8); }
            .sanitra-gantt:not(.is-scale-day) .sanitra-gantt-lines > b.is-weekend { display: none; }
            .sanitra-gantt.is-scale-month .sanitra-gantt-lines > i.is-week { display: none; }
            .sanitra-gantt-head, .sanitra-gantt-row { position: relative; display: flex; border-block-end: 1px solid rgb(241 242 244); }
            .sanitra-gantt-head { position: sticky; top: 0; z-index: 4; background: rgb(250 250 250); font-weight: 600; border-block-end-color: rgb(212 212 216); }
            .sanitra-gantt-left { position: sticky; inset-inline-start: 0; z-index: 2; display: flex; align-items: center; flex: 0 0 var(--gantt-left); inline-size: var(--gantt-left); min-block-size: var(--gantt-row); background-color: #fff; border-inline-end: 1px solid rgb(212 212 216); }
            .sanitra-gantt-head .sanitra-gantt-left { background-color: rgb(250 250 250); align-items: flex-end; color: rgb(113 113 122); font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em; }
            .sanitra-gantt-left > * { padding: 0.35rem 0.6rem; }
            .c-no { flex: 0 0 3.25rem; color: rgb(113 113 122); font-variant-numeric: tabular-nums; cursor: pointer; }
            .c-name { display: flex; align-items: center; gap: 0.25rem; flex: 1 1 auto; min-inline-size: 0; }
            .sanitra-gantt-name { min-inline-size: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; text-align: start; }
            .c-weight { flex: 0 0 4.25rem; text-align: end; color: rgb(82 82 91); font-variant-numeric: tabular-nums; }
            .c-menu { position: relative; flex: 0 0 2.5rem; display: flex; justify-content: center; padding-inline: 0.25rem; }
            .c-total { font-weight: 600; }
            .sanitra-gantt-row.is-parent .sanitra-gantt-name { font-weight: 600; }
            .sanitra-gantt-row.is-sub .c-name { padding-inline-start: 1.75rem; }
            .sanitra-gantt-fold { inline-size: 1rem; color: rgb(113 113 122); }
            .sanitra-gantt-grip { flex: none; margin-inline-end: 0.25rem; color: rgb(161 161 170); font-size: 0.8rem; line-height: 1; letter-spacing: -0.15em; cursor: grab; opacity: 0; user-select: none; touch-action: none; }
            .sanitra-gantt-row:hover .sanitra-gantt-grip, .sanitra-gantt-row.is-reordering .sanitra-gantt-grip { opacity: 1; }
            .sanitra-gantt-row[data-parent] .c-name { cursor: grab; }
            .sanitra-gantt-row.is-reordering { z-index: 40; opacity: 0.92; box-shadow: 0 6px 18px rgb(0 0 0 / 0.18); background-color: rgb(239 246 255); }
            .sanitra-gantt-row.is-reordering * { cursor: grabbing !important; }
            .sanitra-gantt-row.is-drop-before::after, .sanitra-gantt-row.is-drop-after::after { content: ''; position: absolute; inset-inline: 0; block-size: 2px; background: rgb(37 99 235); z-index: 45; pointer-events: none; }
            .sanitra-gantt-row.is-drop-before::after { inset-block-start: -1px; }
            .sanitra-gantt-row.is-drop-after::after { inset-block-end: -1px; }
            body.sanitra-gantt-reordering { user-select: none; cursor: grabbing; }
            .sanitra-gantt-row.is-selected, .sanitra-gantt-row.is-selected .sanitra-gantt-left { background-color: rgb(239 246 255); }
            .sanitra-gantt-row.is-selected .sanitra-gantt-name { color: rgb(29 78 216); }
            .sanitra-gantt-dots { display: inline-flex; align-items: center; justify-content: center; inline-size: 1.85rem; block-size: 1.85rem; border-radius: 0.4rem; color: rgb(161 161 170); }
            .sanitra-gantt-dots:hover, .sanitra-gantt-dots[aria-expanded="true"], .sanitra-gantt-row.is-selected .sanitra-gantt-dots { color: rgb(55 65 81); background: #fff; box-shadow: inset 0 0 0 1px rgb(212 212 216); }
            .sanitra-gantt-menu { position: absolute; inset-block-start: calc(100% + 0.15rem); inset-inline-start: 0; z-index: 40; display: flex; flex-direction: column; min-inline-size: 13.5rem; padding: 0.35rem; border: 1px solid rgb(228 228 231); border-radius: 0.6rem; background: #fff; box-shadow: 0 10px 25px rgb(0 0 0 / 0.12); font-size: 0.85rem; text-transform: none; letter-spacing: normal; }
            .sanitra-gantt-menu button { display: flex; align-items: center; gap: 0.55rem; padding: 0.5rem 0.6rem; border-radius: 0.4rem; text-align: start; color: rgb(31 41 55); }
            .sanitra-gantt-menu button:hover { background: rgb(243 244 246); }
            .sanitra-gantt-menu button.is-danger { color: rgb(220 38 38); }
            .sanitra-gantt-menu hr { margin-block: 0.25rem; border-color: rgb(240 240 240); }
            .sanitra-gantt-track { position: relative; inline-size: calc(var(--gantt-days) * var(--gantt-day)); min-block-size: var(--gantt-row); }
            .sanitra-gantt.is-scale-day .sanitra-gantt-track:not(.is-head) { background-image: repeating-linear-gradient(90deg, transparent 0 calc(var(--gantt-day) - 1px), rgb(241 242 244) calc(var(--gantt-day) - 1px) var(--gantt-day)); }
            .sanitra-gantt-track.is-head { background-image: none; }
            .sanitra-gantt-band { display: flex; }
            .sanitra-gantt-band > span { flex: 0 0 auto; overflow: hidden; white-space: nowrap; padding: 0.3rem 0.25rem; border-inline-end: 1px solid rgb(228 228 231); font-size: 0.7rem; text-align: center; }
            .sanitra-gantt-band.is-months > span { text-align: start; padding-inline: 0.6rem; font-size: 0.78rem; color: rgb(55 65 81); }
            .sanitra-gantt-band.is-days > span { inline-size: var(--gantt-day); padding: 0.4rem 0; font-weight: 400; color: rgb(113 113 122); border-inline-end: 0; }
            .sanitra-gantt-band.is-days > span.is-weekend { color: rgb(220 38 38); }
            .sanitra-gantt-band.is-days > span > small { display: block; font-size: 0.6rem; line-height: 1.1; }
            .sanitra-gantt-band.is-days > span.is-today { color: rgb(22 101 52); font-weight: 700; text-decoration: underline 2px; text-underline-offset: 3px; }
            .sanitra-gantt-bar { position: absolute; z-index: 1; display: flex; align-items: center; overflow: hidden; white-space: nowrap; border-radius: 4px; font-size: 0.68rem; padding-inline: 0.3rem; color: rgb(30 58 138); }
            .sanitra-gantt-bar.is-plan { top: 0.35rem; block-size: 0.95rem; }
            .sanitra-gantt-bar.is-plan.is-parent { background: rgb(30 58 138) !important; top: calc(var(--gantt-row) / 2 - 0.25rem); block-size: 0.5rem; border-radius: 2px; overflow: visible; padding: 0; }
            /* Detail project: bar Realisasi ada di bawah, jadi bar ringkasan tahap induk naik sejajar bar Rencana. */
            .sanitra-gantt:not(.is-planning) .sanitra-gantt-bar.is-plan.is-parent { top: 0.5rem; }
            .sanitra-gantt-bar.is-plan.is-parent::before,.sanitra-gantt-bar.is-plan.is-parent::after { content: ""; position: absolute; top: 100%; border: 0.3rem solid transparent; border-top-color: rgb(30 58 138); }
            .sanitra-gantt-bar.is-plan.is-parent::before { inset-inline-start: 0; border-inline-start-color: rgb(30 58 138); }
            .sanitra-gantt-bar.is-plan.is-parent::after { inset-inline-end: 0; border-inline-end-color: rgb(30 58 138); }
            .sanitra-gantt.is-planning .sanitra-gantt-bar.is-plan:not(.is-parent) { top: calc(var(--gantt-row) / 2 - 0.85rem); block-size: 1.7rem; border-radius: 6px; color: #fff; font-size: 0.75rem; font-weight: 500; padding-inline: 0.65rem; }
            .sanitra-gantt-bar.is-actual { top: 1.55rem; block-size: 0.5rem; padding: 0; }
            .sanitra-gantt-issue-dot { display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; inline-size: 1rem; block-size: 1rem; border-radius: 9999px; background: rgb(220 38 38); color: #fff; font-size: 0.65rem; font-weight: 700; }
            .sanitra-gantt-tip { position: absolute; z-index: 50; max-inline-size: 290px; padding: 0.5rem 0.65rem; border-radius: 0.5rem; background: rgb(24 24 27 / 0.95); color: #fff; font-size: 0.75rem; line-height: 1.35; pointer-events: none; box-shadow: 0 4px 12px rgb(0 0 0 / 0.2); }
            .sanitra-gantt-tip strong { display: block; margin-block-end: 0.2rem; }
            .sanitra-gantt-tip ul { margin-block-start: 0.25rem; padding-inline-start: 1rem; list-style: disc; color: rgb(212 212 216); }
            .sanitra-gantt-bar.is-draggable { cursor: grab; touch-action: none; }
            .sanitra-gantt-bar.is-dragging { cursor: grabbing; z-index: 5; background: rgb(37 99 235) !important; box-shadow: 0 0 0 3px rgb(191 219 254), 0 6px 14px rgb(37 99 235 / 0.35); }
            .sanitra-gantt-track.is-drawable { cursor: crosshair; touch-action: none; }
            .sanitra-gantt-empty { position: absolute; inset-block: 0.45rem; inset-inline: 0.35rem; display: flex; align-items: center; padding-inline: 0.75rem; border: 1.5px dashed rgb(147 197 253); border-radius: 6px; background: rgb(239 246 255 / 0.55); color: rgb(37 99 235); font-size: 0.75rem; white-space: nowrap; pointer-events: none; }
            .sanitra-gantt-bar.is-ghost { opacity: 0.85; outline: 2px dashed rgb(37 99 235); pointer-events: none; z-index: 3; }
            .sanitra-gantt-handle { position: absolute; inset-block: 0.3rem; inline-size: 0.6rem; cursor: ew-resize; }
            .sanitra-gantt-handle::after { content: ""; position: absolute; inset-block: 0.2rem; inset-inline-start: 0.2rem; inline-size: 0.2rem; border-radius: 1px; background: rgb(255 255 255 / 0.8); }
            .sanitra-gantt-handle.is-start { inset-inline-start: 0; }
            .sanitra-gantt-handle.is-end { inset-inline-end: 0; }
            .sanitra-gantt:not(.is-planning) .sanitra-gantt-handle::after { background: rgb(30 64 175 / 0.5); }
            .sanitra-gantt-drag-label { position: absolute; inset-block-end: calc(100% - 0.35rem); z-index: 20; padding: 0.3rem 0.6rem; border-radius: 0.4rem; background: rgb(17 24 39); color: #fff; font-size: 0.75rem; font-weight: 600; white-space: nowrap; pointer-events: none; }
            .sanitra-gantt-row.is-total { background: rgb(250 250 250); }
            .sanitra-gantt-row.is-total .sanitra-gantt-left { background-color: rgb(250 250 250); min-block-size: 2rem; }
            .sanitra-gantt-footer { display: flex; flex-wrap: wrap; gap: 0.5rem 1.75rem; margin-block-start: 0.75rem; padding: 0.7rem 0.9rem; border-radius: 0.6rem; background: rgb(250 250 250); color: rgb(113 113 122); font-size: 0.8rem; }
            .sanitra-gantt-footer b { color: rgb(17 24 39); font-weight: 600; margin-inline-start: 0.3rem; }
            .sanitra-gantt-footer b.is-danger { color: rgb(220 38 38); }
            .sanitra-gantt-footer .is-warning { margin-inline-start: auto; color: rgb(180 83 9); }
            .dark .sanitra-gantt-left, .dark .sanitra-gantt-head, .dark .sanitra-gantt-head .sanitra-gantt-left, .dark .sanitra-gantt-row.is-total, .dark .sanitra-gantt-row.is-total .sanitra-gantt-left, .dark .sanitra-gantt-menu { background-color: rgb(24 24 27); }
            .dark .sanitra-gantt-row.is-selected, .dark .sanitra-gantt-row.is-selected .sanitra-gantt-left { background-color: rgb(30 41 59); }
            .dark .sanitra-gantt-lines > b.is-weekend { background: rgb(127 29 29 / 0.15); }
            .dark .sanitra-gantt-menu button { color: rgb(228 228 231); }
            .dark .sanitra-gantt-footer { background: rgb(39 39 42); }
            .dark .sanitra-gantt-footer b { color: rgb(244 244 245); }
        </style>
    @endonce
@endif
