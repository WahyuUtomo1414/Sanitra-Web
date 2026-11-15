<style>
    @page { size: A4 portrait; margin: 16mm 15mm 20mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: #1f2937; font-family: Helvetica, Arial, sans-serif; font-size: 9pt; line-height: 1.45; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .right { text-align: right; }
    .center { text-align: center; }
    .nowrap { white-space: nowrap; }
    .bold { font-weight: bold; }
    .muted { color: #6b7280; }

    /* Kop */
    .kop-logo { width: 190px; vertical-align: middle; }
    .kop-logo img { max-width: 175px; max-height: 80px; }
    .kop-co { vertical-align: middle; padding: 0 10px; }
    .kop-co-name { color: #111827; font-size: 9.5pt; font-weight: bold; margin-bottom: 6px; }
    .kop-co-detail { color: #6b7280; font-size: 8.5pt; line-height: 1.5; }
    .kop-title { width: 185px; text-align: right; vertical-align: middle; color: #64748b; font-size: 14pt; line-height: 1.3; }
    .rule { border: 0; border-top: 1.5px solid #94a3b8; margin: 14px 0 0; }

    /* Penerima dan pita tanggal */
    .party { width: 46%; padding: 10px 12px 10px 6px; }
    .party-lbl { color: #111827; font-size: 8pt; font-weight: bold; letter-spacing: 0.3px; text-transform: uppercase; margin-bottom: 8px; }
    .party-name { color: #4b5563; font-size: 8.5pt; }
    .party-addr { color: #6b7280; font-size: 8pt; margin-top: 4px; line-height: 1.5; }
    .band { border-bottom: 1.5px solid #94a3b8; }
    .band td { width: 33.33%; text-align: center; padding: 12px 6px; background: #dfe4ea; color: #6b7280; }
    .band td.hi { background: #7f8ea8; color: #ffffff; }
    .band-lbl { font-size: 8pt; font-weight: bold; text-transform: uppercase; margin-bottom: 8px; }
    .band-val { font-size: 8pt; }

    /* Baris referensi */
    .refs { margin: 18px 0 14px; }
    .refs td { width: 33.33%; padding: 0 6px; }
    .refs-lbl { color: #111827; font-size: 8.5pt; text-transform: uppercase; }
    .refs-val { color: #6b7280; font-size: 8.5pt; margin-top: 3px; }

    /* Tabel rincian */
    .lines { border-top: 1.5px solid #94a3b8; border-bottom: 1.5px solid #94a3b8; }
    .lines thead { display: table-header-group; }
    .lines th { color: #111827; font-size: 9pt; font-weight: normal; text-align: left; padding: 9px 6px; border-bottom: 1.5px solid #94a3b8; }
    .lines th.right { text-align: right; }
    .lines th.center { text-align: center; }
    .lines td { padding: 8px 6px; }
    .lines tr { page-break-inside: avoid; }
    .lines tbody tr + tr td { border-top: 0.5px solid #e5e7eb; }
    .line-name { color: #111827; font-weight: bold; }
    .line-note { color: #374151; font-size: 8.5pt; margin-top: 2px; }

    /* Catatan kiri dan ringkasan kanan */
    .below { margin-top: 26px; page-break-inside: avoid; }
    .notes { width: 52%; padding: 0 16px 0 6px; color: #6b7280; font-size: 8.5pt; font-style: italic; line-height: 1.6; }
    .notes .dash { border-top: 1px dashed #9ca3af; margin: 8px 0; width: 78%; }
    .totals td { padding: 6px 4px; color: #6b7280; font-size: 9pt; border-bottom: 0.5px solid #cbd5e1; }
    .totals tr.strong td { border-bottom: 1.5px solid #94a3b8; }
    .totals tr.last td { border-bottom: 0; }
    .totals .amt { text-align: right; white-space: nowrap; }

    /* Kotak isi (skema pembayaran, syarat) */
    .box-title { color: #111827; font-size: 8.5pt; font-weight: bold; text-transform: uppercase; margin: 20px 0 6px 6px; page-break-after: avoid; }
    .plain td { padding: 6px; color: #374151; font-size: 8.5pt; border-bottom: 0.5px solid #e5e7eb; }
    .tnc { margin: 0; padding-left: 20px; color: #6b7280; font-size: 8.5pt; }
    .tnc li { margin-bottom: 2px; }

    /* Tanda tangan */
    .sign { margin-top: 30px; page-break-inside: avoid; }
    .sign td.gap { width: 58%; }
    .sign td.sig { text-align: center; color: #374151; font-size: 9pt; }
    .sign-space { height: 78px; }
    .sign-name { color: #111827; }

    /* Kaki halaman */
    .foot { position: fixed; left: 0; right: 0; bottom: -12mm; color: #9ca3af; font-size: 7.5pt; }
    .foot .pg:after { content: "Halaman " counter(page); }
</style>
