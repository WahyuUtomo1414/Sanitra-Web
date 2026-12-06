import { expect, test, type Page } from '@playwright/test';
import { selectOption, selectField } from '../../resources/master-resource';
import { expectTerm } from '../helpers/konsultan-helpers';
import { createProject, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { confirmAction, createDraftQuotation, orderCodePattern, searchOrders, sendQuotation, submitCreate, visibleDialog } from '../helpers/quotation-helpers';
import { EMPLOYEES, PROJECT_TYPES } from '../../fixtures/master-data';

// Alur Support Service (docs/task/support-service): quotation template 12 bulan → SO → project → kontrak →
// tagih di awal → LKH operator (mobile) → verifikasi Supervisor → Laporan Pemeliharaan → hold lewat kendala Finance.
// Ditulis 24 November 2026.

const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function currentStartLabel(): string {
  const now = new Date();
  return `1 ${MONTHS[now.getMonth()]} ${now.getFullYear()}`;
}

async function supportServiceOrder(marketing: Page): Promise<{ code: string; url: string }> {
  // Pilihan item disaring per alur kerja: Support Service memakai item Layanan Maintenance.
  const quotation = await createDraftQuotation(marketing, [], PROJECT_TYPES.supportService, { name: 'Maintenance dan Monitoring IPAL 1 Tahun', unit: 'Paket' });

  await marketing.goto(quotation.editUrl);
  await marketing.getByRole('tab', { name: 'Skema Termin' }).click();

  // Form termin Support Service tidak punya Threshold Progres dan Retensi (termin bulanan).
  await marketing.getByRole('button', { name: /^Buat skema termin$/i }).click();
  const termDialog = visibleDialog(marketing);
  await expect(termDialog.getByRole('textbox', { name: /^Nama Termin\*?$/ })).toBeVisible();
  await expect(termDialog.getByRole('spinbutton', { name: /^Threshold Progres/ })).toHaveCount(0);
  await expect(termDialog.getByRole('switch', { name: 'Retensi' })).toHaveCount(0);
  await termDialog.getByRole('button', { name: 'Batal' }).click();

  await marketing.getByRole('button', { name: 'Pakai Template', exact: true }).click();
  const dialog = visibleDialog(marketing);
  await selectField(dialog, /^Template Termin\*?$/).click();
  await dialog.getByRole('option', { name: 'Support Service 12 bulan', exact: true }).click();
  await dialog.getByRole('button', { name: 'Pakai Template', exact: true }).click();
  await expect(marketing.getByText('Template Support Service 12 bulan dipakai (12 termin).')).toBeVisible();

  await marketing.goto(quotation.viewUrl);
  await sendQuotation(marketing);
  await confirmAction(marketing, 'Setujui Penawaran', 'Ya, setujui');
  // Tunggu persetujuan selesai: WebKit membatalkan request Livewire yang masih berjalan saat halaman berpindah.
  await expect(marketing.getByText('Disetujui', { exact: true }).first()).toBeVisible();
  const row = await searchOrders(marketing, quotation.code);
  await expect(row).toContainText('Berjalan');
  const code = await row.getByRole('cell', { name: orderCodePattern }).innerText();
  await row.getByRole('link', { name: 'Lihat', exact: true }).click();
  await expect(marketing).toHaveURL(/\/sales-orders\/\d+$/);

  return { code, url: marketing.url() };
}

async function createContract(teknis: Page, projectUrl: string, location: string): Promise<string> {
  await teknis.goto(projectUrl);
  await teknis.getByRole('link', { name: 'Buat Kontrak Layanan' }).click();
  await expect(teknis).toHaveURL(/\/service-contracts\/create\?project=\d+/);

  await teknis.getByRole('textbox', { name: /^Lokasi IPAL\*?$/ }).fill(location);
  await selectOption(teknis, 'Mulai Pelaksanaan', currentStartLabel());
  await expect(teknis.getByRole('spinbutton', { name: /^Lama Kontrak \(bulan\)\*?$/ })).toHaveValue('12');
  await selectOption(teknis, 'Supervisor', EMPLOYEES.supervisor);
  await selectOption(teknis, 'Operator', EMPLOYEES.operator);
  await teknis.getByRole('switch', { name: 'Operator Utama' }).click();
  await submitCreate(teknis);

  await expect(teknis).toHaveURL(/\/service-contracts\/\d+$/);
  await expect(teknis.getByText(/SVC\/\d{2}\/\d{2}\/\d{4,}/).first()).toBeVisible();
  return teknis.url();
}

test.describe('Support Service — alur', () => {
  test.beforeEach(({}, info) => test.skip(!/^(chromium|webkit)-super-admin$/.test(info.project.name)));
  test.describe.configure({ timeout: 600_000 });

  test('kontrak, tagih di awal, LKH operator, verifikasi, laporan, dan hold tunggakan', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const teknis = await rolePage(browser, 'teknisSupportService');
    const finance = await rolePage(browser, 'finance');
    const operator = await rolePage(browser, 'operator');
    const supervisor = await rolePage(browser, 'supervisor');
    const location = `IPAL E2E ${Date.now()}`;

    try {
      // Quotation memakai template 12 bulan; SO dan project Support Service tanpa tahap.
      const order = await supportServiceOrder(marketing);
      const projectUrl = await createProject(ppic, order.url, EMPLOYEES.teknisSupportService);
      await expect(ppic.getByRole('tab', { name: 'Tahap', exact: true })).toHaveCount(0);
      await expect(ppic.getByText('Project Support Service belum memiliki kontrak layanan.')).toBeVisible();

      // Kontrak 12 bulan mulai bulan ini → 12 periode, periode bulan ini Berjalan dan termin-nya langsung Siap Ditagih.
      const contractUrl = await createContract(teknis, projectUrl, location);
      await openTab(teknis, 'Periode Layanan');
      await expect(rowWith(teknis, 'Bulan ke-1')).toContainText('Berjalan');
      await expect(rowWith(teknis, 'Bulan ke-1')).toContainText('Belum Ditagih');
      await expect(rowWith(teknis, 'Bulan ke-2')).toContainText('Terjadwal');
      await expectTerm(finance, order.url, 'Bulan ke-1', 'Siap Ditagih');
      await expectTerm(finance, order.url, 'Bulan ke-2', 'Menunggu');

      // Operator mengisi LKH dari HP.
      await operator.setViewportSize({ width: 375, height: 812 });
      await operator.goto('/dashboard/lkh');
      const contractValue = await operator.locator('#lkh-contract option', { hasText: location }).getAttribute('value');
      await operator.locator('#lkh-contract').selectOption(contractValue ?? '');
      await operator.getByRole('button', { name: 'Isi LKH', exact: true }).click();
      await expect(operator.getByText('25 baris belum diisi')).toBeVisible();
      await operator.getByRole('button', { name: 'Semua Normal & Sudah', exact: true }).click();
      await expect(operator.getByText('Semua baris terisi')).toBeVisible();

      await operator.locator('button[title="Kurang"]').first().click();
      await expect(operator.getByRole('button', { name: 'Kirim', exact: true })).toBeEnabled();
      await operator.getByRole('textbox', { name: 'Keterangan Pembersihan Grease Trap' }).fill('Grease trap penuh, sudah dikuras.');
      await operator.getByRole('button', { name: '+ Tambah Pekerjaan Lain' }).first().click();
      await operator.getByPlaceholder('Nama pekerjaan lain').fill('Pembersihan area IPAL');
      const extraRow = operator.locator('.lkh-row').last();
      await extraRow.locator('button[title="Normal"]').click();
      await extraRow.locator('button[title="Sudah dikerjakan"]').click();
      await expect(operator.getByText('Semua baris terisi')).toBeVisible();
      await operator.getByRole('button', { name: 'Kirim', exact: true }).click();
      await expect(operator.getByText('LKH dikirim ke Supervisor.')).toBeVisible();
      await expect(operator.locator('.lkh-badge')).toHaveText('Dikirim');
      const reportId = new URL(operator.url()).searchParams.get('report');
      expect(reportId).not.toBeNull();

      // Supervisor menolak, operator memperbaiki dan mengirim ulang, lalu supervisor memverifikasi.
      await supervisor.goto(`/dashboard/service-daily-reports/${reportId}`);
      await expect(supervisor.getByText('Pembersihan area IPAL').first()).toBeVisible();
      await supervisor.getByRole('button', { name: 'Tolak', exact: true }).click();
      await visibleDialog(supervisor).getByRole('textbox', { name: /^Alasan Penolakan\*?$/ }).fill('Lampirkan foto grease trap.');
      await visibleDialog(supervisor).getByRole('button', { name: 'Tolak LKH', exact: true }).click();
      await expect(supervisor.getByText('Ditolak', { exact: true }).first()).toBeVisible();

      await operator.goto(`/dashboard/lkh?report=${reportId}`);
      await expect(operator.getByText(/^Ditolak oleh .+: Lampirkan foto grease trap\.$/)).toBeVisible();
      await operator.getByRole('button', { name: 'Kirim', exact: true }).click();
      await expect(operator.locator('.lkh-badge')).toHaveText('Dikirim');

      await supervisor.goto(`/dashboard/service-daily-reports/${reportId}`);
      await supervisor.getByRole('button', { name: 'Verifikasi', exact: true }).click();
      await visibleDialog(supervisor).getByRole('button', { name: /^(Konfirmasi|Ya)/ }).click();
      await expect(supervisor.getByText('Diverifikasi', { exact: true }).first()).toBeVisible();

      // Laporan Pemeliharaan periode bulan ini terunduh; periode belum bisa ditutup sebelum bulan berakhir.
      await teknis.goto(contractUrl);
      await openTab(teknis, 'Periode Layanan');
      await expect(rowWith(teknis, 'Bulan ke-1')).toContainText('1 / ');
      const download = teknis.waitForEvent('download');
      await rowWith(teknis, 'Bulan ke-1').getByRole('button', { name: 'Cetak Laporan' }).click();
      expect((await download).suggestedFilename()).toMatch(/^Laporan-Pemeliharaan-SVC-\d{2}-\d{2}-\d{4,}-\d{4}-\d{2}\.pdf$/);

      // Tunggakan: Finance mencatat kendala → layanan ditangguhkan; hanya Finance yang dapat menyelesaikan.
      await finance.goto(projectUrl);
      await openTab(finance, 'Kendala');
      await finance.getByRole('button', { name: 'Catat Kendala', exact: true }).click();
      await visibleDialog(finance).getByRole('textbox', { name: /^Uraian Kendala\*?$/ }).fill('Tunggakan pembayaran 3 bulan.');
      await visibleDialog(finance).getByRole('button', { name: 'Kirim', exact: true }).click();
      await expect(finance.getByText('Project terkendala: layanan ditangguhkan')).toBeVisible();

      await operator.goto('/dashboard/lkh');
      const value = await operator.locator('#lkh-contract option', { hasText: location }).getAttribute('value');
      await operator.locator('#lkh-contract').selectOption(value ?? '');
      // Pesan tampil begitu kontrak dipilih dan tombol Isi LKH dinonaktifkan (tidak perlu klik dulu).
      await expect(operator.getByText('Layanan sedang ditangguhkan. LKH tidak dapat diisi.')).toBeVisible();
      await expect(operator.getByRole('button', { name: 'Isi LKH', exact: true })).toBeDisabled();

      await teknis.goto(projectUrl);
      await openTab(teknis, 'Kendala');
      await expect(rowWith(teknis, 'Tunggakan pembayaran 3 bulan.')).toContainText('Finance');
      await expect(rowWith(teknis, 'Tunggakan pembayaran 3 bulan.').getByRole('button', { name: 'Selesaikan' })).toHaveCount(0);

      await finance.goto(projectUrl);
      await openTab(finance, 'Kendala');
      await rowWith(finance, 'Tunggakan pembayaran 3 bulan.').getByRole('button', { name: 'Selesaikan' }).click();
      await visibleDialog(finance).getByRole('textbox', { name: /^Catatan Penyelesaian\*?$/ }).fill('Tunggakan sudah dibayar.');
      await visibleDialog(finance).getByRole('button', { name: 'Kirim', exact: true }).click();
      await expect(finance.getByText('Project terkendala: layanan ditangguhkan')).toHaveCount(0);
    } finally {
      await Promise.all([marketing, ppic, teknis, finance, operator, supervisor].map((page) => page.context().close()));
    }
  });

  test('akses: operator hanya isi LKH, supervisor hanya verifikasi', async ({ browser, page }) => {
    const operator = await rolePage(browser, 'operator');
    const supervisor = await rolePage(browser, 'supervisor');
    const marketing = await rolePage(browser, 'marketing');

    try {
      expect((await operator.goto('/dashboard/lkh'))?.status()).toBe(200);
      expect((await operator.goto('/dashboard/service-contracts'))?.status()).toBe(403);
      expect((await supervisor.goto('/dashboard/lkh'))?.status()).toBe(403);
      expect((await supervisor.goto('/dashboard/service-daily-reports'))?.status()).toBe(200);
      expect((await marketing.goto('/dashboard/service-contracts'))?.status()).toBe(200);
      expect((await marketing.goto('/dashboard/service-contracts/create'))?.status()).toBe(403);
      expect((await marketing.goto('/dashboard/service-daily-reports'))?.status()).toBe(403);
      // Pembanding: super admin boleh semuanya.
      expect((await page.goto('/dashboard/service-contracts/create'))?.status()).toBe(200);
    } finally {
      await Promise.all([operator, supervisor, marketing].map((p) => p.context().close()));
    }
  });
});
