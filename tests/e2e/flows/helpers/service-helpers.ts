import { expect, type Locator, type Page } from '@playwright/test';
import { selectOption, selectField } from '../../resources/master-resource';
import { confirmAction, createDraftQuotation, orderCodePattern, searchOrders, sendQuotation, submitCreate, visibleDialog } from './quotation-helpers';
import { EMPLOYEES, PROJECT_TYPES } from '../../fixtures/master-data';

// Helper alur Support Service (docs/task/support-service/08-testing-e2e.md).

export const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
export const DAY_NAMES = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

/** Kontrak bawaan data seed E2E (database/seeders/E2eSupportServiceSeeder.php). */
export const SEEDED_CLOSABLE_LOCATION = 'IPAL E2E Periode Lalu';
export const SEEDED_OTHER_OPERATOR_LOCATION = 'IPAL E2E Operator Lain';

export function currentStartLabel(): string {
  const now = new Date();
  return `1 ${MONTHS[now.getMonth()]} ${now.getFullYear()}`;
}

/** Tanggal lokal YYYY-MM-DD, `offset` hari dari hari ini (input type="date" di halaman Isi LKH). */
export function isoDate(offset = 0): string {
  const date = new Date();
  date.setDate(date.getDate() + offset);
  const pad = (value: number) => String(value).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/** Nama hari (Senin = indeks 0), `offset` hari dari hari ini. */
export function dayName(offset = 0): string {
  const date = new Date();
  date.setDate(date.getDate() + offset);
  return DAY_NAMES[(date.getDay() + 6) % 7];
}

/** Quotation Support Service dengan template 12 bulan → disetujui → Sales Order. */
export async function supportServiceOrder(marketing: Page): Promise<{ code: string; url: string }> {
  // Pilihan item disaring per alur kerja: Support Service memakai item Layanan Maintenance.
  const quotation = await createDraftQuotation(marketing, [], PROJECT_TYPES.supportService, { name: 'Maintenance dan Monitoring IPAL 1 Tahun', unit: 'Paket' });

  await marketing.goto(quotation.editUrl);
  await marketing.getByRole('tab', { name: 'Skema Termin' }).click();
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

/** Buka form Buat Kontrak Layanan dari halaman project. */
export async function openContractForm(teknis: Page, projectUrl: string): Promise<void> {
  await teknis.goto(projectUrl);
  await teknis.getByRole('link', { name: 'Buat Kontrak Layanan' }).click();
  await expect(teknis).toHaveURL(/\/service-contracts\/create\?project=\d+/);
}

/** Isi field wajib form kontrak (Full Service, mulai bulan ini kecuali `start` diisi, operator bawaan seeder sebagai operator utama). */
export async function fillContractForm(teknis: Page, location: string, start = currentStartLabel()): Promise<void> {
  await teknis.getByRole('textbox', { name: /^Lokasi IPAL\*?$/ }).fill(location);
  await selectOption(teknis, 'Mulai Pelaksanaan', start);
  await expect(teknis.getByRole('spinbutton', { name: /^Lama Kontrak/ })).toHaveValue('12');
  await selectOption(teknis, 'Supervisor', EMPLOYEES.supervisor);
  await selectOption(teknis, 'Operator', EMPLOYEES.operator);
  await teknis.getByRole('switch', { name: 'Operator Utama' }).click();
}

export async function expectContractCreated(teknis: Page): Promise<string> {
  await expect(teknis).toHaveURL(/\/service-contracts\/\d+$/);
  await expect(teknis.getByText(/SVC\/\d{2}\/\d{2}\/\d{4,}/).first()).toBeVisible();
  return teknis.url();
}

export async function createContract(teknis: Page, projectUrl: string, location: string, start?: string): Promise<string> {
  await openContractForm(teknis, projectUrl);
  await fillContractForm(teknis, location, start);
  await submitCreate(teknis);
  return expectContractCreated(teknis);
}

/** Buka halaman kontrak lewat pencarian lokasi di daftar Kontrak Layanan. */
export async function openContractByLocation(page: Page, location: string): Promise<string> {
  await page.goto('/dashboard/service-contracts');
  await page.getByRole('searchbox').first().fill(location);
  const row = page.locator('tr.fi-ta-row').filter({ hasText: location });
  await expect(row).toHaveCount(1);
  await row.getByRole('link', { name: 'Lihat', exact: true }).click();
  await expect(page).toHaveURL(/\/service-contracts\/\d+$/);
  return page.url();
}

/** Baris periode berdasarkan nama termin (mis. "Bulan ke-1"). */
export function periodRow(page: Page, term: string): Locator {
  return page.locator('tr.fi-ta-row').filter({ has: page.getByRole('cell', { name: term, exact: true }) });
}

/** Operator memilih kontrak lalu menekan Isi LKH. Tanggal selalu hari ini (LKH hanya diisi pada hari yang sama). */
export async function startLkh(operator: Page, location: string): Promise<void> {
  await operator.goto('/dashboard/lkh');
  const value = await operator.locator('#lkh-contract option', { hasText: location }).getAttribute('value');
  await operator.locator('#lkh-contract').selectOption(value ?? '');
  await operator.getByRole('button', { name: 'Isi LKH', exact: true }).click();
}

/** Notifikasi gagal (toast) Filament dengan teks tertentu. */
export function toast(page: Page, text: string | RegExp): Locator {
  return page.locator('.fi-no-notification').filter({ hasText: text });
}
