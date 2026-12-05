import { expect, test, type Page } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import { corruptXlsx, writeXlsx, xlsxPayload } from '../../fixtures/xlsx';
import { rolePage } from '../helpers/project-helpers';

// Import Data Master (app/Filament/Pages/ImportMasterData.php): template, file rusak, judul kolom salah, baris salah,
// batas 500 baris, dan akses role. Contoh entitas: Client. Ditulis 5 Desember 2026.

const PAGE = '/dashboard/import-master-data';
const CLIENT_HEADINGS = ['Nama', 'Email', 'Telepon', 'Alamat', 'Deskripsi', 'Kode PIC'];
const CLIENT_EXAMPLE = ['Client Contoh', 'client@email.com', '08123456789', 'Jl. Contoh No. 1', 'Deskripsi opsional', 'EMP0001'];

async function importFile(page: Page, entity: string, file: Parameters<Page['setInputFiles']>[1]): Promise<void> {
  await page.goto(PAGE);
  await selectOption(page, 'Entitas Master', entity);
  await page.locator('input[type="file"]').setInputFiles(file);
  await expect(page.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
  await page.getByRole('button', { name: 'Import Data', exact: true }).click();
}

function resultCount(page: Page, label: 'Berhasil' | 'Gagal'): Promise<string> {
  return page.locator('div.text-sm', { hasText: `${label}:` }).locator('span').last().innerText();
}

test.describe('Import Data Master', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));
  test.describe.configure({ timeout: 300_000 });

  test('template, file rusak, judul kolom salah, baris salah, dan batas 500 baris', async ({ page }, info) => {
    const stamp = Date.now();

    // Template: entitas dikenal → file xlsx, entitas lain → 404.
    const template = await page.request.get('/import/template/client');
    expect(template.status()).toBe(200);
    expect(template.headers()['content-type']).toContain('spreadsheetml');
    expect((await page.request.get('/import/template/tidak-ada')).status()).toBe(404);

    // Negatif: tanpa entitas dan file, form tidak diproses.
    await page.goto(PAGE);
    await page.getByRole('button', { name: 'Import Data', exact: true }).click();
    await expect(page.getByText(/Entitas Master wajib diisi/)).toBeVisible();
    await expect(page.getByText(/File Excel \(\.xlsx\) wajib diisi/)).toBeVisible();
    await expect(page.getByText('Hasil Import')).toHaveCount(0);

    // Negatif: berekstensi .xlsx tetapi isinya bukan Excel → ditolak validasi tipe file, tidak diproses.
    await importFile(page, 'Client', corruptXlsx());
    await expect(page.getByText('File harus berformat Excel .xlsx. Unduh template lalu simpan sebagai .xlsx (bukan .xls atau .csv).')).toBeVisible();
    await expect(page.getByText('Hasil Import')).toHaveCount(0);

    // Negatif: judul kolom diubah.
    await importFile(page, 'Client', xlsxPayload(writeXlsx(info.outputPath('judul.xlsx'), [
      ['Nama Klien', 'Email', 'No HP', 'Alamat'],
      [`Klien Import Judul ${stamp}`, `judul-${stamp}@example.test`, '081234567890', 'Jakarta'],
    ])));
    await expect(page.getByText(/Kolom wajib tidak ditemukan: nama, telepon\. Unduh template terbaru/)).toBeVisible();
    expect(await resultCount(page, 'Berhasil')).toBe('0');

    // Sebagian: 1 baris benar, sisanya ditolak per baris dengan nomor baris Excel.
    const validName = `Klien Import E2E ${stamp}`;
    const validEmail = `import-${stamp}@example.test`;
    await importFile(page, 'Client', xlsxPayload(writeXlsx(info.outputPath('campur.xlsx'), [
      CLIENT_HEADINGS,
      CLIENT_EXAMPLE,
      [validName, validEmail, '081234567890', 'Jl. Import No. 1', '', ''],
      ['', `kosong-${stamp}@example.test`, '081234567890', 'Jakarta', '', ''],
      [`Klien Email Salah ${stamp}`, 'bukan-email', '081234567890', 'Jakarta', '', ''],
      [`Klien Telepon Salah ${stamp}`, `telp-${stamp}@example.test`, '81234567890', 'Jakarta', '', ''],
      [`Klien Email Dobel ${stamp}`, validEmail, '081234567890', 'Jakarta', '', ''],
      [`Klien PIC Salah ${stamp}`, `pic-${stamp}@example.test`, '081234567890', 'Jakarta', '', 'EMP9999'],
      [`Klien Tanpa Alamat ${stamp}`, `alamat-${stamp}@example.test`, '081234567890', '', '', ''],
    ])));
    await expect(page.locator('.fi-no-notification').filter({ hasText: '1 data berhasil, 7 baris gagal.' })).toBeVisible();
    expect(await resultCount(page, 'Berhasil')).toBe('1');
    expect(await resultCount(page, 'Gagal')).toBe('7');
    await expect(page.getByText('Sebagian', { exact: true })).toBeVisible();
    for (const message of [
      'Baris 2: baris contoh dari template dilewati.',
      "Baris 4: kolom 'nama' wajib diisi.",
      'Baris 5: nama, email, atau telepon tidak valid.',
      'Baris 6: Telepon harus diawali 0 atau +.',
      `Baris 7: email '${validEmail}' sudah digunakan.`,
      "Baris 8: karyawan PIC dengan kode 'EMP9999' tidak ditemukan.",
      'Baris 9: email, telepon, dan alamat wajib diisi.',
    ]) {
      await expect(page.getByText(message, { exact: false })).toBeVisible();
    }

    // Baris yang benar benar-benar tersimpan; baris yang ditolak tidak.
    await page.goto('/dashboard/clients');
    await page.getByRole('searchbox').first().fill(`${stamp}`);
    await expect(page.locator('tr.fi-ta-row').filter({ hasText: validName })).toHaveCount(1);
    await expect(page.locator('tr.fi-ta-row')).toHaveCount(1);

    // Semua baris salah → Gagal, termasuk import ulang file yang sama (nama dan email sudah ada).
    await importFile(page, 'Client', xlsxPayload(writeXlsx(info.outputPath('ulang.xlsx'), [
      CLIENT_HEADINGS,
      [validName, `lain-${stamp}@example.test`, '081234567890', 'Jakarta', '', ''],
      [`Klien Ulang ${stamp}`, validEmail, '081234567890', 'Jakarta', '', ''],
    ])));
    await expect(page.locator('.fi-no-notification').filter({ hasText: 'Import gagal. Semua baris mengandung kesalahan.' })).toBeVisible();
    await expect(page.getByText(/Baris 2: .*nama.*sudah/i)).toBeVisible();

    // Negatif: lebih dari 500 baris ditolak seluruhnya.
    const rows = Array.from({ length: 501 }, (_, index) => [`Klien Massal ${stamp} ${index}`, `massal-${stamp}-${index}@example.test`, '081234567890', 'Jakarta', '', '']);
    await importFile(page, 'Client', xlsxPayload(writeXlsx(info.outputPath('massal.xlsx'), [CLIENT_HEADINGS, ...rows])));
    await expect(page.getByText('File berisi 501 baris data, maksimal 500 baris per import.', { exact: false })).toBeVisible();
    await page.goto('/dashboard/clients');
    await page.getByRole('searchbox').first().fill(`Klien Massal ${stamp}`);
    await expect(page.locator('tr.fi-ta-row')).toHaveCount(0);
  });

  test('akses: hanya Super Admin dan Admin yang bisa membuka Import Data Master dan template', async ({ browser, page }) => {
    expect((await page.goto(PAGE))?.status()).toBe(200);

    for (const role of ['marketing', 'finance', 'teknis', 'ppic', 'operator'] as const) {
      const other = await rolePage(browser, role);
      try {
        expect((await other.goto(PAGE))?.status(), `${role} tidak boleh membuka import`).toBe(403);
        expect((await other.request.get('/import/template/client')).status(), `${role} tidak boleh mengunduh template`).toBe(403);
      } finally {
        await other.context().close();
      }
    }

    const admin = await rolePage(browser, 'admin');
    try {
      expect((await admin.goto(PAGE))?.status()).toBe(200);
    } finally {
      await admin.context().close();
    }
  });
});
