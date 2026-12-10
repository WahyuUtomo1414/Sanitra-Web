import { expect, test, type Locator, type Page } from '@playwright/test';
import { corruptXlsx, editXlsx, writeXlsx, xlsxPayload } from '../../fixtures/xlsx';
import { approvedOrder, rolePage } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';
import { CONSTRUCTION_ORDER, addDays, constructionPeriod, createPlanningProject, submitDialog } from '../helpers/konstruksi-helpers';

// Import Excel planning Konstruksi, kasus negatif (ImportProjectPlanningService): file rusak, judul kolom salah,
// file kosong, dan isi salah per baris. File yang salah tidak pernah mengubah planning. Ditulis 5 Desember 2026.

/** Baris file Unduh Excel dari master tahap Konstruksi (ProjectSeeder): baris 1 judul, baris 2 = tahap 1, dst. */
const ROW = { stage1: 2, sub11: 3, stage3: 8, stage4: 9, stage5: 10, stage6: 11, sub72: 14, stage10: 19 };

function iso(date: Date): string {
  const pad = (value: number) => String(value).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

async function openImport(page: Page, file: Parameters<Page['setInputFiles']>[1]): Promise<Locator> {
  await page.getByRole('button', { name: 'Excel & Salin' }).click();
  await page.getByRole('menuitem', { name: 'Import Excel', exact: true }).click();
  const modal = visibleDialog(page);
  await expect(modal.getByRole('heading', { name: 'Import planning dari Excel' })).toBeVisible();
  // FilePond di modal baru harus siap dulu; file yang dipasang sebelum itu diabaikan.
  await expect(modal.locator('.filepond--drop-label')).toBeVisible();
  await modal.locator('input[type="file"]').setInputFiles(file);
  await expect(modal.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
  await submitDialog(page, modal, 'Periksa file');
  const preview = visibleDialog(page);
  await expect(preview.getByRole('heading', { name: 'Pratinjau import planning' })).toBeVisible();
  return preview;
}

/** Pratinjau berisi error: tombol Simpan tidak ada, ditutup, dan planning tetap seperti semula. */
async function expectRejected(page: Page, preview: Locator, messages: (string | RegExp)[]): Promise<void> {
  await expect(preview.getByText(/masalah\. Perbaiki file lalu import ulang; belum ada yang disimpan\./)).toBeVisible();
  for (const message of messages) {
    await expect(preview.getByText(message).first()).toBeVisible();
  }
  await expect(preview.getByRole('button', { name: 'Simpan, ganti isi planning' })).toHaveCount(0);
  // Tombol Tutup di footer (bukan ikon × di header).
  await preview.getByRole('button', { name: 'Tutup', exact: true }).last().click();
  await expect(preview).toBeHidden();
  await expect(page.getByText('11 tahap, 8 sub-pekerjaan')).toBeVisible();
  await expect(page.getByText('Galian Tanah').first()).toBeVisible();
}

test.describe('Planning Konstruksi: import Excel (negatif)', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis-konstruksi'));
  test.describe.configure({ timeout: 360_000 });

  test('file rusak, judul kolom salah, file kosong, dan isi salah ditolak tanpa mengubah planning', async ({ browser }, info) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const period = constructionPeriod();

    try {
      await createPlanningProject(ppic, (await approvedOrder(marketing, CONSTRUCTION_ORDER)).url);
      await expect(ppic.getByText('11 tahap, 8 sub-pekerjaan')).toBeVisible();

      // Planning baru belum dijadwalkan: tidak bisa difinalisasi.
      await expect(ppic.getByText('Belum bisa difinalisasi')).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Finalisasi', exact: true })).toHaveCount(0);

      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      const downloading = ppic.waitForEvent('download');
      await ppic.getByRole('menuitem', { name: 'Unduh Excel', exact: true }).click();
      const original = info.outputPath('planning.xlsx');
      await (await downloading).saveAs(original);
      await ppic.keyboard.press('Escape');

      // Negatif: berekstensi .xlsx tetapi isinya bukan Excel → ditolak validasi tipe file, pratinjau tidak dibuka.
      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      await ppic.getByRole('menuitem', { name: 'Import Excel', exact: true }).click();
      const upload = visibleDialog(ppic);
      await expect(upload.locator('.filepond--drop-label')).toBeVisible();
      await upload.locator('input[type="file"]').setInputFiles(corruptXlsx());
      await expect(upload.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
      await upload.getByRole('button', { name: 'Periksa file' }).click();
      await expect(upload.getByText('File harus berformat Excel .xlsx. Pakai file dari tombol Unduh Excel (bukan .xls atau .csv).')).toBeVisible();
      await expect(ppic.getByRole('heading', { name: 'Pratinjau import planning' })).toHaveCount(0);
      await upload.getByRole('button', { name: 'Batal', exact: true }).click();

      // Negatif: judul kolom diubah.
      await expectRejected(ppic, await openImport(ppic, xlsxPayload(editXlsx(original, info.outputPath('judul.xlsx'), { A1: 'Nomor' }))),
        ['Judul kolom harus: No, Nama, Bobot, Mulai, Selesai, Poin Pekerjaan, Catatan.']);

      // Negatif: hanya judul kolom, tanpa tahap.
      await expectRejected(ppic, await openImport(ppic, xlsxPayload(writeXlsx(info.outputPath('kosong.xlsx'), [['No', 'Nama', 'Bobot', 'Mulai', 'Selesai', 'Poin', 'Catatan']]))),
        ['File tidak berisi tahap.']);

      // Negatif: isi salah di beberapa baris sekaligus; semua kesalahan dilaporkan dengan nomor baris Excel.
      const invalid = editXlsx(original, info.outputPath('isi-salah.xlsx'), {
        [`C${ROW.stage3}`]: '150',
        [`C${ROW.sub11}`]: '10',
        [`D${ROW.stage4}`]: '2020-01-01',
        [`D${ROW.stage5}`]: iso(addDays(period.start, 10)),
        [`E${ROW.stage5}`]: iso(addDays(period.start, 2)),
        [`D${ROW.stage6}`]: '31/02/2026',
        [`A${ROW.sub72}`]: '7.5',
        [`B${ROW.stage10}`]: '',
      });
      await expectRejected(ppic, await openImport(ppic, xlsxPayload(invalid)), [
        `Baris ${ROW.stage3} (3): Bobot tahap harus bilangan bulat 1–100.`,
        `Baris ${ROW.sub11} (1.1): Bobot sub-pekerjaan dikosongkan (dihitung otomatis dari tahap).`,
        `Baris ${ROW.stage4} (4): Mulai di luar periode project.`,
        `Baris ${ROW.stage5} (5): Selesai sebelum Mulai.`,
        `Baris ${ROW.stage6} (6): Mulai harus tanggal, contoh 05/12/2026 (tanggal/bulan/tahun).`,
        `Baris ${ROW.sub72} (7.5): No tidak urut: seharusnya 7.2.`,
        `Baris ${ROW.stage10} (10): Nama wajib diisi.`,
        /Total bobot tahap \d+%, harus 100%\./,
      ]);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('akses: hanya PPIC yang bisa import dan salin, Teknis dan Marketing hanya melihat dan mengunduh', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const teknis = await rolePage(browser, 'teknisKonstruksi');

    try {
      const project = await createPlanningProject(ppic, (await approvedOrder(marketing, CONSTRUCTION_ORDER)).url);
      await expect(ppic.getByRole('button', { name: 'Excel & Salin' })).toBeVisible();

      for (const viewer of [teknis, marketing]) {
        const response = await viewer.goto(`${project}/planning`);
        if (response?.status() === 403) {
          continue;
        }
        await expect(viewer.getByRole('heading', { name: 'Tahap & jadwal' })).toBeVisible();
        // Unduh Excel boleh untuk yang bisa melihat planning; Import dan Salin hanya untuk PPIC.
        await viewer.getByRole('button', { name: 'Excel & Salin' }).click();
        await expect(viewer.getByRole('menuitem', { name: 'Unduh Excel', exact: true })).toBeVisible();
        await expect(viewer.getByRole('menuitem', { name: 'Import Excel', exact: true })).toHaveCount(0);
        await expect(viewer.getByRole('menuitem', { name: 'Salin dari Project Lain', exact: true })).toHaveCount(0);
        await viewer.keyboard.press('Escape');
        await expect(viewer.getByRole('button', { name: 'Finalisasi', exact: true })).toHaveCount(0);
      }
    } finally {
      await Promise.all([marketing, ppic, teknis].map((role) => role.context().close()));
    }
  });
});
