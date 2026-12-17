import { expect, test, type Locator, type Page } from '@playwright/test';
import { selectField, selectOption } from '../../resources/master-resource';
import { downloadName } from '../helpers/bast-helpers';
import { rolePage } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';

// Master Template BAST (docs/task/bast/README.md §2, B-08, B-13): tipe project wajib, butir dipilih/ditambah/diubah
// langsung dari form, urutan dengan tombol naik/turun, wajib per butir, dan cetak form kosong. Ditulis 13 Desember 2026.

const KONSULTAN_TYPE = 'Konsultan Perizinan Lingkungan';
const EXISTING_A = 'Seluruh pekerjaan telah selesai sesuai lingkup pekerjaan.';
const EXISTING_B = 'Area kerja telah dibersihkan dari sisa material.';

function itemsSection(page: Page): Locator {
  return page.locator('section').filter({ has: page.getByRole('heading', { name: 'Butir Pemeriksaan' }) });
}

/** Tombol simpan form; di tiap baris butir juga ada tombol "Buat" (tambah butir baru). */
function saveButton(page: Page): Locator {
  return page.locator('button[type="submit"]').filter({ hasText: /^\s*Buat\s*$/ });
}

function rows(page: Page): Locator {
  return itemsSection(page).locator('tbody tr');
}

/** Pilih butir yang sudah ada pada baris repeater (dropdown Filament dengan kotak cari). */
async function chooseItem(page: Page, row: Locator, question: string): Promise<void> {
  await row.locator('button.fi-select-input-btn').click();
  await row.getByRole('combobox', { name: 'Butir: Cari' }).fill(question.slice(0, 20));
  await page.getByRole('option', { name: question, exact: true }).click();
  await expect(row.locator('button.fi-select-input-btn')).toContainText(question);
}

async function rowTexts(page: Page): Promise<string[]> {
  return (await rows(page).locator('button.fi-select-input-btn').allInnerTexts()).map((text) => text.trim());
}

