import { expect, test } from '@playwright/test';
import { createInvoice, payInvoice } from '../helpers/konsultan-helpers';
import { createProject, openTab, rolePage } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';
import { SEEDED_CLOSABLE_LOCATION, createContract, openContractByLocation, periodRow, supportServiceOrder } from '../helpers/service-helpers';
import { EMPLOYEES } from '../../fixtures/master-data';

// Tutup periode dan tagihan bulanan Support Service (docs/task/support-service/08-testing-e2e.md §2–3).
// Tutup periode memakai kontrak seed yang dimulai bulan lalu (E2eSupportServiceSeeder), karena lewat UI kontrak
// selalu dimulai bulan ini dan periode baru boleh ditutup setelah bulannya berakhir. Ditulis 5 Desember 2026.

const SIGNED_PDF = { name: 'laporan-ttd.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n') };

test.describe('Support Service — periode dan tagihan', () => {
  test.beforeEach(({}, info) => test.skip(!/^(chromium|webkit)-super-admin$/.test(info.project.name)));
  test.describe.configure({ timeout: 300_000 });

  test('tutup periode: bulan berjalan dan tanpa file ditolak, periode lalu ditutup, progres naik, LKH tertunda terkunci', async ({ browser }, info) => {
    // Periode seed hanya bisa ditutup sekali per database, jadi cukup di satu browser.
    test.skip(info.project.name !== 'chromium-super-admin');
    const teknis = await rolePage(browser, 'teknisSupportService');
    const supervisor = await rolePage(browser, 'supervisor');

    try {
      await openContractByLocation(teknis, SEEDED_CLOSABLE_LOCATION);
      await openTab(teknis, 'Periode Layanan');
      await expect(periodRow(teknis, 'Bulan ke-1')).toContainText('Berjalan');
      await expect(periodRow(teknis, 'Bulan ke-1')).toContainText('1 / ');

      // Negatif: bulan berjalan belum berakhir, tombol Tutup Periode nonaktif.
      await expect(periodRow(teknis, 'Bulan ke-2').getByRole('button', { name: 'Tutup Periode' })).toBeDisabled();

      // Negatif: tanpa Laporan Bertanda Tangan, modal tidak tertutup dan periode tetap Berjalan.
      await periodRow(teknis, 'Bulan ke-1').getByRole('button', { name: 'Tutup Periode' }).click();
      const dialog = visibleDialog(teknis);
      // Seed berisi 1 LKH Dikirim yang belum diperiksa: modal memperingatkan sebelum periode dikunci.
      await expect(dialog.getByText('Perhatian: masih ada 1 LKH yang belum diverifikasi Supervisor.', { exact: false })).toBeVisible();
      await dialog.getByRole('button', { name: 'Tutup Periode', exact: true }).click();
      await expect(dialog.getByText(/Laporan Bertanda Tangan wajib diisi/)).toBeVisible();

      // Negatif: tipe file salah ditolak di unggahan.
      await dialog.locator('input[type="file"]').setInputFiles({ name: 'catatan.txt', mimeType: 'text/plain', buffer: Buffer.from('bukan laporan') });
      await expect(dialog.getByText(/tidak valid|invalid/i).first()).toBeVisible();
      await dialog.locator('.filepond--action-remove-item').first().click();

      // Positif: unggah PDF bertanda tangan → Ditutup.
      await dialog.locator('input[type="file"]').setInputFiles(SIGNED_PDF);
      await expect(dialog.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
      await dialog.getByRole('textbox', { name: 'Nama Pelanggan (Mengetahui)' }).fill('Budi Pelanggan');
      await dialog.getByRole('button', { name: 'Tutup Periode', exact: true }).click();
      await expect(dialog).toBeHidden();
      await expect(periodRow(teknis, 'Bulan ke-1')).toContainText('Ditutup');
      await expect(periodRow(teknis, 'Bulan ke-1').getByRole('button', { name: 'Tutup Periode' })).toHaveCount(0);
      await expect(periodRow(teknis, 'Bulan ke-1').getByRole('link', { name: 'Laporan Bertanda Tangan' })).toBeVisible();

      // Progres project = periode ditutup / jumlah periode = 1/12 → 8%.
      await teknis.goto('/dashboard/projects');
      await teknis.getByRole('searchbox').first().fill(`Project E2E ${SEEDED_CLOSABLE_LOCATION}`);
      await expect(teknis.locator('tr.fi-ta-row').filter({ hasText: SEEDED_CLOSABLE_LOCATION })).toContainText('8%');

      // Negatif: LKH Dikirim di periode yang sudah ditutup terkunci; tombol Verifikasi/Tolak tidak ditawarkan.
      await supervisor.goto('/dashboard/service-daily-reports');
      await supervisor.getByRole('searchbox').first().fill(SEEDED_CLOSABLE_LOCATION);
      const pending = supervisor.locator('tr.fi-ta-row').filter({ hasText: 'Dikirim' });
      await expect(pending).toHaveCount(1);
      await pending.first().getByRole('link', { name: 'Lihat', exact: true }).click();
      await expect(supervisor).toHaveURL(/\/service-daily-reports\/\d+$/);
      await expect(supervisor.getByText(/sudah ditutup\. LKH ini terkunci/)).toBeVisible();
      await expect(supervisor.getByRole('button', { name: 'Verifikasi', exact: true })).toHaveCount(0);
      await expect(supervisor.getByRole('button', { name: 'Tolak', exact: true })).toHaveCount(0);
    } finally {
      await Promise.all([teknis, supervisor].map((page) => page.context().close()));
    }
  });

  test('tagihan bulanan: hanya termin bulan berjalan yang bisa ditagih, Status Bayar Belum Dibayar lalu Lunas', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const teknis = await rolePage(browser, 'teknisSupportService');
    const finance = await rolePage(browser, 'finance');
    const location = `IPAL E2E Tagihan ${Date.now()}`;

    try {
      const order = await supportServiceOrder(marketing);
      const projectUrl = await createProject(ppic, order.url, EMPLOYEES.teknisSupportService);
      const contractUrl = await createContract(teknis, projectUrl, location);

      // Negatif: termin bulan berikutnya belum Siap Ditagih, sehingga tidak muncul di Buat Invoice.
      await finance.goto(order.url);
      await finance.getByRole('link', { name: 'Buat Invoice' }).click();
      await expect(finance.getByRole('checkbox', { name: /Bulan ke-1 · / })).toBeVisible();
      await expect(finance.getByRole('checkbox', { name: /Bulan ke-2 · / })).toHaveCount(0);

      const invoice = await createInvoice(finance, order.url, 'Bulan ke-1');
      await teknis.goto(contractUrl);
      await openTab(teknis, 'Periode Layanan');
      await expect(periodRow(teknis, 'Bulan ke-1')).toContainText('Belum Dibayar');

      // Negatif: termin yang sudah masuk invoice tidak bisa ditagih dua kali.
      await finance.goto(order.url);
      await expect(finance.getByRole('link', { name: 'Buat Invoice' })).toHaveCount(0);

      await payInvoice(finance, invoice);
      await teknis.reload();
      await openTab(teknis, 'Periode Layanan');
      await expect(periodRow(teknis, 'Bulan ke-1')).toContainText('Lunas');
      await expect(periodRow(teknis, 'Bulan ke-2')).toContainText('Terjadwal');
    } finally {
      await Promise.all([marketing, ppic, teknis, finance].map((page) => page.context().close()));
    }
  });
});
