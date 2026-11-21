import { expect, test, type Locator, type Page } from '@playwright/test';
import { selectOption } from '../resources/master-resource';
import { approvedOrder, checkStage, openTab, rolePage, rowWith, submitAndReloadStages, uncheckStage } from './project-helpers';
import { createConstructionProject } from './planning-helpers';
import { submitCreate, visibleDialog } from './quotation-helpers';

// Ditulis 21 November 2026 (task konstruksi 06, paket A). BELUM PERNAH DIJALANKAN: migration kategori
// tipe project, kolom checklist, dan tabel planning serta ProjectSeeder (tipe Konstruksi) harus dijalankan dulu.
// Selector belum diverifikasi di browser. Sejak Planning menjadi bagian kontrak, project Konstruksi dibuat
// lewat planning yang difinalisasi lebih dulu (createConstructionProject).

// Bobot workflow Konstruksi dari ProjectSeeder: Mobilisasi 5, Persiapan 5, lalu sembilan tahap berikutnya.
const STAGES = ['Mobilisasi', 'Persiapan', 'Galian Tanah', 'Bekisting & Pembesian', 'Coring', 'Instalasi MEP',
  'Finishing', 'Test & Commissioning', 'BAST I', 'Masa Pemeliharaan', 'BAST II'];
// Threshold 10 = Mobilisasi + Persiapan, sehingga Termin Awal Siap Ditagih setelah dua tahap pertama dicentang.
const TERMS: [string, string, string][] = [['Termin Awal', '40', '10'], ['Pelunasan', '60', '100']];

// Bulan singkat locale id (Carbon translatedFormat 'd M Y').
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function displayDate(date: Date): string {
  return `${String(date.getDate()).padStart(2, '0')} ${MONTHS[date.getMonth()]} ${date.getFullYear()}`;
}

function shiftDays(days: number): Date {
  const date = new Date();
  date.setDate(date.getDate() + days);
  return date;
}

function sameMonthAsToday(date: Date): boolean {
  const today = new Date();
  return date.getMonth() === today.getMonth() && date.getFullYear() === today.getFullYear();
}

/**
 * Entri infolist Filament (.fi-in-entry) dengan label persis `label`.
 */
function infolistEntry(page: Page, label: string): Locator {
  const escaped = label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  return page.locator('.fi-in-entry')
    .filter({ has: page.locator('.fi-in-entry-label', { hasText: new RegExp(`^\\s*${escaped}\\s*$`) }) })
    .first();
}

async function submitModal(page: Page): Promise<void> {
  const submit = visibleDialog(page).locator('button[type="submit"]');
  await expect(submit).toBeEnabled();
  await submit.click();
}

async function expectSummary(page: Page, progress: number, checked: number): Promise<void> {
  await openTab(page, 'Tahap');
  await expect(page.getByText(`Progress ${progress}% · ${checked} dari ${STAGES.length} tahap selesai`)).toBeVisible();
}

async function expectTerm(page: Page, orderUrl: string, term: string, status: string): Promise<void> {
  await page.goto(orderUrl);
  await openTab(page, 'Skema Termin');
  await expect(rowWith(page, term)).toContainText(status);
}

async function createInvoice(page: Page, orderUrl: string, term: string): Promise<{ url: string; code: string }> {
  await page.goto(orderUrl);
  await page.getByRole('link', { name: 'Buat Invoice' }).click();
  await page.getByRole('checkbox', { name: new RegExp(term) }).check();
  await selectOption(page, 'Rekening Tujuan', 'BCA - Operasional · Bank Central Asia (BCA)');
  const button = page.getByRole('button', { name: 'Buat Invoice', exact: true });
  await expect(button).toBeEnabled();
  await button.click();
  await expect(page).toHaveURL(/\/invoices\/\d+$/);
  const code = (await page.locator('.fi-in-text-item').filter({ hasText: /INV\/\d{2}\/\d{2}\/\d{4,}/ }).first().innerText()).trim();
  return { url: page.url(), code };
}

async function payInvoice(page: Page, invoice: { url: string; code: string }): Promise<void> {
  await page.goto('/dashboard/payments/create');
  await selectOption(page, 'Invoice', invoice.code);
  await selectOption(page, 'Metode Pembayaran', 'Transfer');
  await submitCreate(page);
  await expect(page).toHaveURL(/\/payments\/\d+$/);
  await page.getByRole('button', { name: 'Konfirmasi Pembayaran', exact: true }).click();
  await submitModal(page);
  await expect(page.getByText('Pembayaran dikonfirmasi.')).toBeVisible();
  await page.goto(invoice.url);
  await expect(page.getByText('Lunas', { exact: true }).first()).toBeVisible();
}

