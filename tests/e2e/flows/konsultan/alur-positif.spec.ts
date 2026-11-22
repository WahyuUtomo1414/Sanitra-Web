import { stat } from 'node:fs/promises';
import { expect, test, type Page } from '@playwright/test';
import { confirmPayment, createInvoice, expectTerm, infolistEntry, recordPayment, updateStage } from '../helpers/konsultan-helpers';
import { approvedOrder, createProject, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { confirmAction, createDraftQuotation, searchOrders, sendQuotation, visibleDialog } from '../helpers/quotation-helpers';

// Kasus positif alur Konsultan sebagai pelengkap alur-project.spec.ts. Lulus 22 November 2026 (run tersendiri dan run penuh).
// Fokus: tampilan Konsultan tidak tercampur alur Konstruksi, dokumen PDF, termin threshold 0, dan dua termin
// yang Siap Ditagih bersamaan lalu ditagih dalam satu invoice (K-11).

test.describe('Alur Konsultan — kasus positif', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-marketing'));
  test.describe.configure({ timeout: 240_000 });

  test('quotation sampai project memakai alur Konsultan, bukan alur Konstruksi', async ({ page, browser }) => {
    const ppic = await rolePage(browser, 'ppic');
    const teknis = await rolePage(browser, 'teknis');

    try {
      // Label tipe "Konsultan" saja: nama sama dengan alur kerja, jadi tanpa "(Konsultan)".
      const quotation = await createDraftQuotation(page);
      await expect(infolistEntry(page, 'Tipe Proyek')).toHaveText(/^\s*Konsultan\s*$/);
      await expect(page.getByText('Konsultan (Konsultan)')).toHaveCount(0);

      // Quotation lengkap: Draft sudah bisa diunduh PDF-nya.
      const quotationPdf = page.waitForEvent('download');
      await page.getByRole('button', { name: 'Download PDF' }).click();
      const quotationDownload = await quotationPdf;
      expect(quotationDownload.suggestedFilename()).toBe(quotation.code.replaceAll('/', '-') + '.pdf');
      expect((await stat(await quotationDownload.path())).size).toBeGreaterThan(0);

      await sendQuotation(page);
      await confirmAction(page, 'Setujui Penawaran', 'Ya, setujui');
      await expect(page.getByText('Disetujui', { exact: true }).first()).toBeVisible();

      const order = await approvedOrderFromQuotation(page, quotation.code);
      const project = await createProject(ppic, order);

      // Project Konsultan: tanpa Planning dan Kurva S; tahap memakai Ubah Status, bukan centang.
      await expect(ppic.getByRole('link', { name: /^Planning/ })).toHaveCount(0);
      await expect(ppic.getByRole('link', { name: 'Kurva S' })).toHaveCount(0);
      await expect(ppic.getByText('Planning belum difinalisasi')).toHaveCount(0);
      await openTab(ppic, 'Tahap');
      await expect(ppic.getByText('Total bobot 100% · Progress 0%')).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Sunting Struktur Tahap' })).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Centang Selesai' })).toHaveCount(0);
      await expect(rowWith(ppic, 'Pembentukan Tim').getByRole('button', { name: 'Ubah Status' })).toBeVisible();
      await expect(ppic.getByRole('columnheader', { name: 'Status', exact: true })).toBeVisible();

      await teknis.goto(project);
      await openTab(teknis, 'Tahap');
      await expect(teknis.getByRole('button', { name: 'Centang Selesai' })).toHaveCount(0);
      await updateStage(teknis, 'Pembentukan Tim', 'Sedang Dikerjakan');
      await openTab(teknis, 'Tahap');
      await expect(rowWith(teknis, 'Pembentukan Tim')).toContainText('Sedang Dikerjakan');
      // Sedang Dikerjakan belum menambah progress (K-03).
      await expect(teknis.getByText('Total bobot 100% · Progress 0%')).toBeVisible();
      await updateStage(teknis, 'Pembentukan Tim', 'Selesai');
      await openTab(teknis, 'Tahap');
      await expect(teknis.getByText('Total bobot 100% · Progress 5%')).toBeVisible();

      // Modal Detail tahap Konsultan: judul memuat urutan dan nama, status tahap, bobot, dan penguncian.
      await rowWith(teknis, 'Pembentukan Tim').getByRole('button', { name: 'Detail', exact: true }).click();
      const detail = visibleDialog(teknis);
      await expect(detail.getByRole('heading', { name: /^Detail Tahap \d+ · Pembentukan Tim$/ })).toBeVisible();
      await expect(detail.getByText('Selesai', { exact: true }).first()).toBeVisible();
      await expect(detail.getByText('Dapat diubah', { exact: true })).toBeVisible();
      await expect(detail.getByText('Sudah dicentang')).toHaveCount(0);
    } finally {
      await Promise.all([ppic, teknis].map((role) => role.context().close()));
    }
  });

  test('termin threshold 0 langsung Siap Ditagih dan dua termin sekaligus ditagih dalam satu invoice', async ({ page, browser }) => {
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');
    // Total kontrak Rp 2.000.000 (2 × Rp 1.000.000, tanpa PPN).
    const terms: [string, string, string][] = [
      ['Uang Muka', '20', '0'],
      ['Termin Tengah', '30', '10'],
      ['Termin Akhir', '10', '20'],
      ['Pelunasan', '40', '100'],
    ];

    try {
      const order = await approvedOrder(page, { terms });
      const project = await createProject(ppic, order.url);

      // Threshold 0: Siap Ditagih begitu project dibuat; termin lain masih Menunggu.
      await expectTerm(finance, order.url, 'Uang Muka', 'Siap Ditagih');
      for (const term of ['Termin Tengah', 'Termin Akhir', 'Pelunasan']) {
        await expectTerm(finance, order.url, term, 'Menunggu');
      }

      // Penyusunan Draf (bobot 20) membawa progress 0 → 20%: threshold 10 dan 20 terlampaui sekaligus.
      await ppic.goto(project);
      await openTab(ppic, 'Tahap');
      await updateStage(ppic, 'Penyusunan Draf', 'Selesai');
      await openTab(ppic, 'Tahap');
      await expect(ppic.getByText('Total bobot 100% · Progress 20%')).toBeVisible();
      await expectTerm(finance, order.url, 'Termin Tengah', 'Siap Ditagih');
      await expectTerm(finance, order.url, 'Termin Akhir', 'Siap Ditagih');
      await expectTerm(finance, order.url, 'Pelunasan', 'Menunggu');

      // Satu invoice untuk dua termin: 30% + 10% = Rp 800.000.
      const invoice = await createInvoice(finance, order.url, ['Termin Tengah', 'Termin Akhir']);
      await expect(finance.getByText('Belum Dibayar', { exact: true }).first()).toBeVisible();
      await expect(finance.getByText('Rp 800.000', { exact: true }).first()).toBeVisible();
      const invoicePdf = finance.waitForEvent('download');
      await finance.getByRole('button', { name: 'Download PDF' }).click();
      expect((await invoicePdf).suggestedFilename()).toBe('invoice-' + invoice.code.replaceAll('/', '-') + '.pdf');

      await expectTerm(finance, order.url, 'Termin Tengah', 'Sudah Ditagih');
      await expectTerm(finance, order.url, 'Termin Akhir', 'Sudah Ditagih');
      // Termin yang tidak dipilih tetap Siap Ditagih.
      await expectTerm(finance, order.url, 'Uang Muka', 'Siap Ditagih');

      const payment = await recordPayment(finance, invoice);
      await confirmPayment(finance, payment);
      await finance.goto(invoice.url);
      await expect(finance.getByText('Lunas', { exact: true }).first()).toBeVisible();
      await expectTerm(finance, order.url, 'Termin Tengah', 'Lunas');
      await expectTerm(finance, order.url, 'Termin Akhir', 'Lunas');

      // Kwitansi tersedia untuk pembayaran terkonfirmasi.
      await finance.goto(payment);
      await expect(finance.getByText('Terkonfirmasi', { exact: true }).first()).toBeVisible();
      const receipt = finance.waitForEvent('download');
      await finance.getByRole('button', { name: 'Download Kwitansi' }).click();
      expect((await receipt).suggestedFilename()).toMatch(/^kwitansi-.+\.pdf$/);

      // Project belum Selesai: progress belum 100% dan Pelunasan belum dibayar.
      await ppic.goto(project);
      await expect(infolistEntry(ppic, 'Status')).toHaveText(/^\s*Berjalan\s*$/);
    } finally {
      await Promise.all([ppic, finance].map((role) => role.context().close()));
    }
  });
});

/** Buka SO hasil quotation yang baru disetujui; mengembalikan URL halaman View SO. */
async function approvedOrderFromQuotation(page: Page, quotationCode: string): Promise<string> {
  const row = await searchOrders(page, quotationCode);
  await expect(row).toHaveCount(1);
  await expect(row).toContainText('Berjalan');
  await row.getByRole('link', { name: 'Lihat', exact: true }).click();
  await expect(page).toHaveURL(/\/sales-orders\/\d+$/);
  await expect(infolistEntry(page, 'Tipe Proyek')).toHaveText(/^\s*Konsultan\s*$/);
  return page.url();
}
