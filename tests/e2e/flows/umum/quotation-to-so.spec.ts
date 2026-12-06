import { expect, test, type Page } from '@playwright/test';
import { confirmAction, createDraftQuotation, itemName, orderCodePattern, searchOrders, sendQuotation, submitCreate, unitName, visibleDialog } from '../helpers/quotation-helpers';
import { PROJECT_TYPES } from '../../fixtures/master-data';

async function expectNoOrder(page: Page, quotationCode: string): Promise<void> {
  const rows = await searchOrders(page, quotationCode);
  await expect(page.getByText('Tidak ada data yang ditemukan', { exact: true })).toBeVisible();
  await expect(rows).toHaveCount(0);
}

test.describe('Alur Quotation sampai Sales Order', () => {
  test.beforeEach(({}, testInfo) => {
    test.skip(testInfo.project.name !== 'chromium-marketing', 'Alur Quotation dijalankan sebagai Marketing');
  });
  test.describe.configure({ timeout: 90_000 });

  test('Threshold progress duplikat ditolak', async ({ page }) => {
    const quotation = await createDraftQuotation(page, [['Termin Awal', '40', '20']]);
    await page.goto(quotation.editUrl);
    await page.getByRole('tab', { name: 'Skema Termin' }).click();
    await page.getByRole('button', { name: /^Buat skema termin$/i }).click();
    const dialog = visibleDialog(page);
    await dialog.getByRole('textbox', { name: 'Nama Termin' }).fill('Termin Duplikat');
    await dialog.getByRole('spinbutton', { name: 'Persentase' }).fill('60');
    await dialog.getByRole('spinbutton', { name: 'Threshold Progres' }).fill('20');
    await submitCreate(dialog);
    await expect(page.getByText('Threshold progress sudah dipakai termin lain.')).toBeVisible();
  });

  test('Quotation Ditolak tidak menghasilkan Sales Order', async ({ page }) => {
    const quotation = await createDraftQuotation(page);
    await sendQuotation(page);

    await confirmAction(page, 'Tolak', 'Ya, tolak');
    await expect(page.getByText('Ditolak', { exact: true })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Ubah Detail', exact: true })).toBeHidden();
    await expect(page.getByRole('button', { name: 'Revisi', exact: true })).toBeHidden();
    await expect(page.getByRole('button', { name: 'Setujui Penawaran', exact: true })).toBeHidden();

    await expectNoOrder(page, quotation.code);
  });

  test('Quotation direvisi lalu disetujui dan menghasilkan satu Sales Order', async ({ page }) => {
    const quotation = await createDraftQuotation(page);
    await sendQuotation(page);

    await confirmAction(page, 'Revisi', 'Ya, revisi');
    await expect(page.getByRole('link', { name: 'Ubah Detail', exact: true })).toBeVisible();
    await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();

    const revisedNotes = 'Catatan revisi ' + quotation.code;
    await page.goto(quotation.editUrl);
    await expect(page.getByRole('textbox', { name: 'Nomor Quotation' })).toHaveValue(quotation.code);
    await page.getByRole('textbox', { name: 'Catatan', exact: true }).fill(revisedNotes);
    await page.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(page.getByText('Data berhasil disimpan').first()).toBeVisible();

    await page.goto(quotation.viewUrl);
    await expect(page.getByText(revisedNotes, { exact: true })).toBeVisible();
    await sendQuotation(page);
    await expectNoOrder(page, quotation.code);

    await page.goto(quotation.viewUrl);
    await confirmAction(page, 'Setujui Penawaran', 'Ya, setujui');
    await expect(page.getByText('Disetujui', { exact: true })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Ubah Detail', exact: true })).toBeHidden();
    await expect(page.getByRole('button', { name: 'Revisi', exact: true })).toBeHidden();
    await expect(page.getByRole('button', { name: 'Setujui Penawaran', exact: true })).toBeHidden();

    const orderRow = await searchOrders(page, quotation.code);
    await expect(orderRow).toHaveCount(1);
    await expect(orderRow.getByRole('cell', { name: orderCodePattern })).toBeVisible();
    await expect(orderRow).toContainText('Berjalan');
    await expect(orderRow).toContainText('Rp 2.000.000');
    await orderRow.getByRole('link', { name: 'Lihat', exact: true }).click();

    for (const value of [quotation.code, quotation.clientName, 'PT Sanitra Sapta Utama', PROJECT_TYPES.konsultan, 'Tanpa PPN', revisedNotes]) {
      await expect(page.getByText(value, { exact: true })).toBeVisible();
    }

    await page.getByRole('tab', { name: 'Item Sales Order' }).click();
    const itemRow = page.getByRole('row').filter({ hasText: itemName });
    await expect(itemRow).toHaveCount(1);
    for (const value of [unitName, '2', 'Rp 1.000.000', 'Rp 0', 'Rp 2.000.000']) {
      await expect(itemRow.getByRole('cell', { name: value, exact: true })).toBeVisible();
    }

    await page.getByRole('tab', { name: 'Skema Termin' }).click();
    const firstTerm = page.getByRole('row').filter({ has: page.getByRole('cell', { name: 'Termin Awal', exact: true }) });
    await expect(firstTerm).toContainText('Menunggu');
    await expect(firstTerm).toContainText('Rp 800.000');

    const finalPayment = page.getByRole('row').filter({ has: page.getByRole('cell', { name: 'Pelunasan', exact: true }) });
    await expect(finalPayment).toContainText('Menunggu');
    await expect(finalPayment).toContainText('Rp 1.200.000');
  });
});
