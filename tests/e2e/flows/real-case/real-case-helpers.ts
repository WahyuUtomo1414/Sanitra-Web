import { expect, type APIRequestContext, type Browser, type Page } from '@playwright/test';
import type { RoleKey } from '../../fixtures/roles';
import { selectField, selectOption } from '../../resources/master-resource';
import { BAST_TEMPLATES, completeBast, fillBastForm, openCreateBast, uploadSigned } from '../helpers/bast-helpers';
import { addDays, chooseFullDate } from '../helpers/konstruksi-helpers';
import { infolistEntry, submitModal } from '../helpers/konsultan-helpers';
import { openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { confirmAction, orderCodePattern, searchOrders, sendQuotation, submitCreate, visibleDialog } from '../helpers/quotation-helpers';

// Helper real case: jam palsu (app/Support/Testing/E2eClock.php) dan quotation dengan nilai nyata.

export const SIGNED_PDF = { name: 'dokumen-ttd.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n') };
export const PHOTO = {
  mimeType: 'image/png',
  buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lXcAAAAASUVORK5CYII=', 'base64'),
};

export function isoDay(date: Date): string {
  const pad = (value: number) => String(value).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function rupiah(amount: number): string {
  return 'Rp ' + String(amount).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

/**
 * Jam aplikasi satu skenario. Mulai bulan depan supaya selalu maju dari jam asli: cookie dan sesi login tetap berlaku.
 */
export class ScenarioClock {
  readonly start: Date;

  constructor(private readonly request: APIRequestContext, startDay: number) {
    const now = new Date();
    this.start = new Date(now.getFullYear(), now.getMonth() + 1, startDay);
  }

  day(offset: number): Date {
    return addDays(this.start, offset);
  }

  async goTo(date: Date): Promise<void> {
    const response = await this.request.post('/__e2e/clock', { form: { now: `${isoDay(date)} 09:00:00` } });
    expect(response.ok(), 'Jam palsu hanya ada di server real case (npm run test:e2e:real-case)').toBe(true);
  }

  async goToDay(offset: number): Promise<void> {
    await this.goTo(this.day(offset));
  }

  /** Jalankan Penjadwal harian pada jam skenario; mengembalikan keluaran tiap perintah. */
  async runDaily(): Promise<Record<string, string>> {
    const response = await this.request.post('/__e2e/run-daily');
    expect(response.ok()).toBe(true);
    return response.json();
  }

  async reset(): Promise<void> {
    await this.request.post('/__e2e/clock', { form: { now: '' } });
  }
}

/** Buka satu halaman per role; `close` menutup semuanya. */
export async function openRoles<K extends RoleKey>(browser: Browser, roles: K[]): Promise<Record<K, Page> & { close: () => Promise<void> }> {
  const pages = {} as Record<K, Page>;
  for (const role of roles) {
    pages[role] = await rolePage(browser, role);
  }
  return Object.assign(pages, { close: async () => { await Promise.all(roles.map((role) => pages[role].context().close())); } });
}

export type RealTerm = { name: string; percentage: string; threshold: string; retention?: boolean };
export type RealItem = { name: string; unit: string; qty: number; price: number };
export type RealQuotation = { code: string; editUrl: string; viewUrl: string };

/** Quotation PPN Exclude dengan klien baru. `terms` kosong = termin diisi pemanggil (mis. Pakai Template). */
export async function createRealQuotation(page: Page, data: { client: string; projectType: string; items: RealItem[]; terms: RealTerm[] }): Promise<RealQuotation> {
  await page.goto('/dashboard/quotations/create');
  await page.getByRole('button', { name: /Tambah Klien/i }).click();
  const clientDialog = visibleDialog(page);
  await clientDialog.getByRole('textbox', { name: 'Nama Klien' }).fill(data.client);
  await clientDialog.getByRole('textbox', { name: 'Email Umum' }).fill(`klien-${Date.now()}@example.test`);
  await clientDialog.getByRole('textbox', { name: 'Telepon Umum' }).fill('02175001234');
  await clientDialog.getByRole('textbox', { name: 'Alamat' }).fill('Jl. Raya Serpong No. 10, Tangerang Selatan');
  await submitCreate(clientDialog);
  await expect(selectField(page, /^Klien\*?$/).getByText(data.client, { exact: true })).toBeVisible();
  await selectOption(page, 'Tipe Proyek', data.projectType);
  await selectOption(page, 'PPN', 'PPN Exclude');
  await submitCreate(page);
  await expect(page).toHaveURL(/\/dashboard\/quotations\/[^/]+\/edit$/);

  const editUrl = page.url();
  const code = await page.getByRole('textbox', { name: 'Nomor Quotation' }).inputValue();

  await page.getByRole('tab', { name: 'Item', exact: true }).click();
  for (const item of data.items) {
    await page.getByRole('button', { name: /^Buat item$/i }).click();
    const dialog = visibleDialog(page);
    await selectOption(page, 'Item', item.name);
    await selectOption(page, 'Unit', item.unit);
    await dialog.getByRole('spinbutton', { name: 'Jumlah' }).fill(String(item.qty));
    await dialog.getByRole('textbox', { name: 'Harga Satuan' }).fill(String(item.price));
    await submitCreate(dialog);
    await expect(dialog).toBeHidden();
    await expect(page.getByRole('row').filter({ hasText: item.name })).toContainText(rupiah(item.qty * item.price));
  }

  if (data.terms.length > 0) {
    await page.getByRole('tab', { name: 'Skema Termin' }).click();
  }
  for (const term of data.terms) {
    await page.getByRole('button', { name: /^Buat skema termin$/i }).click();
    const dialog = visibleDialog(page);
    await dialog.getByRole('textbox', { name: 'Nama Termin' }).fill(term.name);
    await dialog.getByRole('spinbutton', { name: 'Persentase' }).fill(term.percentage);
    await dialog.getByRole('spinbutton', { name: 'Threshold Progres' }).fill(term.threshold);
    if (term.retention) {
      await dialog.getByRole('switch', { name: 'Retensi' }).click();
    }
    await submitCreate(dialog);
    await expect(dialog).toBeHidden();
    await expect(rowWith(page, term.name)).toContainText(term.percentage + '%');
  }

  return { code, editUrl, viewUrl: editUrl.replace(/\/edit$/, '') };
}

export async function expectTotals(page: Page, totals: { subtotal: number; vat: number; total: number }): Promise<void> {
  await expect(infolistEntry(page, 'Subtotal')).toHaveText(rupiah(totals.subtotal));
  await expect(infolistEntry(page, 'PPN')).toHaveText(rupiah(totals.vat));
  await expect(infolistEntry(page, 'Grand Total')).toHaveText(rupiah(totals.total));
}

/** Kirim dan setujui quotation; mengembalikan URL Sales Order yang terbentuk. */
export async function sendAndApprove(page: Page, quotation: RealQuotation): Promise<string> {
  await page.goto(quotation.viewUrl);
  await sendQuotation(page);
  await confirmAction(page, 'Setujui Penawaran', 'Ya, setujui');
  await expect(page.getByText('Disetujui', { exact: true }).first()).toBeVisible();
  const row = await searchOrders(page, quotation.code);
  await expect(row).toContainText('Berjalan');
  await expect(row.getByRole('cell', { name: orderCodePattern })).toBeVisible();
  await row.getByRole('link', { name: 'Lihat', exact: true }).click();
  await expect(page).toHaveURL(/\/sales-orders\/\d+$/);
  return page.url();
}

/** PPIC membuat project (Konsultan atau Support Service) dari Sales Order dengan tanggal lengkap. */
export async function createRealProject(page: Page, orderUrl: string, data: { name: string; pic: string; start: Date; end: Date }): Promise<string> {
  await page.goto(orderUrl);
  await page.getByRole('link', { name: 'Buat Project' }).click();
  await expect(page).toHaveURL(/\/projects\/create\?order=/);
  await page.waitForLoadState('networkidle');
  await page.getByRole('textbox', { name: 'Nama Project' }).fill(data.name);
  await selectOption(page, 'PIC', data.pic);
  await chooseFullDate(page, 'Tanggal Mulai', data.start);
  await chooseFullDate(page, 'Tanggal Selesai', data.end);
  await submitCreate(page);
  await expect(page).toHaveURL(/\/projects\/\d+$/);
  return page.url();
}

export async function expectStatus(page: Page, url: string, label: string, status: string): Promise<void> {
  await page.goto(url);
  await expect(infolistEntry(page, label)).toHaveText(new RegExp(`^\\s*${status}\\s*$`));
}

export async function openIssue(page: Page, projectUrl: string, description: string, attachment?: string): Promise<void> {
  await page.goto(projectUrl);
  await openTab(page, 'Kendala');
  await page.getByRole('button', { name: 'Catat Kendala', exact: true }).click();
  const dialog = visibleDialog(page);
  await dialog.getByRole('textbox', { name: /^Uraian Kendala\*?$/ }).fill(description);
  if (attachment !== undefined) {
    await dialog.locator('input[type="file"]').setInputFiles({ name: attachment, ...PHOTO });
    await expect(dialog.getByText('Pengunggahan selesai').first()).toBeVisible();
  }
  await submitModal(page);
  await expect(page.getByText(/Project terkendala[.:]/).first()).toBeVisible();
}

export async function resolveIssue(page: Page, projectUrl: string, description: string, notes: string): Promise<void> {
  await page.goto(projectUrl);
  await openTab(page, 'Kendala');
  await rowWith(page, description).getByRole('button', { name: 'Selesaikan', exact: true }).click();
  await visibleDialog(page).getByRole('textbox', { name: /^Catatan Penyelesaian\*?$/ }).fill(notes);
  await submitModal(page);
  await expect(page.getByText(/Project terkendala[.:]/)).toHaveCount(0);
}

/** Finance menolak pembayaran yang baru dicatat. */
export async function rejectPayment(page: Page, paymentUrl: string, reason: string): Promise<void> {
  await page.goto(paymentUrl);
  await page.getByRole('button', { name: 'Tolak Pembayaran', exact: true }).click();
  await visibleDialog(page).getByRole('textbox', { name: /^Alasan Penolakan\*?$/ }).fill(reason);
  await submitModal(page);
  await expect(page.getByText('Pembayaran ditolak.')).toBeVisible();
}

/**
 * Teknis membuat BAST dari tahap project dengan template yang sesuai, menjawab Ya semua butir, lalu mengunggah dokumen
 * bertanda tangan. Tahap BAST I/BAST II memakai template bernama sama; tahap lain memakai template Konsultan.
 */
export async function signedBast(page: Page, projectUrl: string, stage: string, submittedBy: string): Promise<void> {
  const template = stage === 'BAST I' || stage === 'BAST II' ? stage : BAST_TEMPLATES.konsultan;
  await openCreateBast(page, projectUrl);
  await fillBastForm(page, { stage, template, handoverBy: submittedBy });
  await page.getByRole('textbox', { name: 'Laporan Pekerjaan' }).fill(`Pekerjaan ${stage} diterima dengan baik.`);
  await page.getByRole('textbox', { name: 'Jabatan Penerima' }).fill('Manajer Fasilitas');
  await submitCreate(page);
  await expect(page).toHaveURL(/\/basts\/\d+\/edit$/);
  const bast = page.url().replace(/\/edit$/, '');
  const questions = await itemsOf(page);
  await completeBast(page, bast, questions);
  await uploadSigned(page, bast);
}

/** Teks semua butir pada tabel butir halaman Ubah BAST. */
async function itemsOf(page: Page): Promise<string[]> {
  const cells = page.locator('section').filter({ has: page.getByRole('heading', { name: 'Butir Pemeriksaan' }) })
    .locator('tbody tr td:nth-child(2)');
  return (await cells.allInnerTexts()).map((text) => text.replace(/\s*\*\s*$/, '').trim());
}
