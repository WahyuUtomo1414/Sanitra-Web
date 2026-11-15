import { expect, test } from '@playwright/test';
import { registerMasterResourceTests } from './master-resource';

registerMasterResourceTests({
  slug: 'bast-items',
  label: 'Butir BAST',
  nameField: 'Pertanyaan / Pernyataan',
  access: { 'super-admin': 'write', teknis: 'read' },
  codeIsAutomatic: true,
  fillCreate: async (page, name) => {
    await page.getByRole('textbox', { name: 'Pertanyaan / Pernyataan' }).fill(name);
  },
});

test('Kode butir dibuat otomatis dengan awalan BI', async ({ page }, info) => {
  test.skip(info.project.name !== 'chromium-super-admin');
  await page.goto('/dashboard/bast-items/create');
  await expect(page.getByRole('textbox', { name: 'Kode', exact: true })).toBeDisabled();
  await page.getByRole('textbox', { name: 'Pertanyaan / Pernyataan' }).fill('Kode otomatis ' + Date.now());
  const create = page.getByRole('button', { name: 'Buat', exact: true });
  await expect(create).toBeEnabled();
  await create.click();
  await expect(page.getByText(/^BI\d{4,}$/).first()).toBeVisible();
});