test.describe('Master Template BAST', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));
  test.describe.configure({ timeout: 180_000 });

  test('buat template: tipe wajib, butir lama dan baru, ubah butir, urutan naik/turun, wajib per butir, cetak form kosong', async ({ page }) => {
    const code = `E2E-BAST-${Date.now()}`;
    const newQuestion = `Butir baru E2E ${Date.now()}`;
    const editedQuestion = `${newQuestion} (diubah)`;

    await page.goto('/dashboard/bast-templates/create');
    await expect(page.getByRole('heading', { name: 'Buat Template BAST' })).toBeVisible();
    await expect(rows(page)).toHaveCount(1);

    // Tipe project wajib: simpan tanpa tipe ditolak dan halaman tetap di form.
    await page.getByRole('textbox', { name: 'Kode' }).fill(code);
    await page.getByRole('textbox', { name: 'Nama Template' }).fill('Template E2E');
    await chooseItem(page, rows(page).nth(0), EXISTING_A);
    // Tipe Project = <select> biasa: browser menahan simpan selama kosong.
    await saveButton(page).click();
    await expect(page).toHaveURL(/\/bast-templates\/create$/);
    expect(await selectField(page, 'Tipe Project').evaluate((select: HTMLSelectElement) => select.validity.valueMissing)).toBe(true);
    await selectOption(page, 'Tipe Project', KONSULTAN_TYPE);

    // Butir baru lewat tombol +: langsung tersimpan dan terpilih di baris itu.
    await itemsSection(page).getByRole('button', { name: 'Tambah Butir' }).click();
    await expect(rows(page)).toHaveCount(2);
    await rows(page).nth(1).getByRole('button', { name: 'Buat', exact: true }).click();
    let dialog = visibleDialog(page);
    await expect(dialog.getByRole('heading', { name: 'Tambah Butir Baru' })).toBeVisible();
    await dialog.getByRole('textbox', { name: 'Pertanyaan / Pernyataan' }).fill(newQuestion);
    await dialog.locator('button[type="submit"]').click();
    await expect(dialog).toBeHidden();
    await expect(rows(page).nth(1).locator('button.fi-select-input-btn')).toContainText(newQuestion);
    // Izin foto diatur per baris template (kolom Foto), bukan di butir master.
    await rows(page).nth(1).getByRole('switch').nth(1).click();
    await expect(rows(page).nth(1).getByRole('switch').nth(1)).toHaveAttribute('aria-checked', 'true');

    // Ubah butir lewat tombol pensil.
    await rows(page).nth(1).getByRole('button', { name: 'Ubah', exact: true }).click();
    dialog = visibleDialog(page);
    await expect(dialog.getByRole('heading', { name: 'Ubah Butir' })).toBeVisible();
    await expect(dialog.getByRole('textbox', { name: 'Pertanyaan / Pernyataan' })).toHaveValue(newQuestion);
    await dialog.getByRole('textbox', { name: 'Pertanyaan / Pernyataan' }).fill(editedQuestion);
    await dialog.locator('button[type="submit"]').click();
    await expect(dialog).toBeHidden();
    await expect(rows(page).nth(1).locator('button.fi-select-input-btn')).toContainText(editedQuestion);

    // B-08: butir yang sudah dipakai di baris lain tidak bisa dipilih lagi.
    await itemsSection(page).getByRole('button', { name: 'Tambah Butir' }).click();
    const third = rows(page).nth(2);
    await third.locator('button.fi-select-input-btn').click();
    await third.getByRole('combobox', { name: 'Butir: Cari' }).fill(EXISTING_A.slice(0, 20));
    await expect(page.getByRole('option', { name: EXISTING_A, exact: true })).toHaveAttribute('aria-disabled', 'true');
    await third.getByRole('combobox', { name: 'Butir: Cari' }).fill(EXISTING_B.slice(0, 20));
    await page.getByRole('option', { name: EXISTING_B, exact: true }).click();
    await expect(third.locator('button.fi-select-input-btn')).toContainText(EXISTING_B);

    // Butir ketiga tidak wajib.
    await third.getByRole('switch').first().click();
    await expect(third.getByRole('switch').first()).toHaveAttribute('aria-checked', 'false');

    // Urutan: butir pertama diturunkan, lalu butir terakhir dinaikkan.
    expect(await rowTexts(page)).toEqual([EXISTING_A, editedQuestion, EXISTING_B]);
    await rows(page).nth(0).getByRole('button', { name: 'Turunkan' }).click();
    await expect.poll(() => rowTexts(page)).toEqual([editedQuestion, EXISTING_A, EXISTING_B]);
    await rows(page).nth(2).getByRole('button', { name: 'Naikkan' }).click();
    await expect.poll(() => rowTexts(page)).toEqual([editedQuestion, EXISTING_B, EXISTING_A]);
    await expect(rows(page).nth(0).getByRole('button', { name: 'Naikkan' })).toBeDisabled();
    await expect(rows(page).nth(2).getByRole('button', { name: 'Turunkan' })).toBeDisabled();

    await saveButton(page).click();
    await expect(page).toHaveURL(/\/bast-templates\/\d+$/);
    const templateUrl = page.url();

    // Halaman Lihat: urutan, tanda wajib, dan izin foto tersimpan sesuai form.
    const viewRows = page.locator('section').filter({ has: page.getByRole('heading', { name: 'Daftar Butir' }) }).locator('tbody tr');
    await expect(viewRows).toHaveCount(3);
    await expect(viewRows.nth(0)).toContainText(editedQuestion);
    await expect(viewRows.nth(1)).toContainText(EXISTING_B);
    await expect(viewRows.nth(2)).toContainText(EXISTING_A);
    await expect(page.getByText(KONSULTAN_TYPE).first()).toBeVisible();

    // Cetak Form Kosong untuk diisi tangan.
    expect(await downloadName(page, 'Cetak Form Kosong')).toBe(`Form-${code}.pdf`);

    // Daftar: kolom tipe dan jumlah butir, filter tipe project.
    await page.goto('/dashboard/bast-templates');
    await page.getByRole('searchbox', { name: 'Cari' }).fill(code);
    const listRow = page.getByRole('row').filter({ hasText: code });
    await expect(listRow).toContainText(KONSULTAN_TYPE);
    await expect(listRow).toContainText('3');

    // Form Ubah memuat urutan yang tersimpan.
    await page.goto(templateUrl + '/edit');
    await expect(rows(page)).toHaveCount(3);
    expect(await rowTexts(page)).toEqual([editedQuestion, EXISTING_B, EXISTING_A]);
  });

  test('template tanpa butir ditolak', async ({ page }) => {
    await page.goto('/dashboard/bast-templates/create');
    await page.getByRole('textbox', { name: 'Kode' }).fill(`E2E-KOSONG-${Date.now()}`);
    await page.getByRole('textbox', { name: 'Nama Template' }).fill('Template tanpa butir');
    await selectOption(page, 'Tipe Project', KONSULTAN_TYPE);
    await rows(page).nth(0).getByRole('button', { name: 'Hapus', exact: true }).click();
    await expect(rows(page)).toHaveCount(0);
    await saveButton(page).click();
    await expect(page).toHaveURL(/\/bast-templates\/create$/);
    await expect(page.locator('.fi-fo-field-wrp-error-message').first()).toBeVisible();
  });

  test('Teknis hanya melihat template dan boleh mencetak form kosong', async ({ browser }) => {
    const teknis = await rolePage(browser, 'teknis');
    try {
      await teknis.goto('/dashboard/bast-templates');
      await expect(teknis.getByRole('row').filter({ hasText: 'BAST-KONSULTAN' })).toBeVisible();
      await expect(teknis.getByRole('link', { name: /^Buat Template BAST$/i })).toHaveCount(0);
      expect((await teknis.goto('/dashboard/bast-templates/create'))?.status()).toBe(403);

      await teknis.goto('/dashboard/bast-templates');
      await teknis.getByRole('row').filter({ hasText: 'BAST-KONSULTAN' }).getByRole('link', { name: 'Lihat' }).click();
      await expect(teknis.getByRole('link', { name: 'Ubah', exact: true })).toHaveCount(0);
      expect(await downloadName(teknis, 'Cetak Form Kosong')).toBe('Form-BAST-KONSULTAN.pdf');
    } finally {
      await teknis.context().close();
    }
  });
});
