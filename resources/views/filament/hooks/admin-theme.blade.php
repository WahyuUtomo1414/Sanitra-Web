<style>
    :root {
        --sanitra-primary-950: #021a0c;
        --sanitra-primary-900: #052e16;
        --sanitra-primary-800: #14532d;
        --sanitra-primary-700: #14532d;
        --sanitra-primary-600: #166534;
        --sanitra-primary-500: #15803d;
        --sanitra-accent-500: #f59e0b;
        --sanitra-accent-600: #d97706;
        --sanitra-slate-800: #1e293b;
        --sanitra-slate-700: #334155;
        --sanitra-slate-600: #475569;
        --sanitra-slate-500: #64748b;
        --sanitra-border: #e2e8f0;
    }

    html.fi,
    html.fi.dark {
        color-scheme: light;
    }

    .fi-body {
        --topbar-height: 5rem;
    }

    /* Topbar putih bersih dan seamless */
    .fi-topbar {
        background: #ffffff !important;
        border-bottom: 1px solid var(--sanitra-border) !important;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.02) !important;
        position: relative;
    }

    @media (min-width: 64rem) {
        /* Divider vertikal sejajar dengan batas sidebar desktop */
        .fi-topbar::before {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            inset-inline-start: var(--sidebar-width);
            width: 1px;
            background-color: var(--sanitra-border);
            z-index: 2;
        }

        .fi-body-has-topbar .fi-sidebar-header-ctn {
            display: none;
        }

        /* Reset flex container topbar-start agar child bisa absolute penuh */
        .fi-topbar-start {
            position: static !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Penempatan logo pada topbar desktop — 100% presisi di tengah kolom sidebar */
        .fi-topbar-start > a {
            position: absolute !important;
            inset-inline-start: 0 !important;
            top: 0 !important;
            bottom: 0 !important;
            width: var(--sidebar-width) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0 !important;
            padding: 0 1.25rem !important;
            z-index: 3 !important;
            transform: none !important;
        }
    }

    /* Logo Sanitra Group melebar (±5:1): tinggi dikecilkan dan lebar dibatasi agar muat di kolom sidebar. */
    .fi-logo {
        height: 2.25rem !important;
        max-height: 2.25rem !important;
        max-width: 100% !important;
        width: auto !important;
        object-fit: contain;
        margin-inline-start: 0 !important;
        margin-inline-end: 0 !important;
    }

    .fi-topbar-start .fi-logo {
        margin: 0 auto !important;
    }

    /* Auth Split Screen Page Styling */
    .fi-auth-layout .fi-simple-page {
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    .fi-auth-layout .fi-simple-header {
        margin-bottom: 2rem !important;
        text-align: center !important;
    }

    .fi-auth-layout .fi-simple-header-heading {
        font-size: 1.75rem !important;
        font-weight: 800 !important;
        color: var(--sanitra-slate-800) !important;
        letter-spacing: -0.02em !important;
        margin-top: 0 !important;
        margin-bottom: 0.5rem !important;
    }

    .fi-auth-layout .fi-simple-header-subheading {
        font-size: 0.9rem !important;
        color: var(--sanitra-slate-500) !important;
        line-height: 1.5 !important;
    }

    .fi-auth-layout input[type="email"],
    .fi-auth-layout input[type="password"] {
        border-radius: 0.625rem !important;
        padding: 0.75rem 1rem !important;
        border-color: #cbd5e1 !important;
        font-size: 0.95rem !important;
    }

    .fi-auth-layout input[type="email"]:focus,
    .fi-auth-layout input[type="password"]:focus {
        border-color: var(--sanitra-primary-600) !important;
        box-shadow: 0 0 0 3px rgba(22, 101, 52, 0.15) !important;
    }

    .fi-auth-layout button[type="submit"] {
        border-radius: 0.625rem !important;
        padding: 0.75rem 1.5rem !important;
        font-size: 0.95rem !important;
        font-weight: 600 !important;
        width: 100% !important;
        justify-content: center !important;
        margin-top: 1rem !important;
        background: var(--sanitra-primary-600) !important;
        box-shadow: 0 2px 4px 0 rgba(22, 101, 52, 0.2) !important;
        transition: all 0.2s ease !important;
    }

    .fi-auth-layout button[type="submit"]:hover {
        background: var(--sanitra-primary-700) !important;
        box-shadow: 0 4px 8px 0 rgba(22, 101, 52, 0.3) !important;
    }

    .fi-topbar-start .fi-logo,
    .fi-sidebar-header-logo-ctn .fi-logo {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--sanitra-slate-800);
        line-height: 1.2;
    }

    .fi-topbar-start,
    .fi-topbar-start a,
    .fi-topbar .fi-icon-btn,
    .fi-topbar .fi-topbar-open-sidebar-btn,
    .fi-topbar .fi-topbar-close-sidebar-btn {
        color: var(--sanitra-slate-600) !important;
    }

    .fi-topbar .fi-icon-btn:hover,
    .fi-topbar .fi-topbar-open-sidebar-btn:hover,
    .fi-topbar .fi-topbar-close-sidebar-btn:hover {
        color: var(--sanitra-primary-600) !important;
    }

    /* Sidebar nav & footer — putih bersih dengan border halus */
    .fi-sidebar,
    .fi-sidebar-nav,
    .fi-sidebar-footer {
        background: #ffffff !important;
    }

    .fi-sidebar {
        border-inline-end: 1px solid var(--sanitra-border) !important;
        box-shadow: 1px 0 3px 0 rgba(0, 0, 0, 0.02) !important;
    }

    /* Header sidebar mobile */
    .fi-sidebar-header,
    .fi-sidebar-header-ctn {
        background: #ffffff !important;
        border-bottom: 1px solid var(--sanitra-border);
    }

    .fi-body-has-topbar .fi-sidebar-header {
        height: 5rem;
        padding: 0.5rem 1rem;
    }

    .fi-sidebar-header-logo-ctn {
        display: flex !important;
        justify-content: center !important;
        width: 100% !important;
    }

    .fi-sidebar-header-logo-ctn,
    .fi-sidebar-header-logo-ctn a,
    .fi-sidebar-header-logo-ctn .fi-logo,
    .fi-sidebar-header-logo-ctn .fi-logo * {
        color: inherit !important;
    }

    /* Label group (Perusahaan, Item, Project, dll.) — slate-500 uppercase */
    .fi-sidebar-group-label {
        color: var(--sanitra-slate-500) !important;
        font-size: 0.72rem !important;
        font-weight: 600 !important;
        letter-spacing: 0.06em !important;
        text-transform: uppercase !important;
    }

    .fi-sidebar-group-btn,
    .fi-sidebar-item-btn,
    .fi-sidebar-group-dropdown-trigger-btn {
        border-radius: 0.625rem !important;
        transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease !important;
    }

    /* Teks dan ikon menu default (inaktif) */
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-has-active-child-items) .fi-sidebar-item-btn,
    .fi-sidebar-group-btn,
    .fi-sidebar-group-collapse-btn,
    .fi-sidebar-group-dropdown-trigger-btn {
        color: var(--sanitra-slate-700) !important;
    }

    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-has-active-child-items) .fi-sidebar-item-label,
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-has-active-child-items) .fi-sidebar-item-icon,
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-has-active-child-items) svg,
    .fi-sidebar-group svg,
    .fi-sidebar-open-collapse-sidebar-btn,
    .fi-sidebar-close-collapse-sidebar-btn {
        color: var(--sanitra-slate-600) !important;
        stroke: currentColor;
    }

    /* Hover State: Background mint lembut + teks & icon hijau */
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-has-active-child-items) .fi-sidebar-item-btn:hover,
    .fi-sidebar-group-btn:hover,
    .fi-sidebar-group-dropdown-trigger-btn:hover {
        background-color: #f0fdf4 !important;
        color: var(--sanitra-primary-700) !important;
    }

    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-has-active-child-items) .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-has-active-child-items) .fi-sidebar-item-btn:hover .fi-sidebar-item-icon,
    .fi-sidebar-item:not(.fi-active):not(.fi-sidebar-item-has-active-child-items) .fi-sidebar-item-btn:hover svg {
        color: var(--sanitra-primary-700) !important;
        stroke: var(--sanitra-primary-700) !important;
    }

    /* Active State (Opsi A): Background hijau segar + teks putih + strip kuning/amber di kiri */
    .fi-sidebar-item.fi-active .fi-sidebar-item-btn,
    .fi-sidebar-item.fi-sidebar-item-has-active-child-items .fi-sidebar-item-btn {
        background-color: var(--sanitra-primary-600) !important;
        color: #ffffff !important;
        box-shadow: inset 4px 0 0 var(--sanitra-accent-500), 0 2px 4px 0 rgba(22, 101, 52, 0.25) !important;
    }

    .fi-sidebar-item.fi-active .fi-sidebar-item-btn .fi-sidebar-item-label,
    .fi-sidebar-item.fi-active .fi-sidebar-item-btn .fi-sidebar-item-icon,
    .fi-sidebar-item.fi-active .fi-sidebar-item-btn svg,
    .fi-sidebar-item.fi-sidebar-item-has-active-child-items .fi-sidebar-item-btn .fi-sidebar-item-label,
    .fi-sidebar-item.fi-sidebar-item-has-active-child-items .fi-sidebar-item-btn .fi-sidebar-item-icon,
    .fi-sidebar-item.fi-sidebar-item-has-active-child-items .fi-sidebar-item-btn svg {
        color: #ffffff !important;
        stroke: #ffffff !important;
    }

    .fi-sidebar-item.fi-active .fi-sidebar-item-btn:hover,
    .fi-sidebar-item.fi-sidebar-item-has-active-child-items .fi-sidebar-item-btn:hover {
        background-color: var(--sanitra-primary-700) !important;
        color: #ffffff !important;
    }

    /* Primary button — hijau segar senada active menu. Tombol pilihan (ToggleButtons) berupa label:
       hanya yang terpilih dihijaukan, supaya pilihan lain tetap terlihat belum dipilih. */
    .fi-btn.fi-color-primary:not(.fi-outlined):not(label),
    .fi-ac .fi-btn.fi-color-primary:not(.fi-outlined):not(label),
    .fi-modal .fi-btn.fi-color-primary:not(.fi-outlined):not(label),
    input:checked + label.fi-btn.fi-color-primary:not(.fi-outlined) {
        background: var(--sanitra-primary-600) !important;
        border-color: var(--sanitra-primary-600) !important;
        color: #ffffff !important;
    }

    .fi-btn.fi-color-primary:not(.fi-outlined):not(label):hover,
    .fi-ac .fi-btn.fi-color-primary:not(.fi-outlined):not(label):hover,
    .fi-modal .fi-btn.fi-color-primary:not(.fi-outlined):not(label):hover,
    input:checked + label.fi-btn.fi-color-primary:not(.fi-outlined):hover {
        background: var(--sanitra-primary-700) !important;
        border-color: var(--sanitra-primary-700) !important;
        color: #ffffff !important;
    }

    .fi-btn.fi-color-primary.fi-outlined {
        border-color: var(--sanitra-primary-600) !important;
        color: var(--sanitra-primary-600) !important;
    }

    .fi-icon-btn.fi-color-primary,
    .fi-link.fi-color-primary {
        color: var(--sanitra-primary-600) !important;
    }

    /*
     * Tahap project Konstruksi yang sudah dicentang (StagesRelationManager::recordClasses).
     * Tabel standar memberi baris kelas fi-ta-row; fi-ta-record hanya untuk layout grid/konten.
     * Sel (.fi-ta-cell) tidak punya latar sendiri di CSS Filament, jadi latar baris tidak tertimpa.
     */
    /* Checkbox realisasi tahap Konstruksi, kolom menempel di kanan saat tabel digulir ke samping. */
    .sanitra-sticky-end {
        position: sticky;
        inset-inline-end: 0;
        z-index: 1;
        background: var(--sanitra-sticky-bg, #fff);
        box-shadow: -6px 0 6px -6px rgb(0 0 0 / 0.15);
    }

    .dark .sanitra-sticky-end {
        --sanitra-sticky-bg: rgb(24 24 27);
    }

    .sanitra-stage-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        inline-size: 1.35rem;
        block-size: 1.35rem;
        border: 2px solid rgb(161 161 170);
        border-radius: 0.3rem;
        color: #fff;
        cursor: pointer;
        vertical-align: middle;
    }

    .sanitra-stage-box svg {
        inline-size: 1rem;
        block-size: 1rem;
    }

    .sanitra-stage-box.is-done,
    .sanitra-stage-box.is-partial {
        background: rgb(22 163 74);
        border-color: rgb(22 163 74);
    }

    .sanitra-stage-box.is-auto {
        cursor: help;
        opacity: 0.85;
    }

    .sanitra-stage-box.is-locked {
        background: rgb(134 239 172);
        border-color: rgb(134 239 172);
        cursor: not-allowed;
    }

    .sanitra-stage-box.is-frozen {
        background: rgb(228 228 231);
        border-color: rgb(212 212 216);
        cursor: not-allowed;
    }

    /* Gembok kecil di pojok kanan bawah checkbox: posisi checkbox tetap sejajar dengan baris lain. */
    .sanitra-stage-box-cell {
        display: flex;
        justify-content: center;
        inline-size: 100%;
        padding-inline: 0.75rem;
    }

    .sanitra-stage-box-wrap {
        position: relative;
        display: inline-flex;
    }

    .sanitra-stage-box-lock {
        position: absolute;
        inset-block-end: -0.3rem;
        inset-inline-end: -0.35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        inline-size: 0.95rem;
        block-size: 0.95rem;
        border-radius: 999px;
        background: #fff;
        color: rgb(82 82 91);
        box-shadow: 0 0 0 1px rgb(212 212 216);
        pointer-events: none;
    }

    .sanitra-stage-box-lock svg {
        inline-size: 0.6rem;
        block-size: 0.6rem;
    }

    .dark .sanitra-stage-box-lock {
        background: rgb(39 39 42);
        color: rgb(212 212 216);
        box-shadow: 0 0 0 1px rgb(82 82 91);
    }

    .fi-ta-row.sanitra-stage-checked,
    .fi-ta-record.sanitra-stage-checked {
        background-color: color-mix(in srgb, var(--success-50) 70%, transparent);
    }
    /*
     * Tabel Kurva S (ProjectSCurve, paket C). Ditulis di sini karena tema tanpa Vite tidak
     * mengompilasi kelas Tailwind baru.
     */
    .sanitra-scurve-wrap { overflow-x: auto; }
    .sanitra-scurve-caption { font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem; }
    .sanitra-scurve-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
    .sanitra-scurve-table th { text-align: left; font-weight: 600; color: var(--gray-600); padding: 0.5rem 0.625rem; border-bottom: 1px solid var(--gray-200); vertical-align: bottom; }
    .sanitra-scurve-table td { padding: 0.5rem 0.625rem; border-bottom: 1px solid var(--gray-100); white-space: nowrap; }
    .sanitra-scurve-table .num { text-align: right; font-variant-numeric: tabular-nums; }
    .sanitra-scurve-table tr.is-current td { background-color: color-mix(in srgb, var(--primary-50) 80%, transparent); font-weight: 600; }
    .sanitra-scurve-table tr.has-issue td:first-child { color: var(--warning-700); }
    .sanitra-scurve-table .is-negative { color: var(--danger-600); }
    .sanitra-scurve-table .is-positive { color: var(--success-700); }

    /*
     * Tombol preset "+N hari" di panel kalender (App\Filament\Forms\Components\DatePickerWithPresets).
     * Panel Filament memakai space-y-3; preset ditaruh di kolom kiri, kalender di kolom kanan.
     * Layar sempit: preset pindah ke atas kalender dalam satu baris yang boleh turun.
     */
    .fi-fo-date-time-picker-panel.sanitra-date-presets-panel {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        column-gap: 1rem;
        align-items: start;
    }
    /*
     * x-float Filament memasang inline "display: block" saat panel terbuka, sehingga grid di atas kalah.
     * Paksa grid hanya saat panel terbuka (inline display: none tetap menyembunyikan), dan lebarkan panel
     * (bawaannya 16rem) agar kalender tetap selebar biasa di kanan preset.
     */
    @media (min-width: 40.0625rem) {
        .fi-fo-date-time-picker-panel.sanitra-date-presets-panel[style*="display: block"] {
            display: grid !important;
            grid-template-columns: auto 14rem;
            width: max-content;
        }
        /* Preset banyak (hari + bulan): kolom kiri digulir vertikal agar tidak lebih tinggi dari kalender. */
        .sanitra-date-presets-panel > .sanitra-date-presets {
            max-height: 14rem;
            overflow-y: auto;
            overscroll-behavior: contain;
        }
        .sanitra-date-presets-panel .sanitra-date-presets-caption {
            position: sticky;
            top: 0;
            background-color: white;
            z-index: 1;
        }
        .dark .sanitra-date-presets-panel .sanitra-date-presets-caption { background-color: var(--gray-900); }
    }
    .sanitra-date-presets-panel > * { grid-column: 2; }
    .sanitra-date-presets-panel > .sanitra-date-presets {
        grid-column: 1;
        grid-row: span 3;
        margin-block-end: 0;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        padding-right: 1rem;
        border-right: 1px solid var(--gray-200);
    }
    .sanitra-date-presets-caption {
        font-size: 0.75rem;
        font-weight: 500;
        color: var(--gray-500);
        margin-bottom: 0.25rem;
        white-space: nowrap;
    }
    .sanitra-date-preset {
        font-size: 0.875rem;
        line-height: 1.25rem;
        padding: 0.375rem 0.625rem;
        border-radius: 0.375rem;
        text-align: left;
        white-space: nowrap;
        color: var(--gray-700);
        transition: background-color 75ms, color 75ms;
    }
    .sanitra-date-preset:hover,
    .sanitra-date-preset:focus-visible {
        background-color: var(--primary-50);
        color: var(--primary-700);
        outline: none;
    }
    @media (max-width: 40rem) {
        .fi-fo-date-time-picker-panel.sanitra-date-presets-panel { grid-template-columns: minmax(0, 1fr); }
        .sanitra-date-presets-panel > *,
        .sanitra-date-presets-panel > .sanitra-date-presets { grid-column: 1; }
        .sanitra-date-presets-panel > .sanitra-date-presets {
            grid-row: auto;
            margin-block-end: 0.75rem;
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            padding-right: 0;
            padding-bottom: 0.75rem;
            border-right: 0;
            border-bottom: 1px solid var(--gray-200);
        }
        .sanitra-date-presets-caption { width: 100%; margin-bottom: 0; }
    }

    /* Nominal rupiah di kartu statistik mengecil mengikuti lebar kartu, tidak meluber keluar. */
    .fi-wi-stats-overview-stat { container-type: inline-size; }
    .fi-wi-stats-overview-stat-value { font-size: clamp(1rem, 11cqi, 1.875rem); white-space: nowrap; }
</style>
