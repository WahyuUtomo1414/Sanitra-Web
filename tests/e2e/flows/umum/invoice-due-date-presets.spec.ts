import { expect, test, type Locator, type Page } from '@playwright/test';
import { ROLES } from '../../fixtures/roles';
import { selectOption } from '../../resources/master-resource';
import { expectTerm, updateStage } from '../helpers/konsultan-helpers';
import { approvedOrder, chooseDate, createProject, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';

// Preset Jatuh Tempo (DatePickerWithPresets). Ditulis 22 November 2026; lulus saat dijalankan sendiri, sempat timeout
// di run penuh, lalu distabilkan (tunggu tombol tahap dan status termin Siap Ditagih).

// Infolist memakai ->date('d M Y'); singkatan bulan mengikuti locale aplikasi (en atau id).
const MONTHS = [['Jan'], ['Feb'], ['Mar'], ['Apr'], ['May', 'Mei'], ['Jun'], ['Jul'], ['Aug', 'Agu', 'Agt'], ['Sep'],
  ['Oct', 'Okt'], ['Nov'], ['Dec', 'Des']];

function addDays(date: Date, days: number): Date {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
}

function displayedDate(date: Date): RegExp {
  const day = String(date.getDate()).padStart(2, '0');
  return new RegExp(`${day} (${MONTHS[date.getMonth()].join('|')}) ${date.getFullYear()}`);
}

/** Buka panel kalender field lewat label, lalu klik tombol preset di panel itu. */
async function choosePreset(page: Page, label: string, preset: string): Promise<Locator> {
  const target = await page.locator('label', { hasText: label }).first().getAttribute('for');
  const input = page.locator(`[id="${target}"]`);
  const picker = input.locator('..').locator('..');
  await input.click();
  const presets = picker.locator('.sanitra-date-presets');
  await expect(presets).toBeVisible();
  await presets.getByRole('button', { name: preset, exact: true }).click();
  // Panel tertutup setelah preset dipilih.
  await expect(presets).toBeHidden();

  return picker;
}

/**
 * Buka tab Tahap sampai tombol Ubah Status tahap tersedia. Di run penuh panel lazy relation manager sempat
 * tertahan "Loading..." walau heading sudah tampil; klik tanpa batas waktu lalu menunggu sampai test timeout.
 */
async function openStagesTable(page: Page, stage: string): Promise<void> {
  const changeStatus = rowWith(page, stage).getByRole('button', { name: 'Ubah Status' });
  for (let attempt = 0; attempt < 2; attempt++) {
    await openTab(page, 'Tahap');
    try {
      await expect(changeStatus).toBeVisible({ timeout: 15_000 });
      return;
    } catch (error) {
      if (attempt === 1) throw error;
      await page.reload();
    }
  }
}

async function dueDateEntry(page: Page): Promise<Locator> {
  return page.locator('.fi-in-entry').filter({ hasText: 'Jatuh Tempo' }).first();
}

test.describe('Preset Jatuh Tempo invoice', () => {
  // Sesi `page` = PPIC (membuat project dan menyelesaikan tahap). Marketing dan Finance lewat rolePage().
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));
  test.use({ storageState: ROLES.ppic.storageStatePath });
  test.describe.configure({ timeout: 180_000 });

  test('preset dihitung dari Tanggal Invoice di halaman Buat Invoice dan Edit Invoice', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const finance = await rolePage(browser, 'finance');
    // Bobot 20 = threshold Termin Awal (lihat konsultan-project.spec.ts).
    const stage = 'Penyusunan Draf';

    try {
      const order = await approvedOrder(marketing);
      await createProject(page, order.url);
      await openStagesTable(page, stage);
      await updateStage(page, stage, 'Selesai');
      await expect(visibleDialog(page)).toBeHidden();
      // Tunggu termin benar-benar Siap Ditagih; tanpa ini tombol Buat Invoice bisa belum ada dan klik menunggu
      // sampai batas waktu test (gagal di run penuh 22 November).
      await expectTerm(finance, order.url, 'Termin Awal', 'Siap Ditagih');

      // Buat Invoice: Tanggal Invoice bawaan = hari ini, preset "3 hari" → hari ini + 3.
      const today = new Date();
      await finance.goto(order.url);
      await finance.getByRole('link', { name: 'Buat Invoice' }).click();
      await expect(finance).toHaveURL(/\/create-invoice$/);
      await finance.getByRole('checkbox', { name: /Termin Awal/ }).check();
      await selectOption(finance, 'Rekening Tujuan', 'BCA - Operasional · Bank Central Asia (BCA) 035-1234-567');
      await finance.waitForLoadState('networkidle');
      await choosePreset(finance, 'Jatuh Tempo', '3 hari');
      const create = finance.getByRole('button', { name: 'Buat Invoice', exact: true });
      await expect(create).toBeEnabled();
      await create.click();
      await expect(finance).toHaveURL(/\/invoices\/\d+$/);
      const invoiceUrl = finance.url();
      await expect(await dueDateEntry(finance)).toContainText(displayedDate(addDays(today, 3)));

      // Edit Invoice: Tanggal Invoice diganti ke besok (tetap di bulan berjalan), preset "30 hari" → tanggal itu + 30.
      // Tanggal sebelum SO tidak bisa dipilih (TransactionDatePicker), jadi tanggal 1 bulan berjalan tidak dipakai lagi.
      const tomorrow = addDays(today, 1);
      const base = tomorrow.getMonth() === today.getMonth() ? tomorrow : today;
      await finance.goto(invoiceUrl + '/edit');
      await chooseDate(finance, 'Tanggal Invoice', String(base.getDate()));
      await finance.getByRole('heading').first().click();
      await finance.waitForLoadState('networkidle');
      await choosePreset(finance, 'Jatuh Tempo', '30 hari');
      await finance.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(finance.getByText('Data berhasil disimpan').first()).toBeVisible();

      await finance.goto(invoiceUrl);
      await expect(await dueDateEntry(finance)).toContainText(displayedDate(addDays(base, 30)));
    } finally {
      await Promise.all([marketing, finance].map((role) => role.context().close()));
    }
  });
});
