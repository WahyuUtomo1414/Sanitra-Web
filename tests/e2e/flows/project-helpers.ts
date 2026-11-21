import { randomUUID } from 'node:crypto';
import { expect, type Browser, type Locator, type Page } from '@playwright/test';
import { ROLES, type RoleKey } from '../fixtures/roles';
import { selectOption } from '../resources/master-resource';
import { confirmAction, createDraftQuotation, orderCodePattern, searchOrders, sendQuotation, submitCreate } from './quotation-helpers';

export async function rolePage(browser: Browser, role: RoleKey): Promise<Page> {
  const context = await browser.newContext({
    baseURL: 'http://127.0.0.1:8011',
    storageState: ROLES[role].storageStatePath,
  });
  return context.newPage();
}

export async function approvedOrder(marketing: Page): Promise<{ code: string; url: string }> {
  const quotation = await createDraftQuotation(marketing);
  await sendQuotation(marketing);
  await confirmAction(marketing, 'Setujui Penawaran', 'Ya, setujui');
  const row = await searchOrders(marketing, quotation.code);
  await expect(row).toContainText('Berjalan');
  const code = await row.getByRole('cell', { name: orderCodePattern }).innerText();
  await row.getByRole('link', { name: 'Lihat', exact: true }).click();
  await expect(marketing).toHaveURL(/\/sales-orders\/\d+$/);
  return { code, url: marketing.url() };
}

export async function chooseDate(container: Page | Locator, label: string, day: string): Promise<void> {
  // Input tanggal Filament bersifat readonly dan labelnya memuat tanda bintang, sehingga getByLabel tidak cocok.
  // Cari lewat atribut "for" pada label, yang menunjuk ke id input.
  const target = await container.locator('label', { hasText: label }).first().getAttribute('for');
  const input = container.locator(`[id="${target}"]`);
  const picker = input.locator('..').locator('..');
  await input.click();
  await picker.getByRole('grid').getByRole('option', { name: day, exact: true }).click();
}

export async function fillProject(page: Page, start = '10', end = '20'): Promise<string> {
  const name = 'Project E2E ' + randomUUID();
  await page.getByRole('textbox', { name: 'Nama Project' }).fill(name);
  await selectOption(page, 'PIC', 'Ahmad Fauzi');
  await chooseDate(page, 'Tanggal Mulai', start);
  await chooseDate(page, 'Tanggal Selesai', end);
  return name;
}

export async function createProject(page: Page, orderUrl: string): Promise<string> {
  await page.goto(orderUrl);
  await page.getByRole('link', { name: 'Buat Project' }).click();
  await expect(page).toHaveURL(/\/projects\/create\?order=/);
  const name = await fillProject(page);
  await submitCreate(page);
  await expect(page).toHaveURL(/\/projects\/\d+$/);
  await expect(page.getByText(name, { exact: true }).first()).toBeVisible();
  await expect(page.getByText('0%', { exact: true }).first()).toBeVisible();

  return page.url();
}

export async function openTab(page: Page, name: string): Promise<void> {
  // Relation manager Filament dimuat lazy. Bila tab diklik saat request Livewire sebelumnya masih berjalan,
  // panel bisa tertahan di "Loading..." (teramati di run 21 November). Tunggu jaringan tenang, lalu pastikan
  // isi panel benar-benar dimuat; bila tetap tertahan, muat ulang halaman sekali.
  // Yang ditunggu adalah heading panel (sama dengan nama tab), karena placeholder "Loading..." bisa muncul
  // sesudah pengecekan sehingga tidak dapat dijadikan penanda.
  const tab = page.getByRole('tab', { name, exact: true });
  const loadedHeading = page.getByRole('tabpanel').getByRole('heading', { name, exact: true });

  for (let attempt = 0; attempt < 2; attempt++) {
    await page.waitForLoadState('networkidle');
    await tab.click();
    try {
      await expect(loadedHeading).toBeVisible({ timeout: 15_000 });
      return;
    } catch (error) {
      if (attempt === 1) {
        throw error;
      }
      await page.reload();
    }
  }
}

export function rowWith(page: Page, value: string): Locator {
  return page.getByRole('row').filter({ has: page.getByRole('cell', { name: value, exact: true }) });
}
