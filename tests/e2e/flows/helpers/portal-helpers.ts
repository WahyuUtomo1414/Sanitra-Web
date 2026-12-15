import { randomUUID } from 'node:crypto';
import { expect, type Browser, type Page } from '@playwright/test';
import { E2E_BASE_URL, openTab } from './project-helpers';
import { visibleDialog } from './quotation-helpers';

/** Akun portal dari database/seeders/E2ePortalClientSeeder.php (klien project Konstruksi demo). */
export const SEEDED_PORTAL = {
  email: 'portal.klien@example.test',
  password: 'PortalKlien123',
  client: 'PT Bintang Toedjoe',
  project: 'Pembangunan IPAL Biofilter 40 m³/hari PT Bintang Toedjoe (Demo)',
} as const;

/** Klien dari seeder master yang tidak punya SO atau project di server E2E (syarat P5 tidak terpenuhi). */
export const CLIENT_WITHOUT_ORDER = 'PT Panca Permata Pejaten';

/**
 * Halaman baru tanpa sesi, opsional ukuran layar HP. storageState kosong wajib ditulis: di test runner,
 * browser.newContext() mewarisi storageState project (mis. Marketing), sehingga "tamu" ternyata sudah login.
 */
export async function guestPage(browser: Browser, viewport?: { width: number; height: number }): Promise<Page> {
  const context = await browser.newContext({
    baseURL: E2E_BASE_URL,
    storageState: { cookies: [], origins: [] },
    ...(viewport ? { viewport } : {}),
  });
  return context.newPage();
}

export async function portalLogin(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/portal/login');
  await page.getByRole('textbox', { name: 'Alamat email' }).fill(email);
  await page.getByRole('textbox', { name: 'Kata sandi' }).fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await expect(page).toHaveURL(/\/portal$/);
}

/** Buka halaman Lihat Klien lewat pencarian di daftar Klien. */
export async function openClient(page: Page, clientName: string): Promise<void> {
  await page.goto('/dashboard/clients');
  await page.getByRole('searchbox', { name: 'Cari' }).first().fill(clientName);
  const row = page.getByRole('row').filter({ hasText: clientName }).first();
  await expect(row).toBeVisible();
  await row.getByRole('link', { name: 'Lihat', exact: true }).click();
  await expect(page).toHaveURL(/\/clients\/\d+$/);
}

/** Marketing/PPIC membuat akun portal dari tab Akun Portal. Mengembalikan email dan password awal. */
export async function createPortalAccount(page: Page, clientName: string): Promise<{ email: string; password: string }> {
  const suffix = randomUUID().slice(0, 8);
  const account = { email: `portal-${suffix}@example.test`, password: `Awal${suffix}!` };

  await openClient(page, clientName);
  await openTab(page, 'Akun Portal');
  await page.getByRole('button', { name: 'Buat Akun' }).click();
  const dialog = visibleDialog(page);
  await dialog.getByRole('textbox', { name: 'Nama' }).fill(`Klien Portal ${suffix}`);
  await dialog.getByRole('textbox', { name: 'Email' }).fill(account.email);
  await dialog.getByLabel('Password Awal').fill(account.password);
  await dialog.locator('button[type="submit"]').click();
  await expect(page.getByText('Akun portal dibuat')).toBeVisible();
  await expect(dialog).toBeHidden();
  await expect(page.getByRole('tabpanel').getByText(account.email)).toBeVisible();

  return account;
}
