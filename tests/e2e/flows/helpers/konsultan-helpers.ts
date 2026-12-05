import { expect, type Page } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import { openTab, rowWith } from './project-helpers';
import { submitCreate, visibleDialog } from './quotation-helpers';

// Helper alur project Konsultan, dipindah dari konsultan-project.spec.ts agar dipakai bersama spec
// flows/konsultan/*.spec.ts (positif, negatif, akses role).

export type InvoiceRef = { url: string; code: string };

export async function submitModal(page: Page): Promise<void> {
  const submit = visibleDialog(page).locator('button[type="submit"]');
  await expect(submit).toBeEnabled();
  await submit.click();
}

export async function updateStage(page: Page, stage: string, status: string, notes?: string): Promise<void> {
  await rowWith(page, stage).getByRole('button', { name: 'Ubah Status' }).click();
  await selectOption(page, 'Status', status);
  if (notes !== undefined) await visibleDialog(page).getByRole('textbox', { name: 'Catatan' }).fill(notes);
  await submitModal(page);
}

export async function expectTerm(page: Page, orderUrl: string, term: string, status: string): Promise<void> {
  await page.goto(orderUrl);
  await openTab(page, 'Skema Termin');
  await expect(rowWith(page, term)).toContainText(status);
}

/** Finance membuat satu invoice dari satu atau beberapa termin Siap Ditagih. */
export async function createInvoice(page: Page, orderUrl: string, terms: string | string[]): Promise<InvoiceRef> {
  await page.goto(orderUrl);
  await page.getByRole('link', { name: 'Buat Invoice' }).click();
  // Checkbox termin di-render ulang Livewire saat halaman baru dimuat; centang sebelum tenang bisa tidak berubah
  // (flaky di run penuh 5 Desember).
  await expect(page).toHaveURL(/\/create-invoice$/);
  await page.waitForLoadState('networkidle');
  for (const term of Array.isArray(terms) ? terms : [terms]) {
    // Label opsi: "{nama termin} · Rp …".
    await page.getByRole('checkbox', { name: new RegExp(`${escapeRegExp(term)} · `) }).check();
  }
  await selectOption(page, 'Rekening Tujuan', 'BCA - Operasional · Bank Central Asia (BCA) 035-1234-567');
  const button = page.getByRole('button', { name: 'Buat Invoice', exact: true });
  await expect(button).toBeEnabled();
  await button.click();
  await expect(page).toHaveURL(/\/invoices\/\d+$/);
  // Nomor invoice dirender dengan spasi di sekelilingnya; regex berjangkar ^…$ tidak pernah cocok.
  const code = (await page.locator('.fi-in-text-item').filter({ hasText: /INV\/\d{2}\/\d{2}\/\d{4,}/ }).first().innerText()).trim();
  return { url: page.url(), code };
}

/** Finance mencatat pembayaran sebesar total invoice; hasilnya Menunggu Verifikasi. Mengembalikan URL pembayaran. */
export async function recordPayment(page: Page, invoice: InvoiceRef): Promise<string> {
  await page.goto('/dashboard/payments/create');
  await selectOption(page, 'Invoice', invoice.code);
  await selectOption(page, 'Metode Pembayaran', 'Transfer');
  await submitCreate(page);
  await expect(page).toHaveURL(/\/payments\/\d+$/);
  await expect(page.getByText('Menunggu Verifikasi', { exact: true }).first()).toBeVisible();
  return page.url();
}

export async function confirmPayment(page: Page, paymentUrl: string): Promise<void> {
  await page.goto(paymentUrl);
  await page.getByRole('button', { name: 'Konfirmasi Pembayaran', exact: true }).click();
  await submitModal(page);
  await expect(page.getByText('Pembayaran dikonfirmasi.')).toBeVisible();
}

export async function payInvoice(page: Page, invoice: InvoiceRef): Promise<void> {
  await confirmPayment(page, await recordPayment(page, invoice));
  await page.goto(invoice.url);
  await expect(page.getByText('Lunas', { exact: true }).first()).toBeVisible();
}

/** Status pada infolist (badge) halaman View, dicari dari label entri. */
export function infolistEntry(page: Page, label: string) {
  return page.locator('.fi-in-entry')
    .filter({ has: page.locator('.fi-in-entry-label', { hasText: new RegExp(`^\\s*${escapeRegExp(label)}\\s*$`) }) })
    .first()
    .locator('.fi-in-entry-content');
}

export function escapeRegExp(value: string): string {
  return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}
