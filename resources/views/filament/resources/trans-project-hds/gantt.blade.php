{{--
    Gantt tahap Konstruksi (paket 05). Data dari App\Services\Project\BuildStageGanttService.
    $gantt: data Gantt; $showDates: tampilkan kolom Mulai/Selesai (halaman Planning); $editableDates: baris daun bisa diubah (paket 06).
--}}
@php
    $gantt ??= null;
    $drawHintShown = false;
    $showDates ??= false;
    $editableDates ??= false;
@endphp

@if ($gantt === null || $gantt['rows'] === [])
    <p class="text-sm text-gray-500">Belum ada tahap bertanggal.</p>
@else
    <div
        class="sanitra-gantt"
        x-data="{
            scale: 'day',
            collapsed: {},
            tip: null,
            showTip(event, data) { this.tip = data; this.moveTip(event) },
            moveTip(event) {
                if (! this.tip) { return }
                const box = this.$root.getBoundingClientRect();
                const x = event.clientX - box.left + 14;
                this.tip = { ...this.tip, x: Math.min(x, box.width - 300), y: event.clientY - box.top + 16 };
            },
            dayWidth() { return { day: 28, week: 10, month: 4 }[this.scale] },
            toggle(id) { this.collapsed[id] = ! this.collapsed[id] },
            toToday() {
                const today = this.$refs.today;
                if (today) { this.$refs.scroller.scrollLeft = Math.max(0, today.offsetLeft - 280); }
            },
        }"
        x-init="$nextTick(() => toToday())"
        {{-- --gantt-days ikut binding: :style Alpine menimpa atribut style statis. --}}
        :style="`--gantt-day: ${dayWidth()}px; --gantt-days: {{ $gantt['days'] }}`"
        :class="`is-scale-${scale}`"
        style="--gantt-day: 28px; --gantt-days: {{ $gantt['days'] }}"
    >
        <div class="sanitra-gantt-toolbar">
            <div class="sanitra-gantt-scale" role="group" aria-label="Skala">
                @foreach (['day' => 'Hari', 'week' => 'Minggu', 'month' => 'Bulan'] as $value => $label)
                    <button type="button" x-on:click="scale = '{{ $value }}'" :class="{ 'is-active': scale === '{{ $value }}' }">{{ $label }}</button>
                @endforeach
            </div>
            @if ($gantt['todayIndex'] !== null)
                <button type="button" class="sanitra-gantt-link" x-on:click="toToday()">Ke hari ini</button>
            @endif
            <span class="sanitra-gantt-legend">
                <i class="is-plan"></i> Rencana
                @if (collect($gantt['rows'])->contains(fn ($row) => $row['actual'] !== null))
                    <i class="is-actual"></i> Realisasi
                    <i class="is-running"></i> Berjalan
                @endif
                <i class="is-issue"></i> Kendala terbuka
            </span>
        </div>

        <div class="sanitra-gantt-scroll" x-ref="scroller">
            <div class="sanitra-gantt-grid {{ $showDates ? 'has-dates' : '' }}">
                {{-- Judul: bulan, minggu, tanggal --}}
                <div class="sanitra-gantt-head">
                    <div class="sanitra-gantt-left">
                        <span class="c-no">No</span><span class="c-name">Tahap</span><span class="c-weight">Bobot</span>
                        @if ($showDates)
                            <span class="c-date">Mulai</span><span class="c-date">Selesai</span>
                        @endif
                    </div>
                    <div class="sanitra-gantt-track is-head">
                        <div class="sanitra-gantt-band">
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
                            @foreach ($gantt['dayLabels'] as $day)
                                <span @class(['is-sunday' => $day['isSunday']])>{{ $day['day'] }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Baris tahap --}}
                @foreach ($gantt['rows'] as $row)
                    <div
                        @class(['sanitra-gantt-row', 'is-sub' => $row['isSub'], 'is-parent' => $row['isParent']])
                        @if ($row['isSub']) x-show="! collapsed[{{ $row['parentId'] }}]" @endif
                        wire:key="gantt-row-{{ $row['id'] }}"
                    >
                        <div class="sanitra-gantt-left">
                            <span class="c-no">{{ $row['number'] }}</span>
                            <span class="c-name" title="{{ $row['name'] }}">
                                @if ($row['isParent'])
                                    <button type="button" class="sanitra-gantt-fold" x-on:click="toggle({{ $row['id'] }})" :aria-expanded="! collapsed[{{ $row['id'] }}]">
                                        <span x-text="collapsed[{{ $row['id'] }}] ? '▸' : '▾'">▾</span>
                                    </button>
                                @endif
                                {{ $row['name'] }}
                                @if ($row['hasIssue'] || $row['issueInChild'])
                                    <span class="sanitra-gantt-issue-dot" title="{{ $row['hasIssue'] ? 'Kendala terbuka' : 'Ada sub-pekerjaan dengan kendala terbuka' }}">!</span>
                                @endif
                            </span>
                            <span class="c-weight">{{ \Illuminate\Support\Number::format($row['weight'], maxPrecision: 2, locale: 'id') }}%</span>
                            @if ($showDates)
                                @if ($editableDates && ! $row['isParent'])
                                    <input type="date" class="c-date" value="{{ $row['start'] }}" min="{{ $gantt['start'] }}"
                                        x-on:change="$wire.updateStageDates({{ $row['id'] }}, $event.target.value, null)" aria-label="Mulai {{ $row['name'] }}">
                                    <input type="date" class="c-date" value="{{ $row['end'] }}" min="{{ $gantt['start'] }}"
                                        x-on:change="$wire.updateStageDates({{ $row['id'] }}, null, $event.target.value)" aria-label="Selesai {{ $row['name'] }}">
                                @else
                                    <span class="c-date is-muted">{{ $row['start'] ? \Illuminate\Support\Carbon::parse($row['start'])->translatedFormat('d M') : '—' }}</span>
                                    <span class="c-date is-muted">{{ $row['end'] ? \Illuminate\Support\Carbon::parse($row['end'])->translatedFormat('d M') : '—' }}</span>
                                @endif
                            @endif
                        </div>
                        @php
                            $dateLabel = fn (?string $date): string => $date ? \Illuminate\Support\Carbon::parse($date)->translatedFormat('d M Y') : '—';
                            $tip = [
                                'title' => $row['number'].' '.$row['name'],
                                'lines' => array_values(array_filter([
                                    $row['start'] ? 'Rencana: '.$dateLabel($row['start']).' – '.$dateLabel($row['end']).' ('.$row['duration'].' hari)' : 'Rencana: belum bertanggal',
                                    'Bobot: '.\Illuminate\Support\Number::format($row['weight'], maxPrecision: 2, locale: 'id').'%'.($row['isSub'] ? ' (dari bobot tahap)' : ''),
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
                        @php $isDrawable = $editableDates && ! $row['isParent'] && $row['plan'] === null; @endphp
                        <div
                            @class(['sanitra-gantt-track', 'is-drawable' => $isDrawable])
                            @if ($isDrawable)
                                x-data="ganttDraw({{ $row['id'] }}, @js($gantt['start']), {{ $gantt['days'] }})"
                                x-on:pointerdown="start($event)"
                                title="Klik lalu seret untuk mengisi tanggal {{ $row['name'] }}"
                            @endif
                        >
                            @if ($isDrawable && ! $drawHintShown)
                                @php $drawHintShown = true; @endphp
                                <span class="sanitra-gantt-draw-hint">Klik lalu seret di baris biru untuk mengisi tanggal</span>
                            @endif
                            @if ($gantt['todayIndex'] !== null)
                                <i class="sanitra-gantt-today" style="left: calc({{ $gantt['todayIndex'] }} * var(--gantt-day))" @if ($loop->first) x-ref="today" @endif></i>
                            @endif
                            @if ($row['plan'])
                                <span
                                    @class(['sanitra-gantt-bar is-plan', 'is-parent' => $row['isParent'], 'is-draggable' => $editableDates && ! $row['isParent']])
                                    style="left: calc({{ $row['plan']['offset'] }} * var(--gantt-day)); width: calc({{ $row['plan']['length'] }} * var(--gantt-day))"
                                    x-on:mouseenter="showTip($event, @js($tip))" x-on:mousemove="moveTip($event)" x-on:mouseleave="tip = null"
                                    @if ($editableDates && ! $row['isParent'])
                                        x-data="ganttDrag({{ $row['id'] }}, {{ $row['plan']['offset'] }}, {{ $row['plan']['length'] }}, {{ $gantt['days'] }})"
                                        x-on:pointerdown="start($event)"
                                    @endif
                                >
                                    <span x-show="scale === 'day'">{{ $row['duration'] }} hari</span>
                                    @if ($editableDates && ! $row['isParent'])
                                        <i class="sanitra-gantt-handle" data-handle="end"></i>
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

                {{-- Garis vertikal minggu dan bulan sepanjang tabel (garis hari lewat latar setiap baris). --}}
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
                    @foreach ($weekLines as $line)
                        <i class="is-week" style="left: calc(var(--gantt-left) + {{ $line }} * var(--gantt-day) - 1px)"></i>
                    @endforeach
                    @foreach ($monthLines as $line)
                        <i class="is-month" style="left: calc(var(--gantt-left) + {{ $line }} * var(--gantt-day) - 1px)"></i>
                    @endforeach
                </div>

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

        <div class="sanitra-gantt-tip" x-show="tip" x-cloak x-transition.opacity :style="tip ? `left: ${tip.x}px; top: ${tip.y}px` : ''">
            <strong x-text="tip?.title"></strong>
            <template x-for="line in tip?.lines ?? []"><div x-text="line"></div></template>
            <template x-if="(tip?.points ?? []).length">
                <ul><template x-for="point in tip.points"><li x-text="point"></li></template></ul>
            </template>
        </div>
    </div>

    @once
        <script>
            /**
             * Baris daun tanpa tanggal: klik lalu seret di area jadwal untuk membuat bar (Mulai = hari pertama yang
             * diklik, Selesai = hari terakhir). Klik tanpa seret = satu hari.
             */
            window.ganttDraw = (id, ganttStart, days) => ({
                start(event) {
                    if (event.button !== 0) {
                        return;
                    }

                    const track = this.$el;
                    const box = track.getBoundingClientRect();
                    const dayWidth = parseFloat(getComputedStyle(track).getPropertyValue('--gantt-day')) || 28;
                    const indexAt = (clientX) => Math.max(0, Math.min(days - 1, Math.floor((clientX - box.left) / dayWidth)));
                    const first = indexAt(event.clientX);
                    let last = first;
                    const ghost = document.createElement('span');
                    ghost.className = 'sanitra-gantt-bar is-plan is-ghost';
                    track.appendChild(ghost);
                    const paint = () => {
                        const from = Math.min(first, last);
                        const length = Math.abs(last - first) + 1;
                        ghost.style.left = `calc(${from} * var(--gantt-day))`;
                        ghost.style.width = `calc(${length} * var(--gantt-day))`;
                        ghost.textContent = `${length} hari`;
                    };
                    paint();
                    event.preventDefault();

                    const move = (moveEvent) => { last = indexAt(moveEvent.clientX); paint(); };
                    const toDate = (index) => {
                        const [year, month, day] = ganttStart.split('-').map(Number);
                        const date = new Date(Date.UTC(year, month - 1, day + index));
                        return date.toISOString().slice(0, 10);
                    };
                    const up = () => {
                        window.removeEventListener('pointermove', move);
                        window.removeEventListener('pointerup', up);
                        this.$wire.updateStageDates(id, toDate(Math.min(first, last)), toDate(Math.max(first, last)));
                    };

                    window.addEventListener('pointermove', move);
                    window.addEventListener('pointerup', up);
                },
            });

            /** Seret bar daun (geser mulai+selesai) atau tarik ujung kanan (ubah selesai). Satuan hari. Paket 06 §6.1. */
            window.ganttDrag = (id, offset, length, days) => ({
                start(event) {
                    if (event.button !== 0) {
                        return;
                    }

                    const bar = this.$el;
                    const mode = event.target.dataset.handle === 'end' ? 'end' : 'move';
                    const dayWidth = () => parseFloat(getComputedStyle(bar).getPropertyValue('--gantt-day')) || 28;
                    const startX = event.clientX;
                    let delta = 0;
                    event.preventDefault();

                    const move = (moveEvent) => {
                        delta = Math.round((moveEvent.clientX - startX) / dayWidth());
                        if (mode === 'move') {
                            delta = Math.max(-offset, Math.min(days - offset - length, delta));
                            bar.style.transform = `translateX(${delta * dayWidth()}px)`;
                        } else {
                            delta = Math.max(1 - length, Math.min(days - offset - length, delta));
                            bar.style.width = `calc(${length + delta} * var(--gantt-day))`;
                        }
                        bar.dataset.delta = delta;
                    };

                    const up = () => {
                        window.removeEventListener('pointermove', move);
                        window.removeEventListener('pointerup', up);
                        if (delta !== 0) {
                            this.$wire.moveStage(id, delta, mode);
                        }
                    };

                    window.addEventListener('pointermove', move);
                    window.addEventListener('pointerup', up);
                },
            });
        </script>
        <style>
            .sanitra-gantt { --gantt-left: 340px; position: relative; font-size: 0.8rem; }
            .sanitra-gantt-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-block-end: 0.5rem; }
            .sanitra-gantt-scale { display: inline-flex; border: 1px solid rgb(212 212 216); border-radius: 0.5rem; overflow: hidden; }
            .sanitra-gantt-scale button { padding: 0.25rem 0.75rem; }
            .sanitra-gantt-scale button.is-active { background: rgb(22 101 52); color: #fff; }
            .sanitra-gantt-link { color: rgb(22 101 52); text-decoration: underline; }
            .sanitra-gantt-legend { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; color: rgb(113 113 122); margin-inline-start: auto; }
            .sanitra-gantt-legend i { display: inline-block; inline-size: 1rem; block-size: 0.5rem; border-radius: 2px; margin-inline-start: 0.5rem; }
            .sanitra-gantt-legend .is-plan, .sanitra-gantt-bar.is-plan { background: rgb(147 197 253); }
            .sanitra-gantt-legend .is-actual, .sanitra-gantt-bar.is-actual { background: rgb(22 163 74); }
            .sanitra-gantt-legend .is-running, .sanitra-gantt-bar.is-running { background: rgb(250 204 21); }
            .sanitra-gantt-legend .is-issue, .sanitra-gantt-bar.is-actual.is-issue { background: repeating-linear-gradient(135deg, rgb(220 38 38) 0 4px, rgb(254 202 202) 4px 7px); }
            .sanitra-gantt-scroll { overflow-x: auto; border: 1px solid rgb(228 228 231); border-radius: 0.5rem; }
            .sanitra-gantt-grid { position: relative; inline-size: max-content; min-inline-size: 100%; }
            .sanitra-gantt-lines { position: absolute; inset: 0; pointer-events: none; z-index: 0; }
            .sanitra-gantt-lines > i { position: absolute; inset-block: 0; inline-size: 1px; background: rgb(212 212 216); }
            .sanitra-gantt-lines > i.is-month { background: rgb(113 113 122); }
            .sanitra-gantt.is-scale-month .sanitra-gantt-lines > i.is-week { display: none; }
            .sanitra-gantt-grid.has-dates { --gantt-left: 520px; }
            .sanitra-gantt-head, .sanitra-gantt-row { display: flex; border-block-end: 1px solid rgb(244 244 245); }
            .sanitra-gantt-head { position: sticky; top: 0; z-index: 3; background: rgb(250 250 250); font-weight: 600; }
            .sanitra-gantt-left { position: sticky; inset-inline-start: 0; z-index: 2; display: flex; align-items: center; flex: 0 0 var(--gantt-left); inline-size: var(--gantt-left); background: inherit; background-color: #fff; border-inline-end: 1px solid rgb(228 228 231); }
            .sanitra-gantt-head .sanitra-gantt-left { background-color: rgb(250 250 250); }
            .sanitra-gantt-left > * { padding: 0.35rem 0.5rem; }
            .c-no { flex: 0 0 3rem; color: rgb(113 113 122); }
            .c-name { flex: 1 1 auto; min-inline-size: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .c-weight { flex: 0 0 4rem; text-align: end; }
            .c-date { flex: 0 0 5.5rem; inline-size: 5.5rem; font-size: 0.75rem; }
            input.c-date { padding: 0.15rem 0.25rem; border: 1px solid rgb(212 212 216); border-radius: 0.25rem; margin-inline: 0.15rem; }
            /* Ikon kalender bawaan memakan ±20px sehingga tahun terpotong ("02/11/202"); dikecilkan agar tanggal utuh. */
            input.c-date::-webkit-calendar-picker-indicator { margin: 0; padding: 0; inline-size: 0.7rem; block-size: 0.7rem; }
            input.c-date::-webkit-datetime-edit { padding: 0; }
            .c-date.is-muted { color: rgb(161 161 170); }
            .c-total { font-weight: 600; }
            .sanitra-gantt-row.is-parent .c-name { font-weight: 600; }
            .sanitra-gantt-row.is-sub .c-name { padding-inline-start: 1.5rem; }
            .sanitra-gantt-fold { inline-size: 1rem; color: rgb(113 113 122); }
            .sanitra-gantt-track { position: relative; inline-size: calc(var(--gantt-days) * var(--gantt-day)); min-block-size: 2.25rem; }
            .sanitra-gantt.is-scale-day .sanitra-gantt-track:not(.is-head) { background-image: repeating-linear-gradient(90deg, transparent 0 calc(var(--gantt-day) - 1px), rgb(226 226 230) calc(var(--gantt-day) - 1px) var(--gantt-day)); }
            .sanitra-gantt-track.is-head { background-image: none; }
            .sanitra-gantt-band { display: flex; }
            .sanitra-gantt-band > span { flex: 0 0 auto; overflow: hidden; white-space: nowrap; padding: 0.2rem 0.25rem; border-inline-end: 1px solid rgb(228 228 231); font-size: 0.7rem; text-align: center; }
            .sanitra-gantt-band.is-days > span { inline-size: var(--gantt-day); padding: 0.2rem 0; font-weight: 400; }
            .sanitra-gantt-band.is-days > span.is-sunday { color: rgb(220 38 38); }
            .sanitra-gantt-bar { position: absolute; z-index: 1; display: flex; align-items: center; overflow: hidden; white-space: nowrap; border-radius: 3px; font-size: 0.65rem; padding-inline: 0.25rem; color: rgb(30 58 138); }
            .sanitra-gantt-bar.is-plan { top: 0.3rem; block-size: 0.9rem; }
            .sanitra-gantt-bar.is-plan.is-parent { background: rgb(96 165 250); color: #fff; }
            .sanitra-gantt-bar.is-actual { top: 1.45rem; block-size: 0.45rem; padding: 0; }
            .sanitra-gantt-issue-dot { display: inline-flex; align-items: center; justify-content: center; inline-size: 1rem; block-size: 1rem; margin-inline-start: 0.35rem; border-radius: 9999px; background: rgb(220 38 38); color: #fff; font-size: 0.65rem; font-weight: 700; }
            .sanitra-gantt-tip { position: absolute; z-index: 20; max-inline-size: 290px; padding: 0.5rem 0.65rem; border-radius: 0.5rem; background: rgb(24 24 27 / 0.95); color: #fff; font-size: 0.75rem; line-height: 1.35; pointer-events: none; box-shadow: 0 4px 12px rgb(0 0 0 / 0.2); }
            .sanitra-gantt-tip strong { display: block; margin-block-end: 0.2rem; }
            .sanitra-gantt-tip ul { margin-block-start: 0.25rem; padding-inline-start: 1rem; list-style: disc; color: rgb(212 212 216); }
            .sanitra-gantt-bar.is-draggable { cursor: grab; touch-action: none; }
            .sanitra-gantt-track.is-drawable { cursor: crosshair; touch-action: none; background-color: rgb(239 246 255 / 0.6); }
            .sanitra-gantt-draw-hint { position: sticky; inset-inline-start: calc(var(--gantt-left) + 0.5rem); display: inline-block; padding: 0.55rem 0.5rem; color: rgb(59 130 246); font-size: 0.7rem; pointer-events: none; white-space: nowrap; }
            .sanitra-gantt-bar.is-ghost { opacity: 0.8; outline: 2px dashed rgb(37 99 235); pointer-events: none; }
            .sanitra-gantt-handle { position: absolute; inset-block: 0; inset-inline-end: 0; inline-size: 6px; cursor: ew-resize; background: rgb(30 64 175 / 0.4); }
            .sanitra-gantt-today { position: absolute; inset-block: 0; inline-size: 2px; background: rgb(220 38 38 / 0.7); z-index: 1; }
            .sanitra-gantt-row.is-total { background: rgb(250 250 250); }
            .sanitra-gantt-row.is-total .sanitra-gantt-left { background-color: rgb(250 250 250); }
            .dark .sanitra-gantt-left, .dark .sanitra-gantt-head, .dark .sanitra-gantt-head .sanitra-gantt-left, .dark .sanitra-gantt-row.is-total, .dark .sanitra-gantt-row.is-total .sanitra-gantt-left { background-color: rgb(24 24 27); }
        </style>
    @endonce
@endif
