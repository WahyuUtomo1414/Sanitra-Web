import { randomUUID } from 'node:crypto';
import { expect, type Locator, type Page } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import { submitCreate, visibleDialog } from './quotation-helpers';

// Helper E2E Konstruksi bertingkat (docs/task/konstruksi-bertingkat). Menggantikan planning-helpers.ts lama
// (planning berbentuk repeater dan tahap datar). Hanya dipakai spec di flows/konstruksi; spec Konsultan tidak
// memakai file ini.

export const TERMS: [string, string, string][] = [['Termin Awal', '40', '10'], ['Pelunasan', '60', '100']];

/** Opsi approvedOrder untuk project Konstruksi: item quotation harus item alur Konstruksi (ItemSeeder). */
export const CONSTRUCTION_ORDER = {
  projectType: 'Konstruksi',
  terms: TERMS,
  item: { name: 'Pembangunan Sistem IPAL Biofilter', unit: 'Paket' },
};

/**
 * Pohon tahap Konstruksi dari ProjectSeeder: nomor tampilan → nama. Tahap 1, 2, dan 7 punya sub-pekerjaan,
 * sehingga ada 16 baris daun (yang dicentang).
 */
export const SEEDED_TREE: [string, string][] = [
  ['1', 'Mobilisasi'], ['1.1', 'Personel'], ['1.2', 'Peralatan'],
  ['2', 'Persiapan'], ['2.1', 'Pembuatan bedeng'], ['2.2', 'Pembuatan penutup proyek'],
  ['3', 'Galian Tanah'], ['4', 'Bekisting & Pembesian'], ['5', 'Coring'], ['6', 'Instalasi MEP'],
  ['7', 'Finishing'], ['7.1', 'Plester'], ['7.2', 'Aci'], ['7.3', 'Cat / water proofing'], ['7.4', 'Pemasangan manhole'],
  ['8', 'Test & Commissioning'], ['9', 'BAST I'], ['10', 'Masa Pemeliharaan'], ['11', 'BAST II'],
];
export const PARENT_NUMBERS = ['1', '2', '7'];
export const LEAF_NUMBERS = SEEDED_TREE.map(([number]) => number)
  .filter((number) => !PARENT_NUMBERS.includes(number));

/**
 * Pilih tanggal lengkap (bulan dan tahun mana pun) pada DatePicker Filament non-native.
 */
