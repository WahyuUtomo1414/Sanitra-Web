import { expect, test } from '@playwright/test';
import { approvedOrder, chooseDate, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { addDays, createConstructionProject, createPlanningProject, finalizePlanning, planningItem, savePlanning, chooseFullDate } from '../helpers/planning-helpers';

// Task konstruksi 06 §3 (paket B). Lulus 22 November 2026 (run penuh 2x).
// Butuh: migration planning, StatusSeeder, shield:generate + RoleSeeder (ManagePlanning).

const STAGES = ['Mobilisasi', 'Persiapan', 'Galian Tanah', 'Bekisting & Pembesian', 'Coring', 'Instalasi MEP',
  'Finishing', 'Test & Commissioning', 'BAST I', 'Masa Pemeliharaan', 'BAST II'];
const TERMS: [string, string, string][] = [['Termin Awal', '40', '10'], ['Pelunasan', '60', '100']];

test.describe('Planning project Konstruksi', () => {
  test.beforeEach(({}, info) => {
    test.skip(info.project.name !== 'chromium-teknis');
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

  test('tambah tahap baru dan ubah urutan sebelum finalisasi', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const today = new Date();
      const start = new Date(today.getFullYear(), today.getMonth(), 5);
      const end = new Date(today.getFullYear(), today.getMonth(), 25);
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createPlanningProject(ppic, order.url, start, end);

      // Sisakan Mobilisasi dan Persiapan, lalu tambah satu tahap baru di akhir.
      for (const stage of STAGES.slice(2)) {
        await planningItem(ppic, stage).getByRole('button', { name: /Hapus|Delete/ }).first().click();
      }
      await expect(ppic.locator('.fi-fo-repeater-item')).toHaveCount(2);
      await ppic.getByRole('button', { name: 'Tambah Tahap', exact: true }).click();
      await expect(ppic.locator('.fi-fo-repeater-item')).toHaveCount(3);
      const added = ppic.locator('.fi-fo-repeater-item').nth(2);
      await added.getByRole('textbox', { name: 'Nama Tahap' }).fill('Uji Tanah');
      await added.getByRole('spinbutton', { name: 'Bobot' }).fill('30');
      await planningItem(ppic, 'Mobilisasi').getByRole('spinbutton', { name: 'Bobot' }).fill('40');
      await planningItem(ppic, 'Persiapan').getByRole('spinbutton', { name: 'Bobot' }).fill('30');
      for (const stage of ['Mobilisasi', 'Persiapan', 'Uji Tanah']) {
        const item = planningItem(ppic, stage);
        await chooseFullDate(item, 'Mulai', start);
        await chooseFullDate(item, 'Selesai', end);
      }
      await savePlanning(ppic);
      await expect(ppic.getByText('Siap difinalisasi')).toBeVisible();
      await expect(ppic.locator('.fi-fo-repeater-item').nth(2)).toContainText('3. Uji Tanah — 30%');

      // Seret "Uji Tanah" ke urutan pertama lewat pegangan drag repeater, lalu simpan.
      const items = ppic.locator('.fi-fo-repeater-item');
      await ppic.waitForLoadState('networkidle');
      // Item terbuka terlalu tinggi sehingga sumber dan tujuan tidak muat satu layar: sembunyikan semua item dulu.
      // SortableJS butuh gerakan mouse bertahap; dragTo satu langkah tidak memicu pengurutan.
      await ppic.getByRole('button', { name: 'Sembunyikan semua', exact: true }).click();
      await expect.poll(async () => (await items.nth(2).boundingBox())?.height ?? 999).toBeLessThan(120);
      await items.nth(0).scrollIntoViewIfNeeded();
      const source = await items.nth(2).locator('[x-sortable-handle]').boundingBox();
      const target = await items.nth(0).locator('[x-sortable-handle]').boundingBox();
      if (source === null || target === null) {
        throw new Error('Pegangan drag repeater tidak ditemukan.');
      }
      await ppic.mouse.move(source.x + source.width / 2, source.y + source.height / 2);
      await ppic.mouse.down();
      await ppic.mouse.move(source.x + source.width / 2, source.y - 10, { steps: 5 });
      await ppic.mouse.move(target.x + target.width / 2, target.y + 2, { steps: 25 });
      await ppic.mouse.move(target.x + target.width / 2, target.y - 4, { steps: 5 });
      await ppic.waitForTimeout(300);
      await ppic.mouse.up();
      await expect(items.nth(0)).toContainText('Uji Tanah');
      await ppic.waitForLoadState('networkidle');
      // Toast "Planning disimpan." dari simpanan pertama bisa masih tampil; tunggu hilang agar savePlanning
      // benar-benar menunggu simpanan kedua, lalu tunggu request selesai sebelum memuat ulang.
      await expect(ppic.getByText('Planning disimpan.')).toHaveCount(0, { timeout: 15_000 });
      await savePlanning(ppic);
      await ppic.waitForLoadState('networkidle');
      await ppic.reload();
      await expect(ppic.locator('.fi-fo-repeater-item').nth(0)).toContainText('1. Uji Tanah — 30%');
      await expect(ppic.locator('.fi-fo-repeater-item').nth(1)).toContainText('2. Mobilisasi — 40%');

      // Finalisasi: tahap pelaksanaan mengikuti urutan dan tahap baru planning.
      await finalizePlanning(ppic);
      await expect(ppic).toHaveURL(project);
      await openTab(ppic, 'Tahap');
      const rows = ppic.getByRole('tabpanel').getByRole('row').filter({ has: ppic.getByRole('button', { name: 'Centang Selesai' }) });
      await expect(rows).toHaveCount(3);
      await expect(rows.nth(0)).toContainText('Uji Tanah');
      await expect(rows.nth(1)).toContainText('Mobilisasi');
      await expect(rows.nth(2)).toContainText('Persiapan');
    } finally {
      await marketing.context().close();
      await ppic.context().close();
    }
  });

  test('ubah periode project tidak boleh membuat tahap planning keluar periode', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      // Semua tahap planning bertanggal 5–25 bulan dasar (constructionPeriod); kalender Edit membuka bulan itu.
      const project = await createConstructionProject(ppic, order.url);

      // Tanggal mulai digeser ke 10: tahap 1 (mulai 5) jatuh di luar periode, ditolak.
      await ppic.goto(project + '/edit');
      await chooseDate(ppic, 'Tanggal Mulai', '10');
      await ppic.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(ppic.getByText('Periode baru membuat tahap planning ke-1 (Mobilisasi) berada di luar periode project.')).toBeVisible();
      await expect(ppic.getByText('Data berhasil disimpan')).toHaveCount(0);

      // Periode diperlebar (mulai 1) tetap boleh.
      await ppic.goto(project + '/edit');
      await chooseDate(ppic, 'Tanggal Mulai', '1');
      await ppic.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(ppic.getByText('Periode baru membuat tahap planning')).toHaveCount(0);
      await expect(ppic.getByText('Data berhasil disimpan').first()).toBeVisible();
    } finally {
      await marketing.context().close();
      await ppic.context().close();
    }
  });
});
