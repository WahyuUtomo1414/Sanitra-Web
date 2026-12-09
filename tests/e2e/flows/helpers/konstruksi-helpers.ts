import { randomUUID } from 'node:crypto';
import { expect, type Locator, type Page } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import { submitCreate, visibleDialog } from './quotation-helpers';
import { EMPLOYEES, PROJECT_TYPES } from '../../fixtures/master-data';

// Helper E2E Konstruksi bertingkat (docs/task/konstruksi-bertingkat). Menggantikan planning-helpers.ts lama
// (planning berbentuk repeater dan tahap datar). Hanya dipakai spec di flows/konstruksi; spec Konsultan tidak
// memakai file ini.

export const TERMS: [string, string, string][] = [['Termin Awal', '40', '10'], ['Pelunasan', '60', '100']];

/** Opsi approvedOrder untuk project Konstruksi: item quotation harus item alur Konstruksi (ItemSeeder). */
export const CONSTRUCTION_ORDER = {
  projectType: PROJECT_TYPES.konstruksi,
  terms: TERMS,
  item: { name: 'Pembangunan Sistem IPAL Biofilter', unit: 'Paket' },
};

/** Tipe Konstruksi kecil khusus E2E (E2eKonstruksiRingkasSeeder): 4 tahap, 5 baris dijadwalkan. */
export const COMPACT_ORDER = { ...CONSTRUCTION_ORDER, projectType: 'Konstruksi Ringkas E2E (Konstruksi)' };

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
  const month = picker.locator('select.fi-fo-date-time-picker-month-select');
  // Kolom tahun diproses dengan jeda (debounce): hari yang diklik terlalu cepat memakai tahun lama. Ulangi sampai cocok.
  await expect(async () => {
    if (!(await month.isVisible())) {
      await input.click();
    }
    await month.selectOption(String(date.getMonth()));
    await picker.locator('input.fi-fo-date-time-picker-year-input').fill(String(date.getFullYear()));
    await picker.getByRole('grid').getByText(String(date.getDate()), { exact: true }).click();
    await expect(input).toHaveValue(new RegExp(`^0?${date.getDate()} .*${date.getFullYear()}$`), { timeout: 1_000 });
  }).toPass({ timeout: 20_000 });
}

export function addDays(date: Date, days: number): Date {
  const result = new Date(date);
  result.setDate(result.getDate() + days);
  return result;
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
  // Tunggu Livewire selesai memuat; di server yang lebih lambat isian yang diketik terlalu awal bisa tertimpa render ulang.
  await page.waitForLoadState('networkidle');
  const name = page.getByRole('textbox', { name: 'Nama Project' });
  const projectName = 'Project E2E Konstruksi ' + randomUUID();
  await name.fill(projectName);
  await selectOption(page, 'PIC', EMPLOYEES.teknisKonstruksi);
  await chooseFullDate(page, 'Tanggal Mulai', period.start);
  await chooseFullDate(page, 'Tanggal Selesai', period.end);
  if ((await name.inputValue()) !== projectName) {
    await name.fill(projectName);
  }
  await submitCreate(page);
  await expect(page).toHaveURL(/\/projects\/\d+\/planning$/);
  await expect(page.getByRole('heading', { name: 'Tahap & jadwal' })).toBeVisible();

  return page.url().replace(/\/planning$/, '');
}

/**
 * Baris tabel (halaman Planning, tab Tahap, atau master) yang sel No-nya persis `number` ("1" atau "1.1").
 */
export function tableRow(page: Page, number: string): Locator {
  return page.locator('tr.fi-ta-row').filter({ has: page.getByRole('cell', { name: number, exact: true }) });
}

export const planningRow = tableRow;

