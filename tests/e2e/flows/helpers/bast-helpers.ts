import { expect, type Locator, type Page } from '@playwright/test';
import { selectField, selectOption } from '../../resources/master-resource';
import { submitModal } from './konsultan-helpers';
import { openTab } from './project-helpers';
import { submitCreate, visibleDialog } from './quotation-helpers';

// Helper BAST versi SRS (docs/task/bast/README.md): BAST dibuat per tahap pekerjaan dari template bertipe project,
// butir diisi Ya/Tidak di halaman Ubah, lalu Lengkap → PDF → unggah bertanda tangan → Ditandatangani.

/** Template contoh dari BastSeeder. */
export const BAST_TEMPLATES = {
  konsultan: 'BAST Pekerjaan Konsultan',
  konstruksiI: 'BAST I',
  konstruksiII: 'BAST II',
} as const;

/** Butir template BAST Pekerjaan Konsultan, keduanya wajib. */
export const KONSULTAN_ITEMS = [
  'Seluruh pekerjaan telah selesai sesuai lingkup pekerjaan.',
  'Laporan hasil pekerjaan telah diserahkan dan disetujui pemberi kerja.',
] as const;

export const SIGNED_BAST_PDF = {
  name: 'bast-ttd.pdf',
  mimeType: 'application/pdf',
  buffer: Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF'),
};

export type BastInput = {
  /** Jenis BAST; bawaan Dengan Pemeriksaan. */
  kind?: 'Dengan Pemeriksaan' | 'Langsung';
  stage?: string;
  template?: string;
  workName?: string;
  handoverBy: string;
  receiver?: string;
};

/** Buka form Buat BAST dari tombol di halaman project (tab BAST). */
export async function openCreateBast(page: Page, projectUrl: string): Promise<void> {
  await page.goto(projectUrl);
  await openTab(page, 'BAST');
  await page.getByRole('tabpanel', { name: 'BAST' }).getByRole('link', { name: 'Buat BAST' }).click();
  await expect(page).toHaveURL(/\/basts\/create\?project=/);
}

/** Isi form Buat BAST yang sudah terbuka. Tahap mengisi nama pekerjaan, jadi nama pekerjaan diisi sesudahnya. */
export async function fillBastForm(page: Page, input: BastInput): Promise<void> {
  if (input.kind !== undefined) {
    await chooseKind(page, input.kind);
  }
  if (input.stage !== undefined) {
    // Opsi dicari di listbox Tahap Pekerjaan saja: <select> Template BAST juga punya opsi "BAST I"/"BAST II" (tersembunyi
    // sampai template dipilih) sehingga getByRole('option') tanpa batas bisa menunjuk ke sana dan klik menunggu selamanya.
    await selectField(page, 'Tahap Pekerjaan').click();
    await page.getByRole('combobox', { name: /^Tahap Pekerjaan\*?: Cari$/ }).fill(input.stage);
    await page.getByRole('listbox', { name: /^Tahap Pekerjaan\*?$/ }).getByRole('option', { name: input.stage, exact: true }).click();
    await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue(input.stage);
  }
  if (input.template !== undefined) {
    await selectOption(page, 'Template BAST', input.template);
  }
  if (input.workName !== undefined) {
    await page.getByRole('textbox', { name: 'Nama Pekerjaan' }).fill(input.workName);
  }
  await page.getByRole('textbox', { name: 'Laporan Pekerjaan' }).fill('Pekerjaan diserahterimakan.');
  await selectOption(page, 'Pihak yang Menyerahkan', input.handoverBy);
  await page.getByRole('textbox', { name: 'Nama Penerima' }).fill(input.receiver ?? 'Rina Wibawa');
}

/** Pilih Jenis BAST di form Buat; tombol pilihan berupa radio berlabel. */
export async function chooseKind(page: Page, kind: NonNullable<BastInput['kind']>): Promise<void> {
  await page.locator('label').filter({ hasText: new RegExp(`^\\s*${kind}\\s*$`) }).click();
  await expect(page.getByRole('radio', { name: kind })).toBeChecked();
}

/**
 * Buat BAST lalu kembalikan URL halaman Lihat. Dengan Pemeriksaan: aplikasi membuka halaman Ubah untuk mengisi butir
 * dan status Draft. Langsung: aplikasi membuka halaman Lihat dan status langsung Lengkap.
 */
