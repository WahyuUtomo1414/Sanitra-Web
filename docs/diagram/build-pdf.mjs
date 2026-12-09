// Mencetak PDF diagram dari file Markdown di folder ini. Markdown tetap sumbernya di repo; PDF tidak disimpan di repo,
// melainkan di folder Berkas proyek (di luar repo): Berkas/UML/UML Terbaru <tanggal>/Sanitra_Diagram_UML_<tanggal>.pdf.
// Pakai: node docs/diagram/build-pdf.mjs [path-output.pdf]
//
// Tampilan PDF sengaja tidak sama persis dengan Markdown: tiap bab dibuka ringkasan bahasa biasa; activity diagram dan
// use case digambar ulang ke gaya UML dokumen lama (swimlane per pelaku, aktor orang-orangan; lihat uml-render.mjs);
// status tampil sebagai badge; rujukan teknis (path file, HEAD, sumber) dipindah ke kotak "Rujukan teknis" di akhir bab.
// Butuh Playwright (devDependency repo) dan koneksi internet untuk memuat marked dan Mermaid dari CDN.
// Nomor halaman di daftar isi diisi lewat cetak dua kali dan pembaca teks PDF bawaan macOS (osascript); di sistem
// lain daftar isi tampil tanpa nomor halaman. Tidak menyentuh database atau server aplikasi.

import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';
import { renderActivity, renderUseCase } from './uml-render.mjs';

const folder = dirname(fileURLToPath(import.meta.url));
const today = new Date().toLocaleDateString('sv-SE');
const output = resolve(process.argv[2] ?? join(folder, '../../../Berkas/UML', `UML Terbaru ${today}`, `Sanitra_Diagram_UML_${today}.pdf`));
mkdirSync(dirname(output), { recursive: true });

