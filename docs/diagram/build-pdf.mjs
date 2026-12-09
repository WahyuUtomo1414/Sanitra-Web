// Mencetak PDF diagram dari file Markdown di folder ini. Markdown tetap sumbernya di repo; PDF tidak disimpan di repo,
// melainkan di folder Berkas proyek (di luar repo): Berkas/UML/UML Terbaru <tanggal>/Sanitra_Diagram_UML_<tanggal>.pdf.
// Pakai: node docs/diagram/build-pdf.mjs [path-output.pdf]
// Butuh Playwright (devDependency repo) dan koneksi internet untuk memuat marked dan Mermaid dari CDN.
// Tidak menyentuh database atau server aplikasi.

import { mkdirSync, readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const folder = dirname(fileURLToPath(import.meta.url));
const today = new Date().toLocaleDateString('sv-SE');
const output = resolve(process.argv[2] ?? join(folder, '../../../Berkas/UML', `UML Terbaru ${today}`, `Sanitra_Diagram_UML_${today}.pdf`));
mkdirSync(dirname(output), { recursive: true });
const documents = [
    ['erd.md', 'ERD'],
    ['use-case.md', 'Use Case per Role'],
    ['activity.md', 'Activity Diagram Alur Bisnis'],
    ['state.md', 'State Diagram Status'],
    ['sequence.md', 'Sequence Diagram'],
    ['selisih.md', 'Selisih Diagram Lama vs Aplikasi'],
];

const sources = documents.map(([file, title]) => ({ file, title, markdown: readFileSync(join(folder, file), 'utf8') }));
const generatedAt = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

const html = `<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Diagram Aplikasi Web Sanitra</title>
<style>
  @page { size: A4 landscape; margin: 14mm 12mm 16mm; }
  body { font-family: -apple-system, "Segoe UI", Helvetica, Arial, sans-serif; font-size: 10pt; color: #1f2328; line-height: 1.45; }
  h1 { font-size: 18pt; border-bottom: 2px solid #1f6feb; padding-bottom: 4px; margin-top: 0; }
  h2 { font-size: 13pt; margin-top: 18px; break-after: avoid; }
  h3 { font-size: 11pt; break-after: avoid; }
  section.doc { break-before: page; }
  table { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 8.5pt; }
  th, td { border: 1px solid #d0d7de; padding: 3px 6px; vertical-align: top; text-align: left; }
  th { background: #f3f6f9; }
  tr { break-inside: avoid; }
  code { font-family: Menlo, Consolas, monospace; font-size: 8.5pt; background: #f3f4f6; padding: 0 3px; border-radius: 3px; }
  pre code { display: block; padding: 6px; }
  .mermaid { text-align: center; margin: 10px 0; break-inside: avoid; }
  .mermaid svg { max-width: 100% !important; max-height: 150mm; height: auto; }
  .diagram-block { break-inside: avoid; }
  @page tall { size: A4 portrait; margin: 12mm 10mm 16mm; }
  .diagram-block.tall { page: tall; break-before: page; break-after: page; }
  .diagram-block.tall .mermaid svg { max-height: 225mm; }
  .cover { height: 170mm; display: flex; flex-direction: column; justify-content: center; }
  .cover h1 { font-size: 26pt; border: none; }
  .cover p { font-size: 12pt; color: #57606a; margin: 2px 0; }
  .toc li { font-size: 12pt; margin: 4px 0; }
</style></head>
<body>
  <div class="cover">
    <h1>Diagram Aplikasi Web Sanitra</h1>
    <p>PT Sanitra Sapta Utama</p>
    <p>Dicetak ${generatedAt} dari docs/diagram (sumber: kode aplikasi)</p>
    <ol class="toc">${sources.map((source) => `<li>${source.title}</li>`).join('')}</ol>
  </div>
  <div id="content"></div>
  <script type="module">
    import { marked } from 'https://cdn.jsdelivr.net/npm/marked@15/lib/marked.esm.js';
    import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.esm.min.mjs';
    const sources = ${JSON.stringify(sources)};
    const content = document.getElementById('content');
    for (const source of sources) {
      const section = document.createElement('section');
      section.className = 'doc';
      section.innerHTML = marked.parse(source.markdown);
      content.appendChild(section);
    }
    for (const code of document.querySelectorAll('code.language-mermaid')) {
      const diagram = document.createElement('div');
      diagram.className = 'mermaid';
      diagram.textContent = code.textContent;
      code.parentElement.replaceWith(diagram);
      const heading = diagram.previousElementSibling;
      if (heading && /^H[1-4]$/.test(heading.tagName)) {
        const block = document.createElement('div');
        block.className = 'diagram-block';
        heading.before(block);
        const sectionHeading = block.previousElementSibling;
        if (heading.tagName === 'H3' && sectionHeading && /^H[12]$/.test(sectionHeading.tagName)) {
          block.prepend(sectionHeading);
        }
        block.append(heading, diagram);
      }
    }
    for (const link of document.querySelectorAll('a')) {
      link.removeAttribute('href');
    }
    mermaid.initialize({ startOnLoad: false, theme: 'default', securityLevel: 'strict', flowchart: { htmlLabels: true } });
    window.renderErrors = [];
    for (const diagram of document.querySelectorAll('.mermaid')) {
      try { await mermaid.parse(diagram.textContent); } catch (error) { window.renderErrors.push(String(error.message ?? error).slice(0, 300)); }
    }
    try {
      await mermaid.run({ querySelector: '.mermaid' });
    } catch (error) {
      window.renderErrors.push(String(error.message ?? error).slice(0, 300));
    }
    for (const block of document.querySelectorAll('.diagram-block')) {
      const svg = block.querySelector('svg');
      const box = svg?.viewBox?.baseVal;
      if (box && box.height / box.width > 1.15) {
        block.classList.add('tall');
      }
    }
    window.renderDone = true;
  </script>
</body></html>`;

const browser = await chromium.launch();
try {
    const page = await browser.newPage();
    const pageErrors = [];
    page.on('pageerror', (error) => pageErrors.push(error.message));
    page.on('console', (message) => message.type() === 'error' && pageErrors.push(message.text()));
    await page.setContent(html, { waitUntil: 'networkidle' });
    await page.waitForFunction(() => window.renderDone === true, null, { timeout: 30000 }).catch((error) => {
        throw new Error(`${error.message}\n${pageErrors.join('\n')}`);
    });
    const errors = await page.evaluate(() => window.renderErrors);
    if (errors.length > 0) {
        throw new Error(`Diagram gagal dirender:\n${errors.join('\n')}`);
    }
    const diagramCount = await page.locator('.mermaid svg').count();
    await page.pdf({
        path: output,
        preferCSSPageSize: true,
        printBackground: true,
        displayHeaderFooter: true,
        headerTemplate: '<span></span>',
        footerTemplate: '<div style="font-size:8px;width:100%;text-align:center;color:#57606a">Diagram Aplikasi Web Sanitra · Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span></div>',
        margin: { top: '14mm', bottom: '16mm', left: '12mm', right: '12mm' },
    });
    console.log(`${diagramCount} diagram dirender ke ${output}`);
} finally {
    await browser.close();
}
