import { stat } from 'node:fs/promises';
import { expect, test, type Page } from '@playwright/test';
import { approvedOrder, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { addDays, chooseFullDate, createConstructionProject, createPlanningProject, finalizePlanning, planningItem, savePlanning } from '../helpers/planning-helpers';
import { selectOption } from '../../resources/master-resource';
import { visibleDialog } from '../helpers/quotation-helpers';

// Task konstruksi 06 §4 (paket C). Lulus 22 November 2026 (run penuh 2x).
// Prasyarat sama dengan konstruksi-planning.spec.ts.
// Tanggal seluruhnya di masa lalu agar hasil tidak bergantung hari test: periode 4 minggu yang berakhir
// lebih dari 4 minggu lalu. Contoh bisnis-type/konstruksi.md §4: tahap A bobot 40 (hari 1–14) dan
// B bobot 60 (hari 8–28); A dicentang di minggu ke-2.

const TERMS: [string, string, string][] = [['Termin Awal', '40', '10'], ['Pelunasan', '60', '100']];
const REMOVED = ['Galian Tanah', 'Bekisting & Pembesian', 'Coring', 'Instalasi MEP', 'Finishing',
  'Test & Commissioning', 'BAST I', 'Masa Pemeliharaan', 'BAST II'];

function weekRow(page: Page, label: string) {
  return page.locator('.sanitra-scurve-table tbody tr').filter({ has: page.locator('td', { hasText: new RegExp(`^${label}( ▶)?$`) }) }).first();
}

test.describe('Kurva S project Konstruksi', () => {
  test.beforeEach(({}, info) => {
    test.skip(info.project.name !== 'chromium-teknis');
  });
  test.describe.configure({ timeout: 240_000 });

  test('rencana vs realisasi per minggu dan unduh PDF', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const start = addDays(new Date(), -63);
      const end = addDays(start, 27);

      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createPlanningProject(ppic, order.url, start, end);

      // Sisakan dua tahap: Mobilisasi (A) dan Persiapan (B).
      for (const stage of REMOVED) {
        await planningItem(ppic, stage).getByRole('button', { name: /Hapus|Delete/ }).first().click();
      }
      await expect(ppic.locator('.fi-fo-repeater-item')).toHaveCount(2);
      const stageA = planningItem(ppic, 'Mobilisasi');
      const stageB = planningItem(ppic, 'Persiapan');
      await stageA.getByRole('spinbutton', { name: 'Bobot' }).fill('40');
      await stageB.getByRole('spinbutton', { name: 'Bobot' }).fill('60');
      await chooseFullDate(stageA, 'Mulai', start);
      await chooseFullDate(stageA, 'Selesai', addDays(start, 13));
      await chooseFullDate(stageB, 'Mulai', addDays(start, 7));
      await chooseFullDate(stageB, 'Selesai', end);
      await savePlanning(ppic);
      await finalizePlanning(ppic);

      // Teknis mencentang tahap A dengan tanggal di minggu ke-2 (hari ke-12).
      await page.goto(project);
      await page.getByRole('tab', { name: 'Tahap', exact: true }).click();
      await rowWith(page, 'Mobilisasi').getByRole('button', { name: 'Centang Selesai' }).click();
      const dialog = visibleDialog(page);
      await chooseFullDate(dialog, 'Tanggal Selesai', addDays(start, 11));
      // Tutup panel kalender agar tidak menutupi tombol submit.
      await dialog.getByRole('heading').first().click();
      await dialog.locator('button[type="submit"]').click();
      await expect(dialog).toBeHidden();

      await page.getByRole('link', { name: 'Kurva S' }).click();
      await expect(page).toHaveURL(/\/kurva-s$/);
      await expect(page.locator('canvas').first()).toBeVisible();

      // Project masih berjalan sehingga rentang diperpanjang sampai minggu ini; yang di-assert hanya M1–M4.
      const planned = ['20,00%', '60,00%', '80,00%', '100,00%'];
      const actual = ['0,00%', '40,00%', '40,00%', '40,00%'];
      for (let week = 1; week <= 4; week++) {
        const row = weekRow(page, `M${week}`);
        await expect(row.locator('td').nth(3)).toHaveText(planned[week - 1]);
        await expect(row.locator('td').nth(5)).toHaveText(actual[week - 1]);
      }
      await expect(weekRow(page, 'M2').locator('td').nth(6)).toHaveText('−20,00%');

      const downloadPromise = page.waitForEvent('download');
      await page.getByRole('button', { name: 'Unduh PDF' }).click();
      const download = await downloadPromise;
      expect(download.suggestedFilename()).toMatch(/^Kurva-S-PRO-.+\.pdf$/);
      const path = await download.path();
      expect((await stat(path)).size).toBeGreaterThan(0);
      // Simpan contoh PDF di folder hasil test ini agar grafiknya bisa dibuka manual.
      await download.saveAs(test.info().outputPath('Kurva-S-contoh.pdf'));
    } finally {
      await marketing.context().close();
      await ppic.context().close();
    }
  });

  test('tanpa planning final tidak ada Kurva S dan URL langsung 403', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const today = new Date();
      const start = new Date(today.getFullYear(), today.getMonth(), 5);
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createPlanningProject(ppic, order.url, start, addDays(start, 20));

      await ppic.goto(project);
      await expect(ppic.getByRole('link', { name: 'Kurva S' })).toHaveCount(0);
      const response = await ppic.goto(project + '/kurva-s');
      expect(response?.status()).toBe(403);
    } finally {
      await marketing.context().close();
      await ppic.context().close();
    }
  });

  test('periode kendala ditandai di tabel minggu dan daftar kendala', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createConstructionProject(ppic, order.url);

      // Teknis mencatat kendala hari ini pada Galian Tanah.
      await page.goto(project);
      await openTab(page, 'Kendala');
      await page.getByRole('button', { name: 'Catat Kendala' }).click();
      const dialog = visibleDialog(page);
      await selectOption(page, 'Tahap Terkait', '3. Galian Tanah');
      await dialog.getByRole('textbox', { name: 'Uraian Kendala' }).fill('Material besi terlambat datang.');
      await dialog.locator('button[type="submit"]').click();
      await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeVisible();

      // Minggu berjalan diberi penanda kendala; angka tidak berubah karena kendala hanya penanda.
      await page.goto(project + '/kurva-s');
      const currentWeek = page.locator('.sanitra-scurve-table tbody tr.is-current');
      await expect(currentWeek).toHaveCount(1);
      await expect(currentWeek).toHaveClass(/has-issue/);
      await expect(currentWeek).toContainText('Terkendala');
      await expect(page.getByText('Kendala project (penanda; tidak mengubah angka)')).toBeVisible();
      const issueRow = page.locator('.sanitra-scurve-table tbody tr').filter({ hasText: 'Material besi terlambat datang.' });
      await expect(issueRow).toContainText('Masih terbuka');
      await expect(issueRow).toContainText('Galian Tanah');
      await expect(issueRow).toContainText('1 hari');
      // Minggu tanpa kendala (M1, tanggal 5–11 bulan dasar) tidak ditandai, kecuali minggu itu adalah minggu berjalan.
      // Minggu berjalan selalu ada: constructionPeriod memakai bulan lalu bila hari ini tanggal 1–4.
      const firstWeek = weekRow(page, 'M1');
      if (!(await firstWeek.evaluate((row) => row.classList.contains('is-current')))) {
        await expect(firstWeek).not.toHaveClass(/has-issue/);
        await expect(firstWeek).not.toContainText('Terkendala');
      }

      // PPIC menyelesaikan kendala: daftar menampilkan tanggal selesai, bukan "Masih terbuka".
      await ppic.goto(project);
      await openTab(ppic, 'Kendala');
      await rowWith(ppic, 'Material besi terlambat datang.').getByRole('button', { name: 'Selesaikan', exact: true }).click();
      await visibleDialog(ppic).getByRole('textbox', { name: 'Catatan Penyelesaian' }).fill('Besi sudah tiba.');
      await visibleDialog(ppic).locator('button[type="submit"]').click();
      await openTab(ppic, 'Kendala');
      await expect(rowWith(ppic, 'Material besi terlambat datang.')).toContainText('Terselesaikan');

      await page.goto(project + '/kurva-s');
      const resolvedRow = page.locator('.sanitra-scurve-table tbody tr').filter({ hasText: 'Material besi terlambat datang.' });
      await expect(resolvedRow).not.toContainText('Masih terbuka');
      await expect(page.locator('.sanitra-scurve-table tbody tr.is-current')).toHaveClass(/has-issue/);
    } finally {
      await marketing.context().close();
      await ppic.context().close();
    }
  });
});