/** Aksi baris tabel Filament (Sub, Ubah, Hapus, Lihat, Override). Di halaman Planning pindah ke tampilan Tabel dulu. */
export async function rowAction(page: Page, number: string, action: string | RegExp): Promise<Locator> {
  await page.waitForLoadState('networkidle');
  await showPlanningView(page, 'Tabel');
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

/**
 * Pindah tampilan card Planning (Gantt / Tabel). Pilihan diingat per sesi login; tidak melakukan apa-apa di luar
 * halaman Planning.
 */
export async function showPlanningView(page: Page, view: 'Gantt' | 'Tabel'): Promise<void> {
  if (! /\/planning$/.test(new URL(page.url()).pathname)) {
    return;
  }

  const ganttShown = await page.locator('.sanitra-gantt').count() > 0;
  if (ganttShown === (view === 'Gantt')) {
    return;
  }

  const response = page.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST');
  await page.getByRole('button', { name: view, exact: true }).click();
  await response;
  await expect(page.locator('.sanitra-gantt')).toHaveCount(view === 'Gantt' ? 1 : 0);
}

/** Baris Gantt halaman Planning berdasarkan nomor tampilannya ("1", "1.1"). */
export function ganttRow(page: Page, number: string): Locator {
  return page.locator(`.sanitra-gantt-row[data-stage="${number}"]`);
}

/** Lebar satu hari di skala Hari (px), sama dengan dayWidth() di gantt.blade.php. */
const GANTT_DAY = 34;

/**
 * Gulir baris ke layar (lewat kolom kiri, agar timeline tidak ikut tergulir ke samping), lalu kembalikan timeline ke
 * hari ke-0. Gantt menggulir ke "hari ini" saat dibuka, dan hari ke-0 harus terlihat di samping kolom kiri.
 */
async function resetGanttScroll(page: Page, target: Locator): Promise<void> {
  await target.locator('xpath=ancestor::div[contains(@class, "sanitra-gantt-row")][1]').locator('.sanitra-gantt-left').scrollIntoViewIfNeeded();
  await page.locator('.sanitra-gantt-scroll').evaluate((scroller) => { scroller.scrollLeft = 0; });
}

/** Seret mouse di area jadwal satu baris dari hari ke-`from` sampai ke-`to` (0 = tanggal mulai Gantt). */
async function dragAcrossDays(page: Page, target: Locator, origin: Locator, from: number, to: number): Promise<void> {
  await resetGanttScroll(page, target);
  const box = await origin.boundingBox();
  const targetBox = await target.boundingBox();
  if (box === null || targetBox === null) {
    throw new Error('Baris Gantt tidak terlihat.');
  }

  const y = targetBox.y + targetBox.height / 2;
  const response = page.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST');
  await page.mouse.move(box.x + (from + 0.5) * GANTT_DAY, y);
  await page.mouse.down();
  await page.mouse.move(box.x + (to + 0.5) * GANTT_DAY, y, { steps: 6 });
  await page.mouse.up();
  await response;
}

/** Isi tanggal baris kosong dengan klik lalu seret di barisnya (hari ke-`from` s.d. ke-`to`). */
export async function drawSchedule(page: Page, number: string, from: number, to: number): Promise<void> {
  await showPlanningView(page, 'Gantt');
  const track = ganttRow(page, number).locator('.sanitra-gantt-track.is-drawable');
  await dragAcrossDays(page, track, track, from, to);
  await expect(ganttRow(page, number).locator('.sanitra-gantt-empty')).toHaveCount(0);
}

/**
 * Seret bar yang sudah bertanggal sejauh `days` hari: `move` = badan bar, `start`/`end` = ujung kiri/kanan.
 */
export async function dragBar(page: Page, number: string, mode: 'move' | 'start' | 'end', days: number): Promise<void> {
  await showPlanningView(page, 'Gantt');
  const bar = ganttRow(page, number).locator('.sanitra-gantt-bar.is-draggable');
  const grip = mode === 'move' ? bar : bar.locator(`[data-handle="${mode}"]`);
  await resetGanttScroll(page, bar);
  const box = await grip.boundingBox();
  if (box === null) {
    throw new Error(`Bar ${number} tidak terlihat.`);
  }

  const x = box.x + box.width / 2;
  const y = box.y + box.height / 2;
  const response = page.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST');
  await page.mouse.move(x, y);
  await page.mouse.down();
  await page.mouse.move(x + days * GANTT_DAY, y, { steps: 6 });
  await expect(ganttRow(page, number).locator('.sanitra-gantt-drag-label')).toBeVisible();
  await page.mouse.up();
  await response;
}

/**
 * Pindah urutan sub-pekerjaan dengan seret vertikal: lewat nama pekerjaan atau lewat badan bar Gantt
 * (gerak vertikal pada bar = urutan, gerak horizontal = tanggal).
 */
export async function reorderRow(page: Page, number: string, targetNumber: string, placement: 'before' | 'after', via: 'name' | 'bar'): Promise<void> {
  await showPlanningView(page, 'Gantt');
  const source = ganttRow(page, number);
  const grip = via === 'name' ? source.locator('.c-name') : source.locator('.sanitra-gantt-bar.is-draggable');
  await resetGanttScroll(page, grip);
  const from = await grip.boundingBox();
  const to = await ganttRow(page, targetNumber).boundingBox();
  if (from === null || to === null) {
    throw new Error(`Baris ${number} atau ${targetNumber} tidak terlihat.`);
  }

  const x = from.x + Math.min(from.width / 2, 40);
  const y = from.y + from.height / 2;
  const response = page.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST');
  await page.mouse.move(x, y);
  await page.mouse.down();
  await page.mouse.move(x, placement === 'before' ? to.y + 6 : to.y + to.height - 6, { steps: 8 });
  await expect(source).toHaveClass(/is-reordering/);
  await expect(ganttRow(page, targetNumber)).toHaveClass(placement === 'before' ? /is-drop-before/ : /is-drop-after/);
  await page.mouse.up();
  await response;
}

/** Buka menu ⋯ baris Gantt lalu pilih item; kembalikan modal yang terbuka. */
export async function ganttAction(page: Page, number: string, item: string | RegExp): Promise<Locator> {
  await showPlanningView(page, 'Gantt');
  await page.waitForLoadState('networkidle');
  await ganttRow(page, number).locator('.sanitra-gantt-dots').click();
  await ganttRow(page, number).getByRole('menuitem', { name: item }).click();
  const dialog = visibleDialog(page);
  await expect(dialog.getByRole('heading').first()).toBeVisible();

  return dialog;
}

/**
 * Jadwalkan semua baris yang belum bertanggal dengan seret di Gantt (tanpa isi tanggal otomatis, paket 08 §8.6).
 * Baris ke-k mendapat hari ke-2k s.d. 2k+1 (berulang tiap 6 baris agar tetap di area yang terlihat).
 */
export async function scheduleEmptyRows(page: Page): Promise<void> {
  await showPlanningView(page, 'Gantt');
  for (let index = 0; ; index++) {
    const empty = page.locator('.sanitra-gantt-row:has(.sanitra-gantt-track.is-drawable)').first();
    if (await empty.count() === 0) {
      break;
    }
    const number = await empty.getAttribute('data-stage');
    await drawSchedule(page, number ?? '', (index % 6) * 2, (index % 6) * 2 + 1);
  }
  await expect(page.getByText('Siap difinalisasi')).toBeVisible();
}

export async function finalizePlanning(page: Page): Promise<void> {
  await page.waitForLoadState('networkidle');
  await page.getByRole('button', { name: 'Finalisasi', exact: true }).click();
  await visibleDialog(page).getByRole('button', { name: /Konfirmasi|Confirm/ }).click();
  await expect(page).toHaveURL(/\/projects\/\d+$/);
}

/**
 * Project Konstruksi siap dicentang: planning dari master, semua baris dijadwalkan lewat seret Gantt, lalu difinalisasi.
 */
export async function createConstructionProject(page: Page, orderUrl: string): Promise<string> {
  const project = await createPlanningProject(page, orderUrl);
  await scheduleEmptyRows(page);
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
/** Progress tepat (desimal, koma Indonesia), mis. 2.5 → "Progress 2,5%". */
export async function expectProgress(page: Page, progress: number, done: number, total: number): Promise<void> {
  const label = String(progress).replace('.', ',');
  await expect(page.getByText(`Progress ${label}% · ${done} dari ${total} pekerjaan selesai.`)).toBeVisible();
}
