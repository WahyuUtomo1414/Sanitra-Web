import { randomUUID } from 'node:crypto';
import { expect, type Browser, type Locator, type Page } from '@playwright/test';
import { ROLES, type RoleKey } from '../../fixtures/roles';
import { selectOption } from '../../resources/master-resource';
import { confirmAction, createDraftQuotation, orderCodePattern, searchOrders, sendQuotation, submitCreate, visibleDialog } from './quotation-helpers';
import { EMPLOYEES } from '../../fixtures/master-data';

/** Alamat aplikasi untuk context per role. Bawaan server E2E lokal; E2E_BASE_URL dipakai saat uji ke staging. */
export const E2E_BASE_URL = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8011';

export async function rolePage(browser: Browser, role: RoleKey): Promise<Page> {
  const context = await browser.newContext({
    baseURL: E2E_BASE_URL,
    storageState: ROLES[role].storageStatePath,
  });
  return context.newPage();
}

type OrderOptions = {
  projectType?: string;
  terms?: [string, string, string][];
  item?: { name: string; unit: string };
};

/**
 * Bawaan: quotation Konsultan dengan termin 40% (threshold 20) dan 60% (threshold 100), seperti sebelumnya.
 */
export async function approvedOrder(marketing: Page, options: OrderOptions = {}): Promise<{ code: string; url: string }> {
  const quotation = await createDraftQuotation(marketing, options.terms, options.projectType, options.item);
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

export async function chooseDate(container: Page | Locator, label: string, day: string): Promise<void> {
  // Input tanggal Filament bersifat readonly dan labelnya memuat tanda bintang, sehingga getByLabel tidak cocok.
  // Cari lewat atribut "for" pada label, yang menunjuk ke id input.
  const target = await container.locator('label', { hasText: label }).first().getAttribute('for');
  const input = container.locator(`[id="${target}"]`);
  const picker = input.locator('..').locator('..');
  await input.click();
  await picker.getByRole('grid').getByText(day, { exact: true }).click();
}

/** PIC wajib karyawan perusahaan project; bawaan = Teknis perusahaan Konsultan. */
export async function fillProject(page: Page, start = '10', end = '20', pic: string = EMPLOYEES.teknisKonsultan): Promise<string> {
  const name = 'Project E2E ' + randomUUID();
  await page.getByRole('textbox', { name: 'Nama Project' }).fill(name);
  await selectOption(page, 'PIC', pic);
  await chooseDate(page, 'Tanggal Mulai', start);
  await chooseDate(page, 'Tanggal Selesai', end);
  return name;
}

export async function createProject(page: Page, orderUrl: string, pic?: string): Promise<string> {
  await page.goto(orderUrl);
  await page.getByRole('link', { name: 'Buat Project' }).click();
  await expect(page).toHaveURL(/\/projects\/create\?order=/);
  const name = await fillProject(page, undefined, undefined, pic);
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
    // Relation manager lazy dimuat Livewire lewat x-intersect: bila panel di bawah viewport (tab di tepi bawah
    // layar), isinya tidak pernah dimuat. Gulir panel aktif ke dalam layar.
    await page.locator('[role="tabpanel"]:visible').first().scrollIntoViewIfNeeded();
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

/**
 * Project Konstruksi: centang tahap. `day` = angka hari di bulan berjalan pada kalender; kosong = bawaan hari ini.
 */
export async function checkStage(page: Page, stageName: string, day?: string): Promise<void> {
  await rowWith(page, stageName).getByRole('button', { name: 'Centang Selesai' }).click();
  const dialog = visibleDialog(page);
  if (day !== undefined) {
    await chooseDate(dialog, 'Tanggal Selesai', day);
    // Panel kalender tetap terbuka setelah tanggal dipilih dan menutupi tombol submit; tutup dengan klik judul modal.
    await dialog.getByRole('heading').first().click();
  }
  await submitAndReloadStages(page, dialog);
}

/**
 * Project Konstruksi: batal centang dengan alasan.
 */
export async function uncheckStage(page: Page, stageName: string, reason: string): Promise<void> {
  await rowWith(page, stageName).getByRole('button', { name: 'Batal Centang' }).click();
  const dialog = visibleDialog(page);
  await dialog.getByRole('textbox', { name: 'Alasan' }).fill(reason);
  await submitAndReloadStages(page, dialog);
}

/**
 * Aksi tahap yang berhasil disegarkan di tempat (StagesRelationManager::runAction). Tunggu respons Livewire dan
 * notifikasi sukses, lalu buka tab Tahap lewat openTab: tanpa ini assertion bisa membaca tabel lama.
 * `.fi-modal` toBeHidden tidak bisa dijadikan penanda karena pembungkusnya bisa dilaporkan hidden walau modal
 * masih terbuka.
 */
export async function submitAndReloadStages(page: Page, dialog: Locator): Promise<void> {
  const submit = dialog.locator('button[type="submit"]');
  await expect(submit).toBeEnabled();
  // Sejak 27 November 2026 aksi tahap menyegarkan di tempat (tanpa redirect): tunggu respons Livewire aksi itu
  // dan notifikasi sukses, lalu buka tab Tahap lagi.
  const updated = page.waitForResponse((response) => response.url().includes('/livewire') && response.request().method() === 'POST');
  await submit.click();
  await updated;
  await expect(page.getByText('Tahap berhasil diperbarui.').last()).toBeVisible();
  await openTab(page, 'Tahap');
}

export function rowWith(page: Page, value: string): Locator {
  return page.getByRole('row').filter({ has: page.getByRole('cell', { name: value, exact: true }) });
}

/** Relation manager "Tahap Pekerjaan" di halaman Tipe Project tidak punya tab dan dimuat lazy saat masuk layar. */
export async function openProjectTypeWorkflows(page: Page): Promise<void> {
  await page.waitForLoadState('networkidle');
  const heading = page.getByRole('heading', { name: 'Tahap Pekerjaan', exact: true });
  for (let attempt = 0; attempt < 3 && !(await heading.isVisible()); attempt++) {
    await page.mouse.wheel(0, 4000);
    await page.waitForTimeout(500);
  }
  await expect(heading).toBeVisible({ timeout: 15_000 });
}

/**
 * Buka tipe project Konsultan bawaan seeder (bukan tipe "E2E …" buatan spec lain) lewat link Lihat atau Ubah,
 * lalu tunggu tabel tahapnya.
 */
const SEEDED_KONSULTAN_TYPE = 'Konsultan Perizinan Lingkungan';

export async function openSeededKonsultanType(page: Page, link: 'Lihat' | 'Ubah' = 'Lihat'): Promise<void> {
  await page.goto('/dashboard/project-types');
  await page.getByRole('searchbox', { name: 'Cari' }).fill(SEEDED_KONSULTAN_TYPE);
  await page.getByRole('row').filter({ hasText: SEEDED_KONSULTAN_TYPE }).first()
    .getByRole('link', { name: link, exact: true }).click();
  await openProjectTypeWorkflows(page);
}
