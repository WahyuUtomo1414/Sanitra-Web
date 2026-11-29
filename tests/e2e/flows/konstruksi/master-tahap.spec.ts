import { expect, test, type Page } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import { visibleDialog } from '../helpers/quotation-helpers';
import { rowAction, submitDialog, tableRow } from '../helpers/konstruksi-helpers';

// Master tahap Konstruksi bertingkat (paket 02). Memakai tipe project baru agar master Konstruksi bawaan yang
// dipakai spec lain tidak berubah. Tipe Konsultan tetap memakai tab tahap datar.

/**
 * Halaman Tipe Project hanya punya satu relation manager (tanpa tab); isinya dimuat lazy saat masuk layar.
 */
async function openWorkflows(page: Page): Promise<void> {
  await page.waitForLoadState('networkidle');
  const heading = page.getByRole('heading', { name: 'Tahap Pekerjaan', exact: true });
  for (let attempt = 0; attempt < 3 && !(await heading.isVisible()); attempt++) {
    await page.mouse.wheel(0, 4000);
    await page.waitForTimeout(500);
  }
  await expect(heading).toBeVisible({ timeout: 15_000 });
}

test.describe('Master tahap Konstruksi', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));
  test.describe.configure({ timeout: 180_000 });

  test('tahap dan sub-pekerjaan bernomor 1 / 1.1, bobot dibagi rata, hapus tahap ikut menghapus sub', async ({ page }) => {
    await page.goto('/dashboard/project-types/create');
    await page.getByRole('textbox', { name: 'Nama Tipe Project' }).fill(`E2E Konstruksi ${Date.now()}`);
    await selectOption(page, 'Alur Kerja', 'Konstruksi');
    await selectOption(page, 'Perusahaan', 'Sanitra Sapta Utama');
    await page.getByRole('button', { name: 'Buat', exact: true }).click();
    await expect(page.getByText('Data berhasil dibuat').first()).toBeVisible();
    await openWorkflows(page);

    for (const [name, weight] of [['Pondasi', '60'], ['Atap', '40']]) {
      await page.getByRole('button', { name: 'Tambah Tahap', exact: true }).click();
      const dialog = visibleDialog(page);
      await dialog.getByRole('textbox', { name: 'Nama Tahap' }).fill(name);
      await dialog.getByRole('spinbutton', { name: 'Bobot' }).fill(weight);
      await submitDialog(page, dialog, /^Buat$/);
      await expect(tableRow(page, name === 'Pondasi' ? '1' : '2')).toContainText(name);
    }

    for (const name of ['Galian pondasi', 'Cor pondasi']) {
      const dialog = await rowAction(page, '1', 'Sub');
      await expect(dialog.getByRole('spinbutton', { name: 'Bobot' })).toHaveCount(0);
      await dialog.getByRole('textbox', { name: 'Nama Sub-pekerjaan' }).fill(name);
      await submitDialog(page, dialog, 'Simpan');
    }
    await expect(tableRow(page, '1.1')).toContainText('Galian pondasi');
    await expect(tableRow(page, '1.2')).toContainText('Cor pondasi');
    await expect(tableRow(page, '1.1')).toContainText('30%');
    await expect(tableRow(page, '2')).toContainText('Atap');
    // Sub-pekerjaan tidak bisa punya sub (maksimal 2 level).
    await expect(tableRow(page, '1.1').getByRole('button', { name: 'Sub' })).toHaveCount(0);

    const dialog = await rowAction(page, '1', /Hapus/);
    await submitDialog(page, dialog, /Hapus/);
    await expect(tableRow(page, '1.1')).toHaveCount(0);
    await expect(tableRow(page, '1')).toContainText('Atap');
  });

  test('tipe Konsultan tetap memakai tahap datar tanpa sub-pekerjaan', async ({ page }) => {
    await page.goto('/dashboard/project-types');
    await page.getByRole('searchbox', { name: 'Cari' }).fill('Konsultan');
    await page.getByRole('row').filter({ hasText: 'Konsultan' }).first().getByRole('link', { name: /Ubah|Edit/ }).click();
    await openWorkflows(page);
    await expect(page.getByText('Pembentukan Tim').first()).toBeVisible();
    await expect(page.getByRole('button', { name: 'Sub', exact: true })).toHaveCount(0);
    await expect(page.getByText(/sub-pekerjaan/i)).toHaveCount(0);
  });
});
