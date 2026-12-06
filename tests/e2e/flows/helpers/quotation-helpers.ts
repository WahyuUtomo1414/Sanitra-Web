import { randomUUID } from 'node:crypto';
import { expect, type Locator, type Page } from '@playwright/test';
import { selectOption, selectField } from '../../resources/master-resource';
import { PROJECT_TYPES } from '../../fixtures/master-data';

const quotationIndex = '/dashboard/quotations';
const orderIndex = '/dashboard/sales-orders';
export const itemName = 'Jasa Survei IPAL';
export const unitName = 'Hari';
const quotationCodePattern = /^QUO\/\d{2}\/\d{2}\/\d{4,}$/;
export const orderCodePattern = /^SO\/\d{2}\/\d{2}\/\d{4,}$/;

/**
 * Filament's `role="dialog"` element is `.fi-modal.fi-absolute-positioning-context`
 * — a positioning context whose children are absolutely positioned, so the element
 * itself has no bounding box. That makes `filter({ visible: true })` never match it
 * even while the modal is fully open and interactive. Scope on Filament's own open
 * marker (`fi-modal-open`, bound by `x-bind:class` in the modal blade) instead;
 * closed modals are `display:none` via `x-show`, so they can't match either.
 */
export function visibleDialog(page: Page): Locator {
  return page.locator(
    '.fi-modal.fi-modal-open[role="dialog"], .fi-modal.fi-modal-open[role="alertdialog"]',
  );
}

export async function submitCreate(container: Page | Locator): Promise<void> {
  const button = container.getByRole('button', { name: 'Buat', exact: true });
  await expect(button).toBeEnabled();
  await button.click();
}

export async function addTerm(page: Page, name: string, percentage: string, threshold: string): Promise<void> {
  await page.getByRole('button', { name: /^Buat skema termin$/i }).click();

  const dialog = visibleDialog(page);
  await dialog.getByRole('textbox', { name: 'Nama Termin' }).fill(name);
  await dialog.getByRole('spinbutton', { name: 'Persentase' }).fill(percentage);
  await dialog.getByRole('spinbutton', { name: 'Threshold Progres' }).fill(threshold);
  await submitCreate(dialog);

  await expect(dialog).toBeHidden();
  const row = page.getByRole('row').filter({ has: page.getByRole('cell', { name, exact: true }) });
  await expect(row.getByRole('cell', { name: percentage + '%', exact: true })).toBeVisible();
}

export async function createDraftQuotation(
  page: Page,
  terms: [string, string, string][] = [['Termin Awal', '40', '20'], ['Pelunasan', '60', '100']],
  projectType: string = PROJECT_TYPES.konsultan,
  // Pilihan item disaring per alur kerja: quotation Konstruksi memakai item Konstruksi. Bawaan = item Konsultan.
  item: { name: string; unit: string } = { name: itemName, unit: unitName },
) {
  const suffix = randomUUID();
  const clientName = 'Klien E2E Quotation ' + suffix;

  await page.goto(quotationIndex + '/create');
  await page.getByRole('button', { name: /Tambah Klien/i }).click();

  const clientDialog = visibleDialog(page);
  await clientDialog.getByRole('textbox', { name: 'Nama Klien' }).fill(clientName);
  await clientDialog.getByRole('textbox', { name: 'Email Umum' }).fill(suffix + '@example.test');
  await clientDialog.getByRole('textbox', { name: 'Telepon Umum' }).fill('081234567890');
  await clientDialog.getByRole('textbox', { name: 'Alamat' }).fill('Alamat Klien pengujian Quotation');
  await submitCreate(clientDialog);

  await expect(clientDialog).toBeHidden();
  await expect(selectField(page, /^Klien\*?$/).getByText(clientName, { exact: true })).toBeVisible();
  await selectOption(page, 'Tipe Proyek', projectType);
  await submitCreate(page);
  await expect(page).toHaveURL(/\/dashboard\/quotations\/[^/]+\/edit$/);

  const editUrl = page.url();
  const viewUrl = editUrl.replace(/\/edit$/, '');
  const quotationNumber = page.getByRole('textbox', { name: 'Nomor Quotation' });
  await expect(quotationNumber).toHaveValue(quotationCodePattern);
  const code = await quotationNumber.inputValue();

  await page.getByRole('tab', { name: 'Item', exact: true }).click();
  await page.getByRole('button', { name: /^Buat item$/i }).click();

  const itemDialog = visibleDialog(page);
  await selectOption(page, 'Item', item.name);
  await selectOption(page, 'Unit', item.unit);
  await itemDialog.getByRole('spinbutton', { name: 'Jumlah' }).fill('2');
  await itemDialog.getByRole('textbox', { name: 'Harga Satuan' }).fill('1000000');
  await submitCreate(itemDialog);

  await expect(itemDialog).toBeHidden();
  await expect(page.getByRole('row').filter({ hasText: item.name })).toContainText('Rp 2.000.000');

  await page.getByRole('tab', { name: 'Skema Termin' }).click();
  for (const [name, percentage, threshold] of terms) {
    await addTerm(page, name, percentage, threshold);
  }

  await page.goto(viewUrl);
  await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();
  await expect(page.getByText(clientName, { exact: true })).toBeVisible();
  await expect(page.getByText('Rp 2.000.000', { exact: true }).first()).toBeVisible();

  return { clientName, code, editUrl, viewUrl };
}

export async function confirmAction(page: Page, action: string, confirmation: string): Promise<void> {
  await page.getByRole('button', { name: action, exact: true }).click();
  await visibleDialog(page).getByRole('button', { name: confirmation, exact: true }).click();
}

export async function sendQuotation(page: Page): Promise<void> {
  await confirmAction(page, 'Kirim Penawaran', 'Ya, kirim');
  await expect(page.getByText('Dikirim', { exact: true })).toBeVisible();
  await expect(page.getByRole('button', { name: 'Setujui Penawaran', exact: true })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Ubah Detail', exact: true })).toBeHidden();
}

/**
 * Aksi sebelumnya (mis. Setujui Penawaran) bisa memicu redirect Livewire setelah respons selesai, sehingga goto
 * dibatalkan (net::ERR_ABORTED), terutama di server yang lebih lambat. Tunggu halaman tenang lalu coba sekali lagi.
 */
async function gotoAfterRedirect(page: Page, url: string): Promise<void> {
  try {
    await page.goto(url);
  } catch (error) {
    if (!String(error).includes('ERR_ABORTED')) {
      throw error;
    }
    await page.waitForLoadState('load');
    await page.goto(url);
  }
}

export async function searchOrders(page: Page, quotationCode: string): Promise<Locator> {
  await gotoAfterRedirect(page, orderIndex);
  await page.getByRole('searchbox', { name: 'Cari' }).fill(quotationCode);
  return page.getByRole('row').filter({ has: page.getByRole('cell', { name: quotationCode, exact: true }) });
}