export async function createBast(page: Page, projectUrl: string, input: BastInput): Promise<string> {
  await openCreateBast(page, projectUrl);
  await fillBastForm(page, input);
  await submitCreate(page);
  if (input.kind === 'Langsung') {
    await expect(page).toHaveURL(/\/basts\/\d+$/);
    await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
    return page.url();
  }
  await expect(page).toHaveURL(/\/basts\/\d+\/edit$/);
  const view = page.url().replace(/\/edit$/, '');
  await page.goto(view);
  await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();
  return view;
}

/** Kartu butir di bagian Butir Pemeriksaan halaman Ubah BAST (satu kartu per butir). */
export function itemRow(page: Page, question: string): Locator {
  return itemCards(page).filter({ hasText: question });
}

/** Buka halaman Ubah BAST di langkah Butir Pemeriksaan (halaman Ubah dibagi per langkah sejak 18 Desember 2026). */
export async function openInspectionStep(page: Page, bastUrl: string): Promise<void> {
  await page.goto(bastUrl + '/edit');
  const stepButton = page.getByRole('button', { name: /^Butir Pemeriksaan/ });
  // Di HP hanya langkah aktif yang tampil di kepala wizard; pindah langkah lewat tombol Selanjutnya.
  if (await stepButton.isVisible()) {
    await stepButton.click();
  } else {
    await page.getByRole('button', { name: 'Selanjutnya', exact: true }).click();
  }
  await expect(itemCards(page).first()).toBeVisible();
}

/** Semua kartu butir di halaman Ubah BAST. */
export function itemCards(page: Page): Locator {
  return page.locator('.fi-fo-repeater-item');
}

/** Teks pertanyaan semua butir di halaman Ubah BAST, tanpa tanda wajib. */
export async function itemQuestions(page: Page): Promise<string[]> {
  return (await itemCards(page).locator('.fi-in-entry-content').allInnerTexts())
    .map((text) => text.replace(/^\d+\.\s*/, '').replace(/\s*\*\s*$/, '').trim());
}

/** Jawab butir di halaman Ubah BAST lalu simpan. Butir yang tidak disebut dibiarkan. */
export async function answerItems(
  page: Page,
  bastUrl: string,
  answers: Record<string, { answer?: 'Ya' | 'Tidak'; notes?: string }>,
): Promise<void> {
  await openInspectionStep(page, bastUrl);
  for (const [question, { answer, notes }] of Object.entries(answers)) {
    const row = itemRow(page, question);
    await expect(row).toHaveCount(1);
    if (answer !== undefined) {
      await row.getByRole('button', { name: answer, exact: true }).click();
    }
    if (notes !== undefined) {
      await row.getByRole('textbox', { name: 'Catatan' }).fill(notes);
    }
  }
  await page.getByRole('button', { name: 'Simpan', exact: true }).click();
  await expect(page).toHaveURL(new RegExp(`${bastUrl.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}$`));
}

/** Jawab Ya untuk semua butir pada daftar, sehingga BAST menjadi Lengkap. */
export async function completeBast(page: Page, bastUrl: string, questions: readonly string[] = KONSULTAN_ITEMS): Promise<void> {
  await answerItems(page, bastUrl, Object.fromEntries(questions.map((question) => [question, { answer: 'Ya' as const }])));
  await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
}

/** Unggah dokumen bertanda tangan dari halaman Lihat BAST yang berstatus Lengkap. */
export async function uploadSigned(page: Page, bastUrl: string): Promise<void> {
  await page.goto(bastUrl);
  await page.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' }).click();
  const dialog = visibleDialog(page);
  await dialog.locator('input[type="file"]').setInputFiles(SIGNED_BAST_PDF);
  await expect(dialog.getByText('Pengunggahan selesai').first()).toBeVisible();
  await submitModal(page);
  await expect(page.getByText('Dokumen bertanda tangan berhasil diunggah.').first()).toBeVisible();
  await page.goto(bastUrl);
  await expect(page.getByText('Ditandatangani', { exact: true }).first()).toBeVisible();
}

/** Klik tombol unduh dan kembalikan nama file yang ditawarkan. */
export async function downloadName(page: Page, button: string): Promise<string> {
  const download = page.waitForEvent('download');
  await page.getByRole('button', { name: button }).click();
  return (await download).suggestedFilename();
}
