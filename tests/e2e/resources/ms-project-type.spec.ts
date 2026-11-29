import { expect, test } from '@playwright/test';
import { registerMasterResourceTests, selectOption } from './master-resource';
import { rolePage } from '../flows/helpers/project-helpers';
import { createDraftQuotation } from '../flows/helpers/quotation-helpers';
import { CONSTRUCTION_ORDER } from '../flows/helpers/konstruksi-helpers';

registerMasterResourceTests({
  slug: 'project-types',
  label: 'Tipe Project',
  nameField: 'Nama Tipe Project',
  access: { 'super-admin': 'write', marketing: 'read', teknis: 'read' },
  codeIsAutomatic: true,
  fillCreate: async (page, name) => {
    await page.getByRole('textbox', { name: 'Nama Tipe Project' }).fill(name);
    // Alur Kerja (kolom category) wajib sejak paket Konstruksi (task konstruksi 00).
    await selectOption(page, 'Alur Kerja', 'Konsultan');
  },
});

test.describe('Alur kerja tipe project', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));
  test.describe.configure({ timeout: 180_000 });

  test('label "nama (alur kerja)" tampil di quotation dan alur terkunci setelah tipe dipakai', async ({ page, browser }) => {
    const name = `E2E IPAL ${Date.now()}`;
    const label = `${name} (Konstruksi)`;
    const marketing = await rolePage(browser, 'marketing');

    try {
      await page.goto('/dashboard/project-types/create');
      await page.getByRole('textbox', { name: 'Nama Tipe Project' }).fill(name);
      await selectOption(page, 'Alur Kerja', 'Konstruksi');
      await selectOption(page, 'Perusahaan', 'Sanitra Sapta Utama');
      const createButton = page.getByRole('button', { name: 'Buat', exact: true });
      await expect(createButton).toBeEnabled();
      await createButton.click();
      await expect(page.getByText('Data berhasil dibuat').first()).toBeVisible();
      const typeUrl = page.url().replace(/\/edit$/, '');

      // Tipe belum dipakai: alur kerja masih bisa diubah.
      await page.goto(typeUrl + '/edit');
      await expect(page.getByRole('combobox', { name: 'Alur Kerja' })).toBeEnabled();
      await expect(page.getByText('Tidak dapat diubah setelah tipe dipakai.')).toBeVisible();

      // Pilihan, tabel, dan infolist quotation memakai label "nama (alur kerja)".
      const quotation = await createDraftQuotation(marketing, undefined, label, CONSTRUCTION_ORDER.item);
      await expect(marketing.getByText(label, { exact: true }).first()).toBeVisible();
      await marketing.goto('/dashboard/quotations');
      await marketing.getByRole('searchbox', { name: 'Cari' }).fill(quotation.code);
      await expect(marketing.getByRole('row').filter({ hasText: quotation.code })).toContainText(label);

      // Tipe sudah dipakai quotation: alur kerja terkunci, nama tetap boleh diubah.
      await page.goto(typeUrl + '/edit');
      await expect(page.getByRole('combobox', { name: 'Alur Kerja' })).toBeDisabled();
      await expect(page.getByText('Terkunci karena tipe sudah dipakai quotation atau project.')).toBeVisible();
      await page.getByRole('textbox', { name: /^Nama Tipe Project\*?$/ }).fill(`${name} Baru`);
      await page.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(page.getByText('Data berhasil disimpan').first()).toBeVisible();

      await marketing.goto(quotation.viewUrl);
      await expect(marketing.getByText(`${name} Baru (Konstruksi)`, { exact: true }).first()).toBeVisible();
    } finally {
      await marketing.context().close();
    }
  });
});
