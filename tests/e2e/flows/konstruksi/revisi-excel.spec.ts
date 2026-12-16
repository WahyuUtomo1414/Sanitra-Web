import { expect, test } from '@playwright/test';
import { writeXlsx, xlsxPayload } from '../../fixtures/xlsx';
import { selectOption } from '../../resources/master-resource';
import { createInvoice, expectTerm, payInvoice } from '../helpers/konsultan-helpers';
import { approvedOrder, openTab, rolePage } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';
import {
  CONSTRUCTION_ORDER, LEAF_NUMBERS, checkLeaf, createConstructionProject, createPlanningProject, expectProgress, finalizePlanning,
  planningRow, rowAction, stageBox, submitDialog, tableRow,
} from '../helpers/konstruksi-helpers';

// Kemudahan input planning (paket 06): unduh/import Excel, salin dari project lain, dan revisi planning.

test.describe('Planning Konstruksi: Excel, salin, dan revisi', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis-konstruksi'));
  test.describe.configure({ timeout: 360_000 });

  test('unduh Excel, import ulang lewat pratinjau, lalu salin ke project lain', async ({ browser }, info) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const source = await createPlanningProject(ppic, (await approvedOrder(marketing, CONSTRUCTION_ORDER)).url);

      // Ubah planning sumber supaya hasil salin bisa dibedakan dari master.
      const dialog = await rowAction(ppic, '3', 'Sub');
      await dialog.getByRole('textbox', { name: 'Nama Sub-pekerjaan' }).fill('Galian manual');
      await submitDialog(ppic, dialog, 'Simpan');
      await expect(planningRow(ppic, '3.1')).toContainText('Galian manual');

      // Unduh Excel.
      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      const downloading = ppic.waitForEvent('download');
      await ppic.getByRole('menuitem', { name: 'Unduh Excel', exact: true }).click();
      const download = await downloading;
      expect(download.suggestedFilename()).toMatch(/^planning-pro\d+-v1\.xlsx$/);
      const file = info.outputPath('planning.xlsx');
      await download.saveAs(file);

      // Import file yang sama: pratinjau tanpa error, lalu simpan.
      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      await ppic.getByRole('menuitem', { name: 'Import Excel', exact: true }).click();
      let modal = visibleDialog(ppic);
      await expect(modal.getByRole('heading', { name: 'Import planning dari Excel' })).toBeVisible();
      await modal.locator('input[type="file"]').setInputFiles(file);
      // Tunggu FilePond selesai mengunggah sebelum submit.
      await expect(modal.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
      await submitDialog(ppic, modal, 'Periksa file');
      modal = visibleDialog(ppic);
      await expect(modal.getByRole('heading', { name: 'Pratinjau import planning' })).toBeVisible();
      await expect(modal).toContainText('Galian manual');
      await submitDialog(ppic, modal, 'Simpan, ganti isi planning');
      await expect(ppic.getByText('20 baris planning diimport.').last()).toBeVisible();
      await expect(planningRow(ppic, '3.1')).toContainText('Galian manual');
      await expect(ppic.getByText('11 tahap, 9 sub-pekerjaan')).toBeVisible();

      // Judul halaman Planning: "Planning — {kode} {nama project}"; label opsi sumber: "{kode} · {nama}".
      const sourceTitle = (await ppic.getByRole('heading', { level: 1 }).innerText()).replace(/^Planning — /, '');
      const sourceOption = sourceTitle.replace(/^(\S+) /, '$1 · ');
      expect(source).toMatch(/\/projects\/\d+$/);

      // Project lain menyalin planning sumber: isi Draft diganti seluruhnya.
      await createPlanningProject(ppic, (await approvedOrder(marketing, CONSTRUCTION_ORDER)).url);
      await expect(planningRow(ppic, '3.1')).toHaveCount(0);
      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      await ppic.getByRole('menuitem', { name: 'Salin dari Project Lain', exact: true }).click();
      modal = visibleDialog(ppic);
      await selectOption(ppic, 'Project sumber', sourceOption);
      await submitDialog(ppic, modal, 'Salin dan ganti');
      await expect(ppic.getByText('20 baris planning disalin.').last()).toBeVisible();
      await expect(planningRow(ppic, '3.1')).toContainText('Galian manual');
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('sub-pekerjaan ke-10 tetap bernomor 1.10 setelah diunduh dan diimport ulang', async ({ browser }, info) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const importFile = async (path: string) => {
      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      await ppic.getByRole('menuitem', { name: 'Import Excel', exact: true }).click();
      const upload = visibleDialog(ppic);
      await expect(upload.locator('.filepond--drop-label')).toBeVisible();
      await upload.locator('input[type="file"]').setInputFiles(xlsxPayload(path));
      await expect(upload.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
      await submitDialog(ppic, upload, 'Periksa file');
      const preview = visibleDialog(ppic);
      await expect(preview.getByText('File valid: 1 tahap, 10 sub-pekerjaan, total bobot 100%.', { exact: false })).toBeVisible();
      await submitDialog(ppic, preview, 'Simpan, ganti isi planning');
      await expect(planningRow(ppic, '1.10')).toContainText('Pekerjaan 10');
    };

    try {
      await createPlanningProject(ppic, (await approvedOrder(marketing, CONSTRUCTION_ORDER)).url);
      await importFile(writeXlsx(info.outputPath('sepuluh-sub.xlsx'), [
        ['No', 'Nama', 'Bobot', 'Mulai', 'Selesai', 'Poin', 'Catatan'],
        ['1', 'Persiapan', '100', null, null, null, null],
        ...Array.from({ length: 10 }, (_, index) => [`1.${index + 1}`, `Pekerjaan ${index + 1}`, null, null, null, null, null]),
      ]));

      await ppic.reload();
      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      const downloading = ppic.waitForEvent('download');
      await ppic.getByRole('menuitem', { name: 'Unduh Excel', exact: true }).click();
      const file = info.outputPath('unduhan.xlsx');
      await (await downloading).saveAs(file);
      await ppic.keyboard.press('Escape');
      await importFile(file);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('revisi planning mempertahankan centang dan menambah sub-pekerjaan baru', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createConstructionProject(ppic, order.url);

      await page.goto(project);
      await openTab(page, 'Tahap');
      await checkLeaf(page, '1.1');
      await expectProgress(page, 2.5, 1, LEAF_NUMBERS.length);

      // Buat revisi: alasan wajib.
      await ppic.goto(project + '/planning');
      await ppic.getByRole('button', { name: 'Buat Revisi', exact: true }).click();
      const modal = visibleDialog(ppic);
      await expect(modal.getByRole('heading', { name: 'Buat revisi planning versi 2' })).toBeVisible();
      await modal.getByRole('button', { name: 'Buat revisi' }).click();
      await expect(visibleDialog(ppic).getByRole('heading').first()).toBeVisible();
      await modal.getByRole('textbox', { name: 'Alasan revisi' }).fill('Klien minta galian manual.');
      await submitDialog(ppic, modal, 'Buat revisi');
      await expect(ppic.getByText('Revisi planning dibuat. Ubah lalu finalisasi.').last()).toBeVisible();
      await expect(ppic.getByText('Draft · versi 2')).toBeVisible();
      await expect(ppic.getByText('Klien minta galian manual.')).toBeVisible();

      // Tambah sub di revisi (tanggal mengikuti tahap induknya), lalu finalisasi.
      const sub = await rowAction(ppic, '3', 'Sub');
      await sub.getByRole('textbox', { name: 'Nama Sub-pekerjaan' }).fill('Galian manual');
      await submitDialog(ppic, sub, 'Simpan');
      await expect(planningRow(ppic, '3.1')).toContainText('Galian manual');
      await expect(ppic.getByText('Siap difinalisasi')).toBeVisible();
      await finalizePlanning(ppic);

      // Tahap pelaksanaan disesuaikan: 1.1 tetap selesai, 3.1 baru belum.
      await page.goto(project);
      await expect(page.getByText(/Revisi planning versi 2 masih Draft/)).toHaveCount(0);
      await openTab(page, 'Tahap');
      await expectProgress(page, 2.5, 1, LEAF_NUMBERS.length);
      await expect(stageBox(page, '1.1')).toHaveAttribute('aria-checked', 'true');
      await expect(tableRow(page, '3.1')).toContainText('Galian manual');
      await checkLeaf(page, '3.1');
      await expectProgress(page, 12.5, 2, LEAF_NUMBERS.length);

      // Kurva S menampilkan rencana awal (v1) sebagai pembanding. Legenda Chart.js digambar di canvas, jadi
      // yang diperiksa adalah data dataset yang dikirim widget ke halaman.
      await page.goto(project + '/kurva-s');
      await page.waitForLoadState('networkidle');
      expect(await page.content()).toContain('Rencana awal (v1)');
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('revisi yang menurunkan progres di bawah termin Lunas ditolak saat finalisasi', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createConstructionProject(ppic, order.url);

      // Mobilisasi (5%) dan tahap 2 (5%), masing-masing 2 sub × 2,5%: progres 10% = threshold Termin Awal.
      await page.goto(project);
      await openTab(page, 'Tahap');
      for (const number of ['1.1', '1.2', '2.1', '2.2']) {
        await checkLeaf(page, number);
      }
      await expectProgress(page, 10, 4, LEAF_NUMBERS.length);
      await expectTerm(finance, order.url, 'Termin Awal', 'Siap Ditagih');
      await payInvoice(finance, await createInvoice(finance, order.url, 'Termin Awal'));
      await expectTerm(finance, order.url, 'Termin Awal', 'Lunas');

      // Revisi menambah sub ketiga di Mobilisasi. Bobot tahap tidak berubah (lolos kunci tagihan), tetapi dibagi tiga:
      // 1.1 dan 1.2 tinggal 1,67% sehingga progres turun ke bawah 10%.
      await ppic.goto(project + '/planning');
      await ppic.getByRole('button', { name: 'Buat Revisi', exact: true }).click();
      const modal = visibleDialog(ppic);
      await modal.getByRole('textbox', { name: 'Alasan revisi' }).fill('Tambah pekerjaan mobilisasi.');
      await submitDialog(ppic, modal, 'Buat revisi');
      await expect(ppic.getByText('Draft · versi 2')).toBeVisible();
      const sub = await rowAction(ppic, '1', 'Sub');
      await sub.getByRole('textbox', { name: 'Nama Sub-pekerjaan' }).fill('Pagar sementara');
      await submitDialog(ppic, sub, 'Simpan');
      await expect(planningRow(ppic, '1.3')).toContainText('Pagar sementara');

      await ppic.waitForLoadState('networkidle');
      await ppic.getByRole('button', { name: 'Finalisasi', exact: true }).click();
      await visibleDialog(ppic).getByRole('button', { name: /Konfirmasi|Confirm/ }).click();
      await expect(ppic.getByText(/Termin dengan progres 10% sudah lunas, sehingga progres project tidak boleh turun di bawah 10%/).first()).toBeVisible();
      await expect(ppic).toHaveURL(/\/planning$/);

      // Tidak ada yang berubah: revisi tetap Draft, tahap pelaksanaan dan progres seperti sebelumnya.
      await ppic.goto(project + '/planning');
      await expect(ppic.getByText('Draft · versi 2')).toBeVisible();
      await page.goto(project);
      await openTab(page, 'Tahap');
      await expectProgress(page, 10, 4, LEAF_NUMBERS.length);
      await expect(tableRow(page, '1.3')).toHaveCount(0);
    } finally {
      await Promise.all([marketing, ppic, finance].map((role) => role.context().close()));
    }
  });
});
