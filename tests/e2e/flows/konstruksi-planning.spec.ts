import { expect, test } from '@playwright/test';
import { approvedOrder, openTab, rolePage, rowWith } from './project-helpers';
import { addDays, createPlanningProject, finalizePlanning, planningFlagOn, planningItem, savePlanning, chooseFullDate } from './planning-helpers';

// Task konstruksi 06 §3 (paket B). Ditulis 21 November 2026, BELUM PERNAH DIJALANKAN.
// Butuh: migration planning, StatusSeeder, shield:generate + RoleSeeder (ManagePlanning), dan server E2E dengan
// SANITRA_FEATURE_CONSTRUCTION_PLANNING=true. Tanpa flag, seluruh spec dilewati.

const STAGES = ['Mobilisasi', 'Persiapan', 'Galian Tanah', 'Bekisting & Pembesian', 'Coring', 'Instalasi MEP',
  'Finishing', 'Test & Commissioning', 'BAST I', 'Masa Pemeliharaan', 'BAST II'];
const TERMS: [string, string, string][] = [['Termin Awal', '40', '10'], ['Pelunasan', '60', '100']];

test.describe('Planning project Konstruksi', () => {
  test.beforeEach(({}, info) => {
    test.skip(info.project.name !== 'chromium-teknis');
    test.skip(!planningFlagOn, 'Flag SANITRA_FEATURE_CONSTRUCTION_PLANNING tidak menyala di server E2E.');
  });
  test.describe.configure({ timeout: 240_000 });

  test('draft, daftar masalah, finalisasi, lalu struktur tahap terkunci', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');

    try {
      // Periode project di bulan berjalan, sehingga kalender langsung membuka bulan yang benar.
      const today = new Date();
      const start = new Date(today.getFullYear(), today.getMonth(), 5);
      const end = new Date(today.getFullYear(), today.getMonth(), 25);

      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createPlanningProject(ppic, order.url, start, end);

      await expect(ppic.getByText('Draft', { exact: true }).first()).toBeVisible();
      await expect(ppic.locator('.fi-fo-repeater-item')).toHaveCount(STAGES.length);
      await expect(ppic.getByText('Tahap 1 belum punya tanggal.')).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Finalisasi', exact: true })).toHaveCount(0);

      // Total bobot 95: draf tetap bisa disimpan, daftar masalah menyebut total bobot.
      await planningItem(ppic, 'Mobilisasi').getByRole('spinbutton', { name: 'Bobot' }).fill('1');
      await planningItem(ppic, 'Persiapan').getByRole('spinbutton', { name: 'Bobot' }).fill('4');
      await savePlanning(ppic);
      await expect(ppic.getByText('Total bobot 95%, harus 100%.')).toBeVisible();

      // DatePicker dibatasi periode project: tanggal sebelum tanggal mulai tidak bisa dipilih.
      // (Isi manual di luar periode ditolak SaveProjectPlanningService; jalur itu tidak bisa dipicu dari UI.)
      const firstItem = planningItem(ppic, 'Mobilisasi');
      const startLabel = await firstItem.locator('label', { hasText: 'Mulai' }).first().getAttribute('for');
      await ppic.locator(`[id="${startLabel}"]`).click();
      await expect(firstItem.getByRole('grid').getByRole('option', { name: '1', exact: true })).toHaveClass(/fi-disabled/);
      await ppic.keyboard.press('Escape');

      // Lengkapi: bobot kembali 100 dan semua tahap bertanggal 5–25.
      await planningItem(ppic, 'Mobilisasi').getByRole('spinbutton', { name: 'Bobot' }).fill('5');
      await planningItem(ppic, 'Persiapan').getByRole('spinbutton', { name: 'Bobot' }).fill('5');
      for (const stage of STAGES) {
        const item = planningItem(ppic, stage);
        await chooseFullDate(item, 'Mulai', start);
        await chooseFullDate(item, 'Selesai', end);
      }
      await savePlanning(ppic);
      await expect(ppic.getByText('Siap difinalisasi')).toBeVisible();

      await finalizePlanning(ppic);
      await expect(ppic).toHaveURL(project);
      await openTab(ppic, 'Tahap');
      for (const stage of STAGES) {
        await expect(rowWith(ppic, stage)).toBeVisible();
      }
      await expect(ppic.getByRole('button', { name: 'Sunting Struktur Tahap' })).toHaveCount(0);
      await expect(ppic.getByRole('button', { name: 'Atur Urutan Tahap' })).toHaveCount(0);
      await openTab(ppic, 'Log Monitoring');
      await expect(ppic.getByText('Finalisasi Planning').first()).toBeVisible();

      // Halaman Planning read-only setelah Final.
      await ppic.goto(project + '/planning');
      await expect(ppic.getByText('Final', { exact: true }).first()).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Simpan Draft', exact: true })).toHaveCount(0);
      await expect(ppic.getByRole('button', { name: 'Finalisasi', exact: true })).toHaveCount(0);

      // Role tanpa ManagePlanning: bisa membuka, tanpa tombol kelola.
      for (const viewer of [marketing, finance, page]) {
        await viewer.goto(project);
        await viewer.getByRole('link', { name: /Planning \(Final\)/ }).click();
        await expect(viewer).toHaveURL(/\/planning$/);
        await expect(viewer.getByRole('button', { name: 'Simpan Draft', exact: true })).toHaveCount(0);
        await expect(viewer.getByRole('button', { name: 'Finalisasi', exact: true })).toHaveCount(0);
      }
    } finally {
      await marketing.context().close();
      await ppic.context().close();
      await finance.context().close();
    }
  });

  test('project Konstruksi berplanning Draft belum punya tahap pelaksanaan', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const today = new Date();
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createPlanningProject(ppic, order.url,
        new Date(today.getFullYear(), today.getMonth(), 5), addDays(new Date(today.getFullYear(), today.getMonth(), 5), 20));

      await ppic.goto(project);
      await expect(ppic.getByText('Planning belum difinalisasi. Tahap pelaksanaan dibuat setelah planning final.')).toBeVisible();
      await openTab(ppic, 'Tahap');
      await expect(ppic.getByText('Belum ada tahap pelaksanaan')).toBeVisible();
      await expect(ppic.getByRole('link', { name: 'Buka Planning' })).toBeVisible();
      await expect(ppic.getByRole('link', { name: 'Kurva S' })).toHaveCount(0);
    } finally {
      await marketing.context().close();
      await ppic.context().close();
    }
  });
});
