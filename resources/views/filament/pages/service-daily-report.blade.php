{{-- Isi LKH untuk operator lapangan (mobile-first). Logika di App\Filament\Pages\ServiceDailyReportPage. --}}
<x-filament-panels::page>
    @php
        $report = $this->report();
        $editable = $this->isEditable();
        $emptyCount = $this->emptyCount();
    @endphp

    <div class="lkh {{ $report !== null ? 'lkh-wide' : '' }}">
        @if ($report === null)
            {{-- Langkah 1: pilih kontrak dan tanggal --}}
            <div class="lkh-card">
                @php $contracts = $this->contractOptions(); @endphp
                @if ($contracts === [])
                    <p class="lkh-muted">Anda belum ditugaskan sebagai operator pada kontrak layanan yang aktif. Hubungi Teknis Support Service agar ditambahkan sebagai operator.</p>
                @else
                    <label class="lkh-label" for="lkh-contract">Kontrak / Lokasi</label>
                    <select id="lkh-contract" class="lkh-input" wire:model.live="contractId">
                        <option value="">Pilih kontrak</option>
                        @foreach ($contracts as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    {{-- LKH hanya untuk hari ini (DailyReportGuard::ensureToday); tanggal tidak dapat dipilih. --}}
                    <div class="lkh-label">Tanggal</div>
                    <div id="lkh-date" class="lkh-muted">{{ today()->locale('id')->translatedFormat('l, d F Y') }} (hari ini)</div>

                    @if ($suspendedMessage = $this->selectedContractBlockedMessage())
                        <div class="lkh-alert">{{ $suspendedMessage }}</div>
                    @endif

                    <button type="button" class="lkh-btn lkh-btn-primary lkh-block" wire:click="start" @disabled($suspendedMessage)>Isi LKH</button>
                @endif
                <a class="lkh-link" href="{{ $this->historyUrl() }}">Lihat riwayat LKH</a>
            </div>
        @else
            {{-- Kepala lembar --}}
            <div class="lkh-card lkh-head">
                <div class="lkh-head-title">{{ $report->contract->location }}</div>
                <div class="lkh-muted">{{ $report->report_date->locale('id')->translatedFormat('l, d F Y') }} · {{ $report->contract->project?->client?->name }}</div>
                <div class="lkh-head-meta">
                    <span class="lkh-badge lkh-badge-{{ $report->statusEnum()?->value }}">{{ $this->statusLabel() }}</span>
                    @if ($savedAt && $editable)
                        <span class="lkh-muted">Tersimpan {{ $savedAt }}</span>
                    @endif
                </div>
                @if (\App\Services\ServiceContract\DailyReportGuard::isFillingClosed($report))
                    <div class="lkh-alert">Batas pengisian sudah lewat. LKH hanya dapat diisi dan dikirim pada tanggalnya sendiri.</div>
                @endif
                @if ($report->statusEnum()?->value === 'rejected' && $report->rejected_reason)
                    <div class="lkh-alert">Ditolak{{ $report->rejectedBy ? ' oleh '.$report->rejectedBy->name : ' Supervisor' }}: {{ $report->rejected_reason }}</div>
                @endif
            </div>

            {{-- Arti kode tombol, sama dengan legenda di lembar Excel LKH. --}}
            <div class="lkh-card lkh-legend">
                <div class="lkh-legend-row"><span class="lkh-legend-title">Kondisi</span><span><b>N</b> Normal · <b>K</b> Kurang · <b>R</b> Rusak</span></div>
                <div class="lkh-legend-row"><span class="lkh-legend-title">Status</span><span><b>S</b> Sudah · <b>B</b> Belum dikerjakan</span></div>
                <div class="lkh-muted">Keterangan wajib diisi bila Kurang atau Rusak; untuk baris lain boleh diisi bila perlu.</div>
            </div>

            @if ($editable)
                <button type="button" class="lkh-btn lkh-btn-soft lkh-block" wire:click="fillAllNormal">Semua Normal &amp; Sudah</button>
            @endif

            {{-- Satu kartu per grup --}}
            @foreach ($this->groupedRows() as $groupKey => $group)
                <div class="lkh-card" wire:key="group-{{ $groupKey }}">
                    <div class="lkh-group-head">
                        <span class="lkh-group-title">{{ $group['label'] }}</span>
                        @php $groupEmpty = collect($group['rows'])->filter(fn ($row) => $row['condition'] === null || $row['work_status'] === null || ($row['section'] === 'D' && blank($row['task_name'])))->count(); @endphp
                        @if ($groupEmpty > 0)
                            <span class="lkh-pill">{{ $groupEmpty }} belum</span>
                        @endif
                    </div>
                    @if ($editable && $groupKey !== 'D')
                        <button type="button" class="lkh-mini" wire:click="fillAllNormal('{{ $groupKey }}')">Grup ini Normal &amp; Sudah</button>
                    @endif
                    <div class="lkh-cols" aria-hidden="true"><span>Pekerjaan</span><span>Kondisi</span><span>Status</span><span>Keterangan</span></div>

                    @foreach ($group['rows'] as $index => $row)
                        <div class="lkh-row" wire:key="row-{{ $index }}-{{ $row['id'] ?? 'new' }}">
                            @if ($row['section'] === 'D')
                                <div class="lkh-row-top">
                                    <input type="text" class="lkh-input" placeholder="Nama pekerjaan lain" maxlength="255"
                                           wire:model.live.debounce.800ms="rows.{{ $index }}.task_name" @disabled(! $editable)>
                                    @if ($editable)
                                        <button type="button" class="lkh-mini lkh-danger" wire:click="removeExtra({{ $index }})">Hapus</button>
                                    @endif
                                </div>
                            @else
                                <div class="lkh-task">{{ $row['task_name'] }}</div>
                            @endif

                            <div class="lkh-seg-labels"><span>Kondisi</span><span>Status</span></div>
                            <div class="lkh-seg" role="group" aria-label="Kondisi {{ $row['task_name'] }}">
                                @foreach (['N' => 'Normal', 'K' => 'Kurang', 'R' => 'Rusak'] as $code => $label)
                                    <button type="button" title="{{ $label }}" aria-pressed="{{ $row['condition'] === $code ? 'true' : 'false' }}"
                                            class="lkh-seg-btn lkh-c-{{ $code }} {{ $row['condition'] === $code ? 'is-on' : '' }}"
                                            wire:click="setCondition({{ $index }}, '{{ $code }}')" @disabled(! $editable)>{{ $code }}</button>
                                @endforeach
                                <span class="lkh-seg-gap"></span>
                                @foreach (['S' => 'Sudah', 'B' => 'Belum'] as $code => $label)
                                    <button type="button" title="{{ $label }} dikerjakan" aria-pressed="{{ $row['work_status'] === $code ? 'true' : 'false' }}"
                                            class="lkh-seg-btn lkh-s-{{ $code }} {{ $row['work_status'] === $code ? 'is-on' : '' }}"
                                            wire:click="setWorkStatus({{ $index }}, '{{ $code }}')" @disabled(! $editable)>{{ $code }}</button>
                                @endforeach
                            </div>

                            @php $remarksRequired = in_array($row['condition'], ['K', 'R'], true); @endphp
                            <input type="text" class="lkh-input lkh-remarks {{ $remarksRequired && blank($row['remarks']) ? 'is-required' : '' }}"
                                   placeholder="{{ $row['hint'] ?: ($remarksRequired ? 'Keterangan (wajib)' : 'Keterangan (opsional)') }}"
                                   aria-label="Keterangan {{ $row['task_name'] }}" maxlength="{{ \App\Services\ServiceContract\SaveDailyReportService::MAX_TEXT_LENGTH }}"
                                   wire:model.live.debounce.800ms="rows.{{ $index }}.remarks" @disabled(! $editable)>
                        </div>
                    @endforeach

                    @if ($groupKey === 'D' && $editable)
                        <button type="button" class="lkh-mini" wire:click="addExtra">+ Tambah Pekerjaan Lain</button>
                    @endif
                </div>
            @endforeach

            @if ($editable && ! array_key_exists('D', $this->groupedRows()))
                <div class="lkh-card">
                    <div class="lkh-group-title">D. Lain-lain</div>
                    <button type="button" class="lkh-mini" wire:click="addExtra">+ Tambah Pekerjaan Lain</button>
                </div>
            @endif

            {{-- Catatan dan foto --}}
            <div class="lkh-card">
                <label class="lkh-label" for="lkh-notes">Catatan</label>
                <textarea id="lkh-notes" class="lkh-input" rows="3" maxlength="{{ \App\Services\ServiceContract\SaveDailyReportService::MAX_TEXT_LENGTH }}" wire:model.live.debounce.800ms="notes" @disabled(! $editable)></textarea>

                <div class="lkh-label">Foto</div>
                @foreach ($report->documents as $document)
                    <div class="lkh-muted">· {{ $document->name }}</div>
                @endforeach
                @if ($editable)
                    <label class="lkh-btn lkh-btn-soft lkh-block lkh-upload">
                        Ambil / Pilih Foto
                        <input type="file" accept="image/*" capture="environment" wire:model="photo" hidden>
                    </label>
                    <div wire:loading wire:target="photo" class="lkh-muted">Mengunggah…</div>
                @endif
            </div>

            <a class="lkh-link" href="{{ $this->historyUrl() }}">Lihat riwayat LKH</a>

            {{-- Bar kirim menempel di bawah layar --}}
            @if ($editable)
                <div class="lkh-bar">
                    <span>{{ $emptyCount > 0 ? $emptyCount.' baris belum diisi' : 'Semua baris terisi' }}</span>
                    <button type="button" class="lkh-btn lkh-btn-primary" wire:click="submit" @disabled($emptyCount > 0)>Kirim</button>
                </div>
            @endif
        @endif
    </div>

    <style>
        .lkh { max-width: 640px; margin: 0 auto; display: flex; flex-direction: column; gap: 0.75rem; padding-bottom: 5rem; }
        .lkh-card { background: var(--color-white, #fff); border: 1px solid rgba(0,0,0,.08); border-radius: 0.75rem; padding: 0.9rem; }
        .dark .lkh-card { background: rgba(255,255,255,.04); border-color: rgba(255,255,255,.1); }
        .lkh-label { display: block; font-size: 0.85rem; font-weight: 600; margin: 0.6rem 0 0.3rem; }
        .lkh-input { width: 100%; min-height: 44px; border: 1px solid rgba(0,0,0,.2); border-radius: 0.5rem; padding: 0.5rem 0.7rem; background: transparent; font-size: 1rem; }
        /* Safari/iOS mengabaikan min-height pada <select> bawaan (hanya ±25px): pakai tampilan sendiri dengan panah SVG. */
        select.lkh-input { -webkit-appearance: none; appearance: none; padding-right: 2.2rem; background-repeat: no-repeat; background-position: right 0.7rem center; background-size: 1rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%236b7280'%3E%3Cpath d='M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4z'/%3E%3C/svg%3E"); }
        .lkh-muted { color: #6b7280; font-size: 0.85rem; }
        .lkh-link { display: block; text-align: center; color: #15803d; font-size: 0.9rem; margin-top: 0.6rem; }
        .lkh-block { width: 100%; margin-top: 0.8rem; }
        .lkh-btn { min-height: 48px; border-radius: 0.6rem; padding: 0 1.1rem; font-weight: 700; font-size: 1rem; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
        .lkh-btn:disabled { opacity: .45; cursor: not-allowed; }
        .lkh-btn-primary { background: #15803d; color: #fff; }
        .lkh-btn-soft { background: rgba(21,128,61,.1); color: #166534; }
        .lkh-head-title { font-size: 1.1rem; font-weight: 800; }
        .lkh-head-meta { display: flex; gap: 0.6rem; align-items: center; margin-top: 0.4rem; }
        .lkh-badge { border-radius: 9999px; padding: 0.1rem 0.6rem; font-size: 0.8rem; font-weight: 700; background: #e5e7eb; color: #374151; }
        .lkh-badge-submitted { background: #fef3c7; color: #92400e; }
        .lkh-badge-verified { background: #dcfce7; color: #166534; }
        .lkh-badge-rejected { background: #fee2e2; color: #991b1b; }
        .lkh-alert { margin-top: 0.6rem; background: #fee2e2; color: #991b1b; border-radius: 0.5rem; padding: 0.5rem 0.7rem; font-size: 0.9rem; }
        .lkh-group-head { display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; }
        .lkh-group-title { font-weight: 800; }
        .lkh-pill { background: #fef3c7; color: #92400e; border-radius: 9999px; padding: 0.05rem 0.55rem; font-size: 0.75rem; font-weight: 700; white-space: nowrap; }
        .lkh-mini { margin-top: 0.25rem; min-height: 44px; display: inline-flex; align-items: center; font-size: 0.9rem; font-weight: 600; color: #15803d; background: none; border: 0; padding: 0 0.25rem; cursor: pointer; }
        .lkh-danger { color: #b91c1c; }
        .lkh-row { border-top: 1px solid rgba(0,0,0,.07); padding: 0.7rem 0 0.4rem; margin-top: 0.5rem; }
        .lkh-row-top { display: flex; gap: 0.5rem; align-items: center; }
        .lkh-task { font-size: 0.95rem; margin-bottom: 0.45rem; }
        .lkh-seg { display: flex; gap: 0.35rem; align-items: center; margin-top: 0.4rem; }
        .lkh-seg-gap { flex: 1; }
        .lkh-seg-btn { min-width: 44px; min-height: 44px; border-radius: 0.55rem; border: 1px solid rgba(0,0,0,.2); font-weight: 800; background: transparent; cursor: pointer; }
        .lkh-seg-btn:disabled { cursor: default; }
        .lkh-c-N.is-on, .lkh-s-S.is-on { background: #15803d; border-color: #15803d; color: #fff; }
        .lkh-c-K.is-on { background: #d97706; border-color: #d97706; color: #fff; }
        .lkh-c-R.is-on, .lkh-s-B.is-on { background: #b91c1c; border-color: #b91c1c; color: #fff; }
        .lkh-remarks { margin-top: 0.5rem; }
        .lkh-remarks.is-required { border-color: #d97706; box-shadow: 0 0 0 2px rgba(217,119,6,.2); }
        .lkh-cols { display: none; }
        .lkh-seg-labels { display: flex; justify-content: space-between; margin-top: 0.45rem; font-size: 0.7rem; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; color: rgb(113 113 122); }
        .lkh-legend { display: grid; gap: 0.3rem; font-size: 0.85rem; }
        .lkh-legend-row { display: flex; gap: 0.5rem; }
        .lkh-legend-title { flex: 0 0 4.5rem; font-weight: 700; }
        .lkh-upload { position: relative; }
        .lkh-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 30; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;
                   padding: 0.7rem 1rem calc(0.7rem + env(safe-area-inset-bottom)); background: #fff; border-top: 1px solid rgba(0,0,0,.1); font-weight: 600; }
        .dark .lkh-bar { background: #111827; border-color: rgba(255,255,255,.1); }
        /* Layar lebar: satu baris per pekerjaan seperti lembar Excel (Pekerjaan | Kondisi | Status | Keterangan). */
        @media (min-width: 1024px) {
            .lkh.lkh-wide { max-width: 1100px; }
            .lkh-wide .lkh-cols { display: grid; grid-template-columns: minmax(0, 1fr) 152px 104px minmax(240px, 0.9fr); gap: 1rem; margin-top: 0.6rem;
                padding: 0.4rem 0; border-bottom: 1px solid rgba(0,0,0,.12); font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: rgb(113 113 122); }
            .lkh-wide .lkh-row { display: grid; grid-template-columns: minmax(0, 1fr) 272px minmax(240px, 0.9fr); gap: 1rem; align-items: center; margin-top: 0; padding: 0.5rem 0; }
            .lkh-wide .lkh-row:first-of-type { border-top: 0; }
            .lkh-wide .lkh-task { margin: 0; }
            .lkh-wide .lkh-seg-labels { display: none; }
            .lkh-wide .lkh-seg { margin: 0; }
            .lkh-wide .lkh-seg-gap { flex: 0 0 1rem; }
            .lkh-wide .lkh-remarks { margin: 0; }
        }
        @media (min-width: 1024px) { .lkh-bar { left: auto; right: 1.5rem; bottom: 1.5rem; border-radius: 0.75rem; border: 1px solid rgba(0,0,0,.1); width: 420px; } }
    </style>
</x-filament-panels::page>
