import { expect, test, type Locator, type Page } from '@playwright/test';
import { openProjectTypeWorkflows as openWorkflows, openSeededKonsultanType } from '../flows/helpers/project-helpers';
import { visibleDialog } from '../flows/helpers/quotation-helpers';
import { selectOption } from './master-resource';

// Tahap pekerjaan Konsultan (datar) dikelola lewat relation manager "Tahap Pekerjaan" di halaman Tipe Project.
// Halaman master Workflow Project terpisah sudah dihapus. Spec Konstruksi bertingkat ada di flows/konstruksi/master-tahap.

/** Sel nama tahap memuat deskripsi juga, jadi baris dicari lewat teksnya. */
function rowWith(page: Page, text: string): Locator {
  return page.getByRole('row').filter({ hasText: text });
}

test.describe('Tahap pekerjaan tipe project Konsultan', () => {
  test('pengguna baca melihat tahap tanpa tombol kelola', async ({ page }, info) => {
    test.skip(!['chromium-marketing', 'chromium-teknis'].includes(info.project.name));

    await openSeededKonsultanType(page);
    await expect(rowWith(page, 'Pembentukan Tim')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Tambah Tahap', exact: true })).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Ubah', exact: true })).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Hapus', exact: true })).toHaveCount(0);
  });

  test('super admin menambah, mengubah, dan menghapus tahap', async ({ page }, info) => {
    test.skip(info.project.name !== 'chromium-super-admin');
    test.setTimeout(120_000);

    // Tipe baru agar tahap Konsultan bawaan yang dipakai spec lain tidak berubah.
    await page.goto('/dashboard/project-types/create');
    await page.getByRole('textbox', { name: 'Nama Tipe Project' }).fill(`E2E Konsultan ${Date.now()}`);
    await selectOption(page, 'Alur Kerja', 'Konsultan');
    const createButton = page.getByRole('button', { name: 'Buat', exact: true });
    await expect(createButton).toBeEnabled();
    await createButton.click();
    await expect(page.getByText('Data berhasil dibuat').first()).toBeVisible();
    await openWorkflows(page);

    const stage = `Tahap E2E ${Date.now()}`;
    await page.getByRole('button', { name: 'Tambah Tahap', exact: true }).click();
    let dialog = visibleDialog(page);
    await dialog.getByRole('textbox', { name: 'Nama Tahap' }).fill(stage);
    await dialog.getByRole('spinbutton', { name: 'Bobot' }).fill('100');
    await dialog.getByRole('button', { name: 'Buat', exact: true }).click();
    await expect(rowWith(page, stage)).toContainText('100%');

    await rowWith(page, stage).getByRole('button', { name: 'Ubah', exact: true }).click();
    dialog = visibleDialog(page);
    await dialog.getByRole('textbox', { name: 'Nama Tahap' }).fill(`${stage} Updated`);
    await dialog.getByRole('button', { name: /^Simpan/ }).click();
    await expect(rowWith(page, `${stage} Updated`)).toBeVisible();

    await rowWith(page, `${stage} Updated`).getByRole('button', { name: 'Hapus', exact: true }).click();
    await visibleDialog(page).getByRole('button', { name: 'Hapus', exact: true }).click();
    await expect(rowWith(page, stage)).toHaveCount(0);
  });
});