test.describe('Project Konstruksi', () => {
  // Sesi `page` = Teknis (pencentang tahap). PPIC, Finance, dan super_admin lewat rolePage().
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));
  // 300 detik: setiap test kini menyusun dan memfinalisasi planning (22 tanggal) sebelum mencentang tahap.
  test.describe.configure({ timeout: 300_000 });

  test('workflow tersalin, centang dengan tanggal, batal centang wajib alasan', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createConstructionProject(ppic, order.url);
      await openTab(ppic, 'Tahap');
      for (const stage of STAGES) {
        await expect(rowWith(ppic, stage)).toBeVisible();
      }
      await expect(ppic.getByText(`Progress 0% · 0 dari ${STAGES.length} tahap selesai`)).toBeVisible();

      await page.goto(project);
      await openTab(page, 'Tahap');
      await expect(page.getByRole('columnheader', { name: 'Status', exact: true })).toHaveCount(0);
      await expect(page.getByRole('button', { name: 'Ubah Status' })).toHaveCount(0);
      await expect(rowWith(page, 'Mobilisasi').getByRole('button', { name: 'Centang Selesai' })).toBeVisible();

      // Tanggal bawaan = hari ini.
      await checkStage(page, 'Mobilisasi');
      await expectSummary(page, 5, 1);
      await expect(rowWith(page, 'Mobilisasi')).toContainText(displayDate(new Date()));
      await expect(rowWith(page, 'Mobilisasi')).toContainText('Teknis');
      await expect(rowWith(page, 'Mobilisasi').getByRole('button', { name: 'Batal Centang' })).toBeVisible();
      await openTab(page, 'Log Monitoring');
      await expect(rowWith(page, 'Mobilisasi')).toContainText('0% → 5%');

      // Tanggal kemarin. Kalender membuka bulan berjalan, jadi hanya bisa dipilih bila kemarin masih bulan ini.
      const yesterday = shiftDays(-1);
      await openTab(page, 'Tahap');
      if (sameMonthAsToday(yesterday)) {
        await checkStage(page, 'Persiapan', String(yesterday.getDate()));
        await expect(rowWith(page, 'Persiapan')).toContainText(displayDate(yesterday));
      } else {
        test.info().annotations.push({ type: 'catatan', description: 'Hari ini tanggal 1: centang Persiapan memakai tanggal bawaan.' });
        await checkStage(page, 'Persiapan');
      }
      await expectSummary(page, 10, 2);

      // Tanggal besok tidak bisa dipilih (maxDate hari ini).
      const tomorrow = shiftDays(1);
      if (sameMonthAsToday(tomorrow)) {
        await rowWith(page, 'Galian Tanah').getByRole('button', { name: 'Centang Selesai' }).click();
        const dialog = visibleDialog(page);
        const target = await dialog.locator('label', { hasText: 'Tanggal Selesai' }).first().getAttribute('for');
        const input = dialog.locator(`[id="${target}"]`);
        await input.click();
        const picker = input.locator('..').locator('..');
        await expect(picker.getByRole('grid').getByRole('option', { name: String(tomorrow.getDate()), exact: true }))
          .toHaveClass(/fi-disabled/);
        // Panel kalender menutupi tombol modal; tutup dulu dengan klik judul modal.
        await dialog.getByRole('heading').first().click();
        await dialog.getByRole('button', { name: 'Batal', exact: true }).click();
        await expect(dialog).toBeHidden();
      }

      // Batal centang tanpa alasan ditolak; dengan alasan progress turun dan alasan tercatat di log.
      await openTab(page, 'Tahap');
      await rowWith(page, 'Persiapan').getByRole('button', { name: 'Batal Centang' }).click();
      const uncheckDialog = visibleDialog(page);
      await submitModal(page);
      await expect(uncheckDialog.getByRole('textbox', { name: 'Alasan' })).toBeVisible();
      await uncheckDialog.getByRole('textbox', { name: 'Alasan' }).fill('Bedeng belum selesai dibangun.');
      await submitAndReloadStages(page, uncheckDialog);
      await expectSummary(page, 5, 1);
      await openTab(page, 'Log Monitoring');
      await expect(rowWith(page, 'Bedeng belum selesai dibangun.')).toContainText('10% → 5%');
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('invoice mengunci tahap dicentang dan super admin override', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');
    const owner = await rolePage(browser, 'superAdmin');

    try {
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createConstructionProject(ppic, order.url);
      await page.goto(project);
      await openTab(page, 'Tahap');
      await checkStage(page, 'Mobilisasi');
      await openTab(page, 'Tahap');
      await checkStage(page, 'Persiapan');
      await expectSummary(page, 10, 2);

      await expectTerm(finance, order.url, 'Termin Awal', 'Siap Ditagih');
      await createInvoice(finance, order.url, 'Termin Awal');
      await expectTerm(finance, order.url, 'Termin Awal', 'Sudah Ditagih');

      await page.goto(project);
      await openTab(page, 'Tahap');
      await expect(rowWith(page, 'Persiapan').getByRole('button', { name: 'Batal Centang' })).toBeHidden();
      await expect(rowWith(page, 'Persiapan').getByRole('button', { name: 'Override' })).toBeHidden();

      await owner.goto(project);
      await openTab(owner, 'Tahap');
      await rowWith(owner, 'Persiapan').getByRole('button', { name: 'Override' }).click();
      await selectOption(owner, 'Status', 'Belum selesai');
      await visibleDialog(owner).getByRole('textbox', { name: 'Alasan' }).fill('Koreksi centang Persiapan.');
      await submitModal(owner);
      await expect(visibleDialog(owner)).toBeHidden();
      await openTab(owner, 'Log Monitoring');
      await expect(rowWith(owner, 'Koreksi centang Persiapan.')).toContainText('Override');
      await expect(rowWith(owner, 'Koreksi centang Persiapan.')).toContainText('10% → 5%');

      // Tahap tetap terkunci setelah override (override tidak mengubah `editable`), jadi override kembali ke
      // Selesai: field Tanggal Selesai muncul dengan bawaan hari ini dan tersimpan ke kolom Tanggal Selesai.
      await openTab(owner, 'Tahap');
      await expect(rowWith(owner, 'Persiapan')).not.toContainText(displayDate(new Date()));
      await rowWith(owner, 'Persiapan').getByRole('button', { name: 'Override' }).click();
      await selectOption(owner, 'Status', 'Selesai');
      const completedDate = visibleDialog(owner).locator('label', { hasText: 'Tanggal Selesai' });
      await expect(completedDate).toBeVisible();
      await visibleDialog(owner).getByRole('textbox', { name: 'Alasan' }).fill('Persiapan memang sudah selesai.');
      await submitModal(owner);
      await expect(visibleDialog(owner)).toBeHidden();
      await openTab(owner, 'Tahap');
      await expect(rowWith(owner, 'Persiapan')).toContainText(displayDate(new Date()));
      await expectSummary(owner, 10, 2);
    } finally {
      await Promise.all([marketing, ppic, finance, owner].map((role) => role.context().close()));
    }
  });

  test('kendala membekukan centang sampai PPIC menyelesaikannya', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createConstructionProject(ppic, order.url);

      await page.goto(project);
      await openTab(page, 'Kendala');
      await page.getByRole('button', { name: 'Catat Kendala' }).click();
      const dialog = visibleDialog(page);
      await selectOption(page, 'Tahap Terkait', '3. Galian Tanah');
      await dialog.getByRole('textbox', { name: 'Uraian Kendala' }).fill('Hujan deras menghentikan galian.');
      await submitModal(page);
      await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeVisible();
      await openTab(page, 'Tahap');
      await expect(page.getByRole('button', { name: 'Centang Selesai' })).toHaveCount(0);

      await ppic.goto(project);
      await openTab(ppic, 'Kendala');
      await rowWith(ppic, 'Hujan deras menghentikan galian.').getByRole('button', { name: 'Selesaikan', exact: true }).click();
      await visibleDialog(ppic).getByRole('textbox', { name: 'Catatan Penyelesaian' }).fill('Galian dilanjutkan setelah hujan reda.');
      await submitModal(ppic);
      // Pembungkus .fi-modal bisa dilaporkan hidden walau modal masih terbuka (lihat konsultan-project.spec.ts);
      // tunggu status kendala benar-benar tersimpan sebelum membuka halaman Teknis.
      await openTab(ppic, 'Kendala');
      await expect(rowWith(ppic, 'Hujan deras menghentikan galian.')).toContainText('Terselesaikan');

      await page.goto(project);
      await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeHidden();
      await openTab(page, 'Tahap');
      await expect(rowWith(page, 'Galian Tanah').getByRole('button', { name: 'Centang Selesai' })).toBeVisible();
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('semua tahap dicentang dan termin lunas menutup project dan Sales Order', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');

    try {
      const order = await approvedOrder(marketing, { projectType: 'Konstruksi', terms: TERMS });
      const project = await createConstructionProject(ppic, order.url);
      await page.goto(project);

      for (const stage of STAGES.slice(0, 2)) {
        await openTab(page, 'Tahap');
        await checkStage(page, stage);
      }
      await payInvoice(finance, await createInvoice(finance, order.url, 'Termin Awal'));
      await expectTerm(finance, order.url, 'Termin Awal', 'Lunas');

      await page.goto(project);
      for (const stage of STAGES.slice(2)) {
        await openTab(page, 'Tahap');
        await checkStage(page, stage);
      }
      await expectSummary(page, 100, STAGES.length);

      await expectTerm(finance, order.url, 'Pelunasan', 'Siap Ditagih');
      await payInvoice(finance, await createInvoice(finance, order.url, 'Pelunasan'));
      await expectTerm(finance, order.url, 'Pelunasan', 'Lunas');
      // Badge status di infolist View SO ("Status Order") dan View Project ("Status"), bukan teks "Selesai" sembarang.
      await expect(infolistEntry(finance, 'Status Order').locator('.fi-in-entry-content')).toHaveText(/^\s*Selesai\s*$/);
      await page.goto(project);
      await expect(infolistEntry(page, 'Status').locator('.fi-in-entry-content')).toHaveText(/^\s*Selesai\s*$/);
    } finally {
      await Promise.all([marketing, ppic, finance].map((role) => role.context().close()));
    }
  });
});