export async function chooseFullDate(container: Page | Locator, label: string, date: Date): Promise<void> {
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

/** Tanggal ISO lokal (YYYY-MM-DD), untuk input type=date di Gantt. */
export function isoDate(date: Date): string {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/** Format tanggal tabel Filament locale id (`d M Y`). */
export function displayDate(date: Date): string {
  return `${String(date.getDate()).padStart(2, '0')} ${MONTHS[date.getMonth()]} ${date.getFullYear()}`;
}

/**
 * Periode project untuk spec: tanggal 5–25 dalam satu bulan. Bulan berjalan, kecuali hari ini tanggal 1–4
 * (hari ini akan sebelum tanggal mulai sehingga tanggal selesai bawaan "hari ini" ditolak): pakai bulan lalu.
 */
export function constructionPeriod(today: Date = new Date()): { start: Date; end: Date } {
  const month = today.getDate() < 5 ? today.getMonth() - 1 : today.getMonth();

  return {
    start: new Date(today.getFullYear(), month, 5),
    end: new Date(today.getFullYear(), month, 25),
  };
}

/**
 * PPIC membuat project dari SO Konstruksi: belum ada tahap pelaksanaan, langsung diarahkan ke halaman Planning
 * (Draft versi 1, disalin dari master tahap + sub-pekerjaan).
 */
export async function createPlanningProject(page: Page, orderUrl: string, period = constructionPeriod()): Promise<string> {
  await page.goto(orderUrl);
  await page.getByRole('link', { name: 'Buat Project' }).click();
  await expect(page).toHaveURL(/\/projects\/create\?order=/);
  await expect(page.getByText('Tahap pelaksanaan dibuat setelah planning difinalisasi.')).toBeVisible();
  await page.getByRole('textbox', { name: 'Nama Project' }).fill('Project E2E Konstruksi ' + randomUUID());
  await selectOption(page, 'PIC', 'Ahmad Fauzi');
  await chooseFullDate(page, 'Tanggal Mulai', period.start);
  await chooseFullDate(page, 'Tanggal Selesai', period.end);
  await submitCreate(page);
  await expect(page).toHaveURL(/\/projects\/\d+\/planning$/);
  await expect(planningRow(page, '1')).toBeVisible();

  return page.url().replace(/\/planning$/, '');
}

/**
 * Baris tabel (halaman Planning, tab Tahap, atau master) yang sel No-nya persis `number` ("1" atau "1.1").
 */
export function tableRow(page: Page, number: string): Locator {
  return page.locator('tr.fi-ta-row').filter({ has: page.getByRole('cell', { name: number, exact: true }) });
}

export const planningRow = tableRow;

/** Aksi baris tabel Filament (Sub, Ubah, Hapus, Lihat, Override). */
export async function rowAction(page: Page, number: string, action: string | RegExp): Promise<Locator> {
  await page.waitForLoadState('networkidle');
  // Eksak: sel tabel juga berupa tombol (mis. "1 sub-pekerjaan"), jadi "Sub" tidak boleh cocok sebagian.
  await tableRow(page, number).getByRole('button', { name: action, exact: typeof action === 'string' }).first().click();
  const dialog = visibleDialog(page);
  // Elemen role=dialog Filament tidak punya bounding box (lihat visibleDialog): periksa judulnya.
  await expect(dialog.getByRole('heading').first()).toBeVisible();

  return dialog;
}

/** Klik tombol submit modal dan tunggu respons Livewire-nya. */
export async function submitDialog(page: Page, dialog: Locator, label: string | RegExp): Promise<void> {
  const button = dialog.getByRole('button', { name: label });
  await expect(button).toBeEnabled();
  const response = page.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST');
  await button.click();
  await response;
}

/** Susun jadwal otomatis untuk baris yang belum bertanggal (berurutan, durasi sebanding bobot). */
export async function fillEmptyDates(page: Page): Promise<void> {
  await page.getByRole('button', { name: 'Susun Jadwal Otomatis', exact: true }).click();
  const dialog = visibleDialog(page);
  await submitDialog(page, dialog, 'Ya, susun');
  await expect(page.getByText(/pekerjaan dijadwalkan\./).last()).toBeVisible();
  await expect(page.getByText('Siap difinalisasi')).toBeVisible();
}

export async function finalizePlanning(page: Page): Promise<void> {
  await page.waitForLoadState('networkidle');
  await page.getByRole('button', { name: 'Finalisasi', exact: true }).click();
  await visibleDialog(page).getByRole('button', { name: /Konfirmasi|Confirm/ }).click();
  await expect(page).toHaveURL(/\/projects\/\d+$/);
}

/**
 * Project Konstruksi siap dicentang: planning dari master, tanggal diisi otomatis, lalu difinalisasi.
 */
export async function createConstructionProject(page: Page, orderUrl: string): Promise<string> {
  const project = await createPlanningProject(page, orderUrl);
  await fillEmptyDates(page);
  await finalizePlanning(page);
  await expect(page).toHaveURL(project);

  return project;
}

/** Checkbox kolom Selesai pada tab Tahap. */
export function stageBox(page: Page, number: string): Locator {
  return tableRow(page, number).getByRole('checkbox');
}

/** Klik checkbox tahap dan kembalikan modal yang terbuka (form atau alert). */
export async function openStageBox(page: Page, number: string): Promise<Locator> {
  await page.waitForLoadState('networkidle');
  await stageBox(page, number).click();
  const dialog = visibleDialog(page);
  // Elemen role=dialog Filament tidak punya bounding box (lihat visibleDialog): periksa judulnya.
  await expect(dialog.getByRole('heading').first()).toBeVisible();

  return dialog;
}

export async function closeDialog(page: Page, dialog: Locator): Promise<void> {
  await dialog.getByRole('button', { name: /^(Tutup|Batal)$/ }).first().click();
  await expect(visibleDialog(page)).toHaveCount(0);
}

async function submitStage(page: Page, dialog: Locator, label: string): Promise<void> {
  await submitDialog(page, dialog, label);
  await expect(page.getByText('Tahap berhasil diperbarui.').last()).toBeVisible();
  await expect(visibleDialog(page)).toHaveCount(0);
}

/** Centang baris daun dengan tanggal bawaan (hari ini). */
export async function checkLeaf(page: Page, number: string): Promise<void> {
  const dialog = await openStageBox(page, number);
  await expect(dialog.getByRole('heading', { name: new RegExp(`^Tandai selesai · ${number.replace('.', '\\.')} `) })).toBeVisible();
  await submitStage(page, dialog, 'Tandai selesai');
  await expect(stageBox(page, number)).toHaveAttribute('aria-checked', 'true');
}

/** Batal centang baris daun dengan alasan. */
export async function uncheckLeaf(page: Page, number: string, reason: string): Promise<void> {
  const dialog = await openStageBox(page, number);
  await expect(dialog.getByRole('heading', { name: 'Batalkan status selesai?' })).toBeVisible();
  await dialog.getByRole('textbox', { name: 'Alasan batal' }).fill(reason);
  await submitStage(page, dialog, 'Ya, batalkan');
  await expect(stageBox(page, number)).toHaveAttribute('aria-checked', 'false');
}

/** Ringkasan tab Tahap: "Progress n% · x dari y pekerjaan selesai." */
export async function expectProgress(page: Page, progress: number, done: number, total: number): Promise<void> {
  await expect(page.getByText(`Progress ${progress}% · ${done} dari ${total} pekerjaan selesai.`)).toBeVisible();
}