const chapters = [
    {
        file: 'erd.md',
        title: 'Struktur Data (ERD)',
        summary: 'Tabel database aplikasi dan hubungan antartabel, dikelompokkan per modul: Master, Penjualan, Project, Konstruksi, Support Service, Keuangan, dan BAST. Bab ini menjawab pertanyaan "data apa yang disimpan, dan saling terhubung lewat apa".',
    },
    {
        file: 'use-case.md',
        title: 'Hak Akses per Role (Use Case)',
        uml: { label: 'Use Case Diagram', render: renderUseCase },
        reading: '<ul><li>Digambar dengan notasi UML: <b>aktor</b> berupa orang-orangan di luar kotak sistem, <b>use case</b> berupa elips di dalam kotak sistem.</li><li>Garis lurus = aktor menjalankan use case itu. Panah putus-putus <b>«include»</b> = langkah yang selalu ikut dijalankan sistem (elips abu-abu putus-putus).</li><li>Penjadwal (cron Laravel) dan Klien digambar di sisi kanan sebagai aktor pendukung.</li><li>Semua role juga bisa masuk aplikasi, membuka Dashboard sesuai izinnya, mengubah Profil Saya, dan melihat Activity Log miliknya sendiri; ini tidak diulang di tiap diagram.</li><li>Hanya akun yang terhubung ke karyawan aktif yang bisa masuk (Super Admin dikecualikan). Teknis hanya melihat data perusahaannya sendiri.</li><li>Nama izin ditulis <code>Aksi:Model</code> seperti di Filament Shield, misalnya <code>UpdateStageStatus:TransProjectHd</code>.</li></ul>',
        summary: 'Siapa boleh melakukan apa. Setiap role punya diagram sendiri; garis putus-putus menunjukkan langkah yang otomatis dijalankan sistem. Bab ditutup matriks izin yang diambil langsung dari pengaturan role di aplikasi.',
    },
    {
        file: 'activity.md',
        title: 'Alur Kerja (Activity Diagram)',
        uml: { label: 'Activity Diagram', render: renderActivity },
        reading: '<ul><li>Setiap pelaku punya <b>kolom (swimlane)</b>: Marketing, Finance, PPIC, Teknis, Operator, Supervisor, Klien, dan <b>Sistem / Penjadwal</b> (otomatis saat aksi disimpan atau cron harian). Garis warna di judul kolom mengikuti warna role.</li><li>Kotak = langkah; <b>belah ketupat kuning</b> = keputusan dengan cabang berlabel; kotak biru tua = titik masuk/keluar alur; kotak bergaris ganda = alur lain yang dirujuk (mis. §1b).</li><li>Titik hitam = mulai; titik berlingkar = selesai. <b>Garis cokelat</b> = kembali ke langkah sebelumnya (loop).</li><li>Teks miring di atas kotak menyebut pelaku yang lebih spesifik, misalnya <i>Penjadwal 00:10</i>.</li><li>Pesan penolakan dalam tanda kutip adalah pesan asli aplikasi.</li></ul>',
        summary: 'Urutan kerja dari quotation sampai lunas, lalu alur khusus Konsultan, Konstruksi, Support Service, dan BAST. Setiap pelaku punya kolom sendiri (swimlane), jadi terlihat siapa mengerjakan langkah apa dan di mana pekerjaan berpindah tangan; belah ketupat kuning adalah titik keputusan.',
    },
    {
        file: 'state.md',
        title: 'Perpindahan Status (State Diagram)',
        summary: 'Status yang dimiliki setiap dokumen (quotation, Sales Order, termin, project, tahap, invoice, pembayaran, kontrak, periode, LKH, BAST) dan kejadian yang memindahkan status. Tabel di bawah tiap diagram mencantumkan kode yang tersimpan di database.',
    },
    {
        file: 'sequence.md',
        title: 'Proses di Balik Layar (Sequence Diagram)',
        summary: 'Urutan panggilan antarbagian aplikasi untuk dua proses terpenting: menagih termin sampai lunas, serta aktivasi dan penutupan periode Support Service. Ditujukan untuk tim teknis yang perlu menelusuri kode.',
    },
    {
        file: 'selisih.md',
        title: 'Selisih Dokumen Lama vs Aplikasi',
        summary: 'Perbedaan antara SRS dan diagram lama dengan aplikasi saat ini, beserta status keputusannya. Kolom Keputusan disediakan untuk diisi pemilik project.',
    },
].map((chapter, index) => {
    let markdown = readFileSync(join(folder, chapter.file), 'utf8');
    if (chapter.uml) {
        // Activity dan use case digambar ulang ke gaya UML dokumen lama (swimlane, aktor orang-orangan).
        markdown = markdown.replace(/```mermaid\n([\s\S]*?)```/g, (block, source, offset) => {
            const before = markdown.slice(0, offset);
            const h2 = [...before.matchAll(/^##\s+(.+)$/gm)].pop();
            const h3 = [...before.matchAll(/^###\s+(.+)$/gm)].pop();
            const sub = h3 && h3.index > (h2?.index ?? -1) ? h3[1] : null;
            const title = sub ? `<small>${h2?.[1] ?? ''}</small>${sub}` : (h2?.[1] ?? '');
            const svg = chapter.uml.render(source).replace(/\n\s*\n/g, '\n');
            return `<div class="figure uml"><div class="uml-bar"><b>SANITRA — UML DOCUMENTATION</b><span>${title}</span><b>${chapter.uml.label}</b></div>${svg}</div>\n`;
        });
    }
    const { uml, ...rest } = chapter;
    return { ...rest, number: index + 1, markdown };
});

const generatedAt = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
const commit = (() => {
    try {
        return execFileSync('git', ['rev-parse', '--short', 'HEAD'], { cwd: folder }).toString().trim();
    } catch {
        return '-';
    }
})();

/** Warna per role: isi, garis, teks. Dipakai untuk kotak diagram, legenda, dan aktor use case. */
const roles = [
    ['Marketing', '#dbeafe', '#2563eb', '#1e3a8a'],
    ['Finance', '#dcfce7', '#16a34a', '#14532d'],
    ['Teknis', '#ffedd5', '#ea580c', '#7c2d12'],
    ['PPIC', '#ede9fe', '#7c3aed', '#4c1d95'],
    ['Operator', '#ccfbf1', '#0d9488', '#134e4a'],
    ['Supervisor', '#cffafe', '#0891b2', '#164e63'],
    ['Super Admin', '#fee2e2', '#dc2626', '#7f1d1d'],
    ['Admin', '#fae8ff', '#c026d3', '#701a75'],
    ['Klien', '#fef9c3', '#ca8a04', '#713f12'],
    ['Sistem', '#f1f5f9', '#64748b', '#1e293b'],
    ['Penjadwal', '#f1f5f9', '#64748b', '#1e293b'],
];

function pageHtml(tocPages) {
    const toc = chapters.map((chapter) => `
        <li><span class="toc-no">${chapter.number}</span><span class="toc-title">${chapter.title}</span>
        <span class="toc-dots"></span><span class="toc-page">${tocPages?.[chapter.number] ?? ''}</span>
        <div class="toc-sum">${chapter.summary}</div></li>`).join('');

    const roleChips = roles.filter(([name]) => name !== 'Penjadwal').map(([name, fill, stroke, text]) =>
        `<span class="chip" style="background:${fill};border-color:${stroke};color:${text}">${name === 'Sistem' ? 'Sistem / Penjadwal' : name}</span>`).join('');

    return `<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Diagram Aplikasi Web Sanitra</title>
<style>
  @page { size: A4 landscape; margin: 13mm 13mm 15mm; }
  * { box-sizing: border-box; }
  body { font-family: -apple-system, "Segoe UI", Helvetica, Arial, sans-serif; font-size: 9.6pt; color: #1e293b; line-height: 1.45; margin: 0; }
  code { font-family: Menlo, Consolas, monospace; font-size: .86em; background: #f1f5f9; color: #0f172a; padding: 0 3px; border-radius: 3px; border: 1px solid #e2e8f0; }
  pre code { display: block; padding: 6px; }
  a { color: inherit; text-decoration: none; }

  /* Sampul */
  .cover { height: 182mm; display: grid; grid-template-columns: 1fr 1.25fr; gap: 14mm; break-after: page; }
  .cover-left { background: linear-gradient(160deg, #0f2a4a, #1d4e89); color: #fff; border-radius: 6px; padding: 16mm 12mm; display: flex; flex-direction: column; justify-content: space-between; }
  .cover-left .eyebrow { font-size: 9pt; letter-spacing: .18em; text-transform: uppercase; opacity: .75; }
  .cover-left h1 { font-size: 27pt; line-height: 1.12; margin: 6mm 0 4mm; }
  .cover-left .sub { font-size: 11pt; opacity: .9; }
  .cover-meta { font-size: 8.5pt; opacity: .85; line-height: 1.7; }
  .cover-meta b { display: inline-block; width: 30mm; font-weight: 600; opacity: .8; }
  .toc h2 { font-size: 13pt; margin: 2mm 0 5mm; color: #0f2a4a; }
  .toc ol { list-style: none; padding: 0; margin: 0; }
  .toc li { display: grid; grid-template-columns: 9mm auto 1fr 12mm; align-items: baseline; margin-bottom: 4.2mm; }
  .toc-no { font-weight: 700; color: #1d4e89; font-size: 12pt; }
  .toc-title { font-weight: 600; font-size: 11pt; }
  .toc-dots { border-bottom: 1px dotted #94a3b8; margin: 0 2mm; transform: translateY(-2px); }
  .toc-page { text-align: right; font-weight: 600; color: #1d4e89; }
  .toc-sum { grid-column: 2 / 5; color: #64748b; font-size: 8.4pt; margin-top: .6mm; }

  /* Cara membaca */
  .guide { break-after: page; }
  .guide h2, .chapter-head h1 { color: #0f2a4a; }
  .guide-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6mm; }
  .card { border: 1px solid #e2e8f0; border-radius: 6px; padding: 4mm 5mm; background: #fff; }
  .card h3 { margin: 0 0 2.5mm; font-size: 10.5pt; color: #0f2a4a; }
  .chip { display: inline-block; border: 1.4px solid; border-radius: 4px; padding: 1px 7px; margin: 0 4px 5px 0; font-size: 8.6pt; font-weight: 600; }
  .shape-row { display: flex; align-items: center; gap: 3mm; margin-bottom: 2.4mm; font-size: 8.8pt; }
  .shape { width: 17mm; height: 7mm; border: 1.4px solid #64748b; background: #f8fafc; flex: none; }
  .shape.round { border-radius: 99px; }
  .shape.diamond { width: 8mm; height: 8mm; transform: rotate(45deg); margin: 0 4.5mm; }
  .shape.circle { width: 9mm; height: 9mm; border-radius: 50%; margin: 0 4mm; }
  .shape.dash { height: 0; border: none; border-top: 1.6px dashed #64748b; background: none; }
  .shape.loop { height: 0; border: none; border-top: 1.8px solid #a16207; background: none; }
  .shape.dot { width: 5mm; height: 5mm; border-radius: 50%; background: #111827; border: none; margin: 0 6mm; }
  .shape.oval { border-radius: 50%; background: #dbe7fb; border-color: #6f8fc9; }
  .shape.actor { border: none; background: none; text-align: center; font-size: 15pt; line-height: 7mm; }

  /* Bab */
  .chapter { break-before: page; }
  .chapter-head { display: grid; grid-template-columns: 22mm 1fr; gap: 5mm; align-items: center; border-bottom: 2px solid #1d4e89; padding-bottom: 3mm; margin-bottom: 4mm; }
  .chapter-no { background: #1d4e89; color: #fff; border-radius: 6px; text-align: center; padding: 2mm 0; }
  .chapter-no small { display: block; font-size: 7pt; letter-spacing: .2em; opacity: .8; }
  .chapter-no span { font-size: 20pt; font-weight: 700; line-height: 1.1; }
  .chapter-head h1 { margin: 0; font-size: 18pt; }
  .summary { background: #eff6ff; border-left: 4px solid #2563eb; border-radius: 4px; padding: 3mm 5mm; margin: 0 0 5mm; font-size: 10pt; color: #1e3a8a; }
  .summary b { display: block; font-size: 7.5pt; letter-spacing: .14em; text-transform: uppercase; color: #2563eb; margin-bottom: 1mm; }
  .chapter h2 { font-size: 13pt; color: #0f2a4a; margin: 6mm 0 2.5mm; padding-bottom: 1mm; border-bottom: 1px solid #e2e8f0; break-after: avoid; }
  .chapter h3 { font-size: 10.8pt; color: #1d4e89; margin: 4mm 0 2mm; break-after: avoid; }
  .chapter ul, .chapter ol { padding-left: 5mm; margin: 1.5mm 0; }
  .chapter li { margin-bottom: 1mm; }
  .chapter p { margin: 1.6mm 0; }
  table { border-collapse: collapse; width: 100%; margin: 2.5mm 0 4mm; font-size: 8.2pt; }
  th, td { border: 1px solid #e2e8f0; padding: 2px 6px; vertical-align: top; text-align: left; }
  thead th { background: #0f2a4a; color: #fff; font-weight: 600; border-color: #0f2a4a; }
  tbody tr:nth-child(even) td { background: #f8fafc; }
  tr { break-inside: avoid; }
  .badge { display: inline-block; border-radius: 99px; padding: 0 8px; font-weight: 600; font-size: 7.8pt; border: 1px solid; white-space: nowrap; }
  .b-gray { background: #f1f5f9; color: #334155; border-color: #cbd5e1; }
  .b-blue { background: #dbeafe; color: #1e40af; border-color: #93c5fd; }
  .b-amber { background: #fef3c7; color: #92400e; border-color: #fcd34d; }
  .b-green { background: #dcfce7; color: #166534; border-color: #86efac; }
  .b-red { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
  .b-orange { background: #ffedd5; color: #9a3412; border-color: #fdba74; }
  .b-purple { background: #ede9fe; color: #5b21b6; border-color: #c4b5fd; }

  /* Diagram */
  .diagram-block { break-inside: avoid; margin-bottom: 3mm; }
  .figure { border: 1px solid #e2e8f0; border-radius: 6px; padding: 4mm; background: #fcfdff; text-align: center; }
  .figure svg { max-width: 100% !important; max-height: 122mm; height: auto; }
  .diagram-block.tall { display: grid; grid-template-columns: 1.15fr 1fr; gap: 6mm; align-items: start; }
  .diagram-block.tall > h2, .diagram-block.tall > h3 { grid-column: 1 / 3; }
  .diagram-block.tall .figure svg, .diagram-block.solo .figure svg { max-height: 136mm; }
  .side-notes { font-size: 9pt; }
  .figure.uml { padding: 0; background: #fff; border-color: #cbd5e1; overflow: hidden; }
  .figure.uml svg { display: block; margin: 3mm auto; max-width: calc(100% - 6mm) !important; }
  .uml-bar { display: flex; justify-content: space-between; align-items: center; background: #24395e; color: #fff; padding: 2.2mm 4mm; font-size: 9pt; text-align: left; }
  .uml-bar b { font-weight: 700; letter-spacing: .02em; }
  .uml-bar span { text-align: center; font-weight: 600; }
  .uml-bar small { display: block; font-weight: 400; font-size: 7pt; opacity: .75; }
  .diagram-block.uml-block > h2, .diagram-block.uml-block > h3 { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); margin: 0; padding: 0; border: 0; }
  .diagram-block.uml-block .figure.uml svg { max-height: 156mm; }
  .diagram-block.uml-block.tall { grid-template-columns: 1.3fr 1fr; }
  .diagram-block.uml-block.tall .figure.uml svg { max-height: 160mm; }
  .diagram-block.uml-block.portrait .figure.uml svg { max-height: 236mm; }
  @page tall { size: A4 portrait; margin: 13mm 13mm 15mm; }
  .diagram-block.portrait { page: tall; }
  .diagram-block.portrait .figure svg { max-height: 228mm; }
  .side-notes:empty { display: none; }

  /* Rujukan teknis */
  .tech { margin-top: 6mm; border: 1px dashed #94a3b8; border-radius: 6px; padding: 3mm 5mm; background: #f8fafc; font-size: 8.2pt; color: #475569; break-inside: avoid; }
  .tech > b { display: block; font-size: 7.5pt; letter-spacing: .14em; text-transform: uppercase; color: #64748b; margin-bottom: 1mm; }
  .tech p { margin: .8mm 0; }
  .marker { color: #fff; font-size: 1pt; }
</style></head>
<body>
  <section class="cover">
    <div class="cover-left">
      <div>
        <div class="eyebrow">Dokumen Teknis · UML</div>
        <h1>Diagram Aplikasi<br>Web Sanitra</h1>
        <div class="sub">ERD, use case, activity, state, dan sequence diagram, digambar langsung dari kode aplikasi.</div>
      </div>
      <div class="cover-meta">
        <div><b>Perusahaan</b>PT Sanitra Sapta Utama</div>
        <div><b>Versi</b>${generatedAt}</div>
        <div><b>Sumber</b>repo, folder <code style="background:rgba(255,255,255,.12);color:#fff;border:none">docs/diagram</code></div>
        <div><b>Commit</b>${commit}</div>
      </div>
    </div>
    <div class="toc">
      <h2>Daftar Isi</h2>
      <ol><li><span class="toc-no">0</span><span class="toc-title">Cara Membaca Dokumen Ini</span><span class="toc-dots"></span><span class="toc-page">${tocPages ? 2 : ''}</span></li>${toc}</ol>
    </div>
  </section>

  <section class="guide">
    <div class="chapter-head"><div class="chapter-no"><small>BAGIAN</small><span>0</span></div><h1>Cara Membaca Dokumen Ini</h1></div>
    <div class="guide-grid">
      <div class="card"><h3>Warna = siapa yang mengerjakan</h3>
        <p style="margin:0 0 2.5mm;font-size:8.8pt;color:#475569">Di activity diagram setiap pelaku punya kolom sendiri (swimlane); garis warna di judul kolom dan warna aktor use case mengikuti warna berikut.</p>
        ${roleChips}
      </div>
      <div class="card"><h3>Bentuk</h3>
        <div class="shape-row"><span class="shape"></span>Langkah atau proses</div>
        <div class="shape-row"><span class="shape diamond" style="background:#fdf3c7;border-color:#d6b656"></span>Keputusan / syarat (cabang berlabel)</div>
        <div class="shape-row"><span class="shape dot"></span>Mulai (titik hitam) dan selesai (titik berlingkar)</div>
        <div class="shape-row"><span class="shape oval"></span>Use case (elips) di dalam kotak sistem</div>
        <div class="shape-row"><span class="shape actor"><svg width="22" height="28" viewBox="0 0 22 28"><g stroke="#2563eb" stroke-width="1.6" fill="none"><circle cx="11" cy="5" r="4" fill="#fff"/><path d="M11,9 V19 M4,13 H18 M11,19 L5,27 M11,19 L17,27"/></g></svg></span>Aktor: role pengguna atau penjadwal</div>
        <div class="shape-row"><span class="shape loop"></span>Garis cokelat: kembali ke langkah sebelumnya</div>
        <div class="shape-row"><span class="shape dash"></span>«include»: langkah yang otomatis ikut dijalankan sistem</div>
      </div>
      <div class="card"><h3>Status</h3>
        <p style="margin:0 0 2.5mm;font-size:8.8pt;color:#475569">Status ditampilkan sebagai badge dengan kode database di sebelahnya.</p>
        <span class="badge b-gray">Draft / Terjadwal</span> <span class="badge b-blue">Dikirim / Menunggu</span> <span class="badge b-amber">Berjalan / Siap Ditagih</span>
        <span class="badge b-green">Selesai / Lunas</span> <span class="badge b-orange">Terkendala</span> <span class="badge b-red">Ditolak / Dibatalkan</span>
      </div>
      <div class="card"><h3>Istilah teknis</h3>
        <div style="font-size:8.8pt">Teks berhuruf <code>monospace</code> adalah nama asli di kode atau database (tabel, kolom, kode status, izin). Di ERD: <code>PK</code> primary key, <code>FK</code> foreign key, <code>UK</code> unik. Path file, sumber, dan versi kode tiap bab ada di kotak <b>Rujukan teknis</b> di akhir bab.</div>
      </div>
    </div>
  </section>

  <div id="content"></div>
  <script type="module">
    import { marked } from 'https://cdn.jsdelivr.net/npm/marked@15/lib/marked.esm.js';
    import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.esm.min.mjs';
    const chapters = ${JSON.stringify(chapters)};
    const roles = ${JSON.stringify(roles)};
    const roleClass = (text) => {
      const found = roles.map(([name], index) => [index, text.indexOf(name)]).filter(([, at]) => at >= 0).sort((a, b) => a[1] - b[1] || roles[b[0]][0].length - roles[a[0]][0].length)[0];
      return found ? 'r' + found[0] : null;
    };
    const badgeColor = {
      draft: 'gray', scheduled: 'gray', ended: 'gray',
      sent: 'blue', pending: 'blue', open: 'blue', submitted: 'blue', invoiced: 'blue',
      on_progress: 'amber', running: 'amber', ready_to_bill: 'amber', active: 'amber',
      approved: 'green', paid: 'green', completed: 'green', confirmed: 'green', verified: 'green', signed: 'green', closed: 'green',
      blocked: 'orange', extended: 'purple',
      rejected: 'red', cancelled: 'red', void: 'red',
    };

    /** Tambah classDef warna role ke flowchart berdasarkan label "[Role] ..." dan aktor "((Role))". */
    function colorFlowchart(source) {
      if (!/^\\s*flowchart/.test(source)) { return source; }
      const assigned = {};
      for (const match of source.matchAll(/([A-Za-z][\\w]*)(?:\\[\\[|\\(\\[|\\[|\\{)"\\[([^\\]]+)\\]/g)) {
        const cls = roleClass(match[2]);
        if (cls) { assigned[match[1]] = cls; }
      }
      for (const match of source.matchAll(/([A-Za-z][\\w]*)\\(\\(([^)]+)\\)\\)/g)) {
        const cls = roleClass(match[2]);
        if (cls) { assigned[match[1]] = cls + 'a'; }
      }
      for (const match of source.matchAll(/\\b(S\\d+)\\(\\[/g)) { assigned[match[1]] = 'sys'; }
      if (Object.keys(assigned).length === 0) { return source; }
      const defs = roles.map(([, fill, stroke, text], index) =>
        '    classDef r' + index + ' fill:' + fill + ',stroke:' + stroke + ',color:' + text + ',stroke-width:1.4px\\n' +
        '    classDef r' + index + 'a fill:' + stroke + ',stroke:' + stroke + ',color:#ffffff,stroke-width:1.4px,font-weight:bold').join('\\n');
      const lines = Object.entries(assigned).map(([id, cls]) => '    class ' + id + ' ' + cls).join('\\n');
      return source.trimEnd() + '\\n' + defs + '\\n    classDef sys fill:#f1f5f9,stroke:#94a3b8,color:#334155,stroke-dasharray:4 3\\n' + lines + '\\n';
    }

    const content = document.getElementById('content');
    for (const chapter of chapters) {
      const section = document.createElement('section');
      section.className = 'chapter';
      section.innerHTML = marked.parse(chapter.markdown);

      // Judul Markdown diganti kepala bab + ringkasan; paragraf Per/Sumber/Pembanding pindah ke Rujukan teknis.
      section.querySelector('h1')?.remove();
      const tech = document.createElement('div');
      tech.className = 'tech';
      tech.innerHTML = '<b>Rujukan teknis</b>';
      for (const paragraph of [...section.querySelectorAll(':scope > p')].slice(0, 2)) {
        if (/^(Per|Sumber|Pembanding):/.test(paragraph.textContent.trim())) {
          paragraph.innerHTML = paragraph.innerHTML.replace(/\\n/g, '<br>');
          tech.appendChild(paragraph);
        }
      }
      if (chapter.reading) {
        const reading = [...section.querySelectorAll('h2')].find((heading) => heading.textContent.trim() === 'Cara membaca');
        if (reading) {
          while (reading.nextElementSibling && reading.nextElementSibling.tagName !== 'H2') { reading.nextElementSibling.remove(); }
          reading.insertAdjacentHTML('afterend', chapter.reading);
        }
      }
      const head = document.createElement('div');
      head.innerHTML = '<div class="chapter-head"><div class="chapter-no"><small>BAB</small><span>' + chapter.number + '</span></div><h1>' + chapter.title +
        '<span class="marker"> ZZBAB' + chapter.number + 'ZZ</span></h1></div><div class="summary"><b>Ringkasan</b>' + chapter.summary + '</div>';
      section.prepend(...head.childNodes);
      section.appendChild(tech);
      content.appendChild(section);
    }

    // Badge status di tabel yang kolom pertamanya "Kode".
    for (const table of document.querySelectorAll('table')) {
      if (!/^Kode$/.test(table.querySelector('th')?.textContent.trim() ?? '')) { continue; }
      for (const row of table.querySelectorAll('tbody tr')) {
        const code = row.cells[0]?.textContent.trim();
        const label = row.cells[1];
        if (code && label && badgeColor[code]) {
          label.innerHTML = '<span class="badge b-' + badgeColor[code] + '">' + label.textContent + '</span>';
        }
      }
    }

    for (const code of document.querySelectorAll('code.language-mermaid')) {
      const figure = document.createElement('div');
      figure.className = 'figure';
      const diagram = document.createElement('div');
      diagram.className = 'mermaid';
      diagram.textContent = colorFlowchart(code.textContent);
      figure.appendChild(diagram);
      code.parentElement.replaceWith(figure);
    }
    for (const figure of document.querySelectorAll('.figure')) {
      const block = document.createElement('div');
      block.className = 'diagram-block';
      figure.before(block);
      const heading = block.previousElementSibling;
      if (heading && /^H[23]$/.test(heading.tagName)) {
        const parentHeading = heading.previousElementSibling;
        if (heading.tagName === 'H3' && parentHeading?.tagName === 'H2') { block.append(parentHeading); }
        block.append(heading);
      }
      block.append(figure);
      if (figure.classList.contains('uml')) { block.classList.add('uml-block'); }
    }
    for (const link of document.querySelectorAll('a')) { link.removeAttribute('href'); }

    mermaid.initialize({
      startOnLoad: false, theme: 'base', securityLevel: 'strict',
      flowchart: { htmlLabels: true, curve: 'basis', padding: 10 },
      themeVariables: {
        fontFamily: '-apple-system, Segoe UI, Helvetica, Arial, sans-serif', fontSize: '13px',
        primaryColor: '#f8fafc', primaryBorderColor: '#94a3b8', primaryTextColor: '#0f172a',
        lineColor: '#64748b', secondaryColor: '#eff6ff', tertiaryColor: '#f8fafc',
        clusterBkg: '#f8fafc', clusterBorder: '#cbd5e1', edgeLabelBackground: '#ffffff',
        actorBkg: '#dbeafe', actorBorder: '#2563eb', actorTextColor: '#1e3a8a', signalColor: '#334155', signalTextColor: '#0f172a',
        labelBoxBkgColor: '#f1f5f9', labelBoxBorderColor: '#94a3b8', noteBkgColor: '#fef9c3', noteBorderColor: '#ca8a04',
        activationBkgColor: '#e0e7ff', activationBorderColor: '#6366f1',
      },
    });
    window.renderErrors = [];
    for (const diagram of document.querySelectorAll('.mermaid')) {
      try { await mermaid.parse(diagram.textContent); } catch (error) { window.renderErrors.push(String(error.message ?? error).slice(0, 300)); }
    }
    try { await mermaid.run({ querySelector: '.mermaid' }); } catch (error) { window.renderErrors.push(String(error.message ?? error).slice(0, 300)); }

    // Diagram tinggi: catatan sesudahnya (sampai judul berikutnya) dipindah ke kolom kanan agar halaman tidak kosong.
    for (const block of document.querySelectorAll('.diagram-block')) {
      const box = block.querySelector('svg')?.viewBox?.baseVal;
      if (!box || box.height / box.width <= 1.05) { continue; }
      block.classList.add('tall');
      const notes = document.createElement('div');
      notes.className = 'side-notes';
      let next = block.nextElementSibling;
      while (next && !/^H[1-3]$/.test(next.tagName) && !next.classList.contains('diagram-block') && !next.classList.contains('tech') && next.textContent.length < 1800) {
        const current = next;
        next = next.nextElementSibling;
        notes.appendChild(current);
      }
      if (notes.childElementCount > 0) {
        block.appendChild(notes);
      } else {
        block.classList.replace('tall', 'solo');
        // Diagram memanjang tanpa catatan: satu halaman A4 tegak supaya tulisannya tetap terbaca.
        if (box.height / box.width > 1.25) { block.classList.add('portrait'); }
      }
    }
    window.renderDone = true;
  </script>
</body></html>`;
}

async function render(browser, html, path) {
    const page = await browser.newPage();
    const pageErrors = [];
    page.on('pageerror', (error) => pageErrors.push(error.message));
    page.on('console', (message) => message.type() === 'error' && pageErrors.push(message.text()));
    await page.setContent(html, { waitUntil: 'networkidle' });
    await page.waitForFunction(() => window.renderDone === true, null, { timeout: 60000 }).catch((error) => {
        throw new Error(`${error.message}\n${pageErrors.join('\n')}`);
    });
    const errors = await page.evaluate(() => window.renderErrors);
    if (errors.length > 0) {
        throw new Error(`Diagram gagal dirender:\n${errors.join('\n')}`);
    }
    const diagramCount = await page.locator('.mermaid svg').count();
    await page.pdf({
        path,
        preferCSSPageSize: true,
        printBackground: true,
        outline: true,
        tagged: true,
        displayHeaderFooter: true,
        headerTemplate: '<span></span>',
        footerTemplate: `<div style="font-size:7.5px;width:100%;padding:0 13mm;display:flex;justify-content:space-between;color:#64748b;font-family:Helvetica,Arial,sans-serif">
            <span>Diagram Aplikasi Web Sanitra · versi ${generatedAt} · commit ${commit}</span>
            <span>Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span></span></div>`,
        margin: { top: '13mm', bottom: '15mm', left: '13mm', right: '13mm' },
    });
    await page.close();
    return diagramCount;
}

/** Cari halaman awal tiap bab lewat penanda tersembunyi "ZZBABnZZ" (macOS PDFKit). Null bila tidak tersedia. */
function chapterPages(pdfPath) {
    const script = `ObjC.import('PDFKit');
function run(argv) {
  const doc = $.PDFDocument.alloc.initWithURL($.NSURL.fileURLWithPath(argv[0]));
  const found = {};
  for (let i = 0; i < doc.pageCount; i++) {
    const text = doc.pageAtIndex(i).string.js || '';
    for (const match of text.matchAll(/ZZBAB(\\d+)ZZ/g)) { if (!found[match[1]]) { found[match[1]] = i + 1; } }
  }
  return JSON.stringify(found);
}`;
    try {
        return JSON.parse(execFileSync('osascript', ['-l', 'JavaScript', '-e', script, pdfPath]).toString());
    } catch {
        return null;
    }
}

const browser = await chromium.launch();
const scratch = mkdtempSync(join(tmpdir(), 'diagram-pdf-'));
try {
    const draft = join(scratch, 'draft.pdf');
    await render(browser, pageHtml(null), draft);
    const pages = chapterPages(draft);
    const diagramCount = await render(browser, pageHtml(pages), output);
    writeFileSync(join(scratch, 'done'), '');
    console.log(`${diagramCount} diagram dirender ke ${output}${pages ? '' : ' (daftar isi tanpa nomor halaman)'}`);
} finally {
    await browser.close();
    rmSync(scratch, { recursive: true, force: true });
}
