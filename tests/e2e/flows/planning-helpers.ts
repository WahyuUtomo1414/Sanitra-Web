import { randomUUID } from 'node:crypto';
import { expect, type Locator, type Page } from '@playwright/test';
import { selectOption } from '../resources/master-resource';
import { submitCreate } from './quotation-helpers';

// Helper paket B/C (Planning dan Kurva S Konstruksi). Ditulis 21 November 2026, BELUM PERNAH DIJALANKAN;
// selector belum diverifikasi di browser. Setiap project Konstruksi lewat planning.

/**
 * Pilih tanggal lengkap (bulan dan tahun mana pun) pada DatePicker Filament non-native.
 * Panel kalender punya select bulan (nilai 0–11) dan input tahun.
 */
export async function chooseFullDate(container: Page | Locator, label: string, date: Date): Promise<void> {
  // Tunggu request Livewire sebelumnya (mis. bobot live onBlur) selesai; bila tidak, responsnya menimpa
  // tanggal yang baru dipilih dengan nilai lama dari server.
  const page = 'page' in container ? container.page() : container;
  await page.waitForLoadState('networkidle');
  const target = await container.locator('label', { hasText: label }).first().getAttribute('for');
  const input = container.locator(`[id="${target}"]`);
  const picker = input.locator('..').locator('..');
  await input.click();
  await picker.locator('select.fi-fo-date-time-picker-month-select').selectOption(String(date.getMonth()));
  await picker.locator('input.fi-fo-date-time-picker-year-input').fill(String(date.getFullYear()));
  await picker.getByRole('grid').getByRole('option', { name: String(date.getDate()), exact: true }).click();
}

export function addDays(date: Date, days: number): Date {
  const result = new Date(date);
  result.setDate(result.getDate() + days);
  return result;
}

/**
 * PPIC membuat project dari SO Konstruksi: tanpa tahap, lalu diarahkan ke halaman Planning.
 */
export async function createPlanningProject(page: Page, orderUrl: string, start: Date, end: Date): Promise<string> {
  await page.goto(orderUrl);
  await page.getByRole('link', { name: 'Buat Project' }).click();
  await expect(page).toHaveURL(/\/projects\/create\?order=/);
  await expect(page.getByText('Tahap pelaksanaan dibuat setelah planning difinalisasi.')).toBeVisible();
  await page.getByRole('textbox', { name: 'Nama Project' }).fill('Project E2E Planning ' + randomUUID());
  await selectOption(page, 'PIC', 'Ahmad Fauzi');
  await chooseFullDate(page, 'Tanggal Mulai', start);
  await chooseFullDate(page, 'Tanggal Selesai', end);
  await submitCreate(page);
  await expect(page).toHaveURL(/\/projects\/\d+\/planning$/);

  return page.url().replace(/\/planning$/, '');
}

/** Satu item repeater tahap planning, dicari dari label item "{n}. {nama} — {bobot}%". */
export function planningItem(page: Page, stageName: string): Locator {
  return page.locator('.fi-fo-repeater-item').filter({ hasText: stageName }).first();
}

export async function savePlanning(page: Page): Promise<void> {
  await page.getByRole('button', { name: 'Simpan Draft', exact: true }).click();
  await expect(page.getByText('Planning disimpan.')).toBeVisible();
}

export async function finalizePlanning(page: Page): Promise<void> {
  await page.getByRole('button', { name: 'Finalisasi', exact: true }).click();
  const dialog = page.locator('.fi-modal.fi-modal-open');
  await dialog.getByRole('button', { name: /Konfirmasi|Confirm/ }).click();
  await expect(page).toHaveURL(/\/projects\/\d+$/);
}

/**
 * Project Konstruksi siap dicentang: planning dari workflow dilengkapi tanggal (5–25 bulan berjalan)
 * lalu difinalisasi, sehingga tahap pelaksanaan terbentuk. Dipakai spec alur dasar (paket A).
 */
export async function createConstructionProject(page: Page, orderUrl: string): Promise<string> {
  const today = new Date();
  const start = new Date(today.getFullYear(), today.getMonth(), 5);
  const end = new Date(today.getFullYear(), today.getMonth(), 25);
  const project = await createPlanningProject(page, orderUrl, start, end);

  const items = page.locator('.fi-fo-repeater-item');
  const count = await items.count();
  for (let index = 0; index < count; index++) {
    await chooseFullDate(items.nth(index), 'Mulai', start);
    await chooseFullDate(items.nth(index), 'Selesai', end);
  }
  await savePlanning(page);
  await expect(page.getByText('Siap difinalisasi')).toBeVisible();
  await finalizePlanning(page);
  await expect(page).toHaveURL(project);

  return project;
}
