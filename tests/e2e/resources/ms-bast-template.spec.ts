import { expect, test } from '@playwright/test';
import { openTab, rowWith } from '../flows/project-helpers';
import { submitCreate, visibleDialog } from '../flows/quotation-helpers';
import { registerMasterResourceTests } from './master-resource';

registerMasterResourceTests({
  slug: 'bast-templates',
  label: 'Template BAST',
  nameField: 'Nama Template',
  access: { 'super-admin': 'write', teknis: 'read' },
  fillCreate: async (page, name) => {
    await page.getByRole('textbox', { name: 'Kode', exact: true }).fill('TPL-' + Date.now());
    await page.getByRole('textbox', { name: 'Nama Template' }).fill(name);
    await page.getByRole('textbox', { name: 'Judul Dokumen' }).fill('Dokumen ' + name);
  },
});

test('Butir dapat ditambahkan satu kali ke template', async ({ page }, info) => {
  test.skip(info.project.name !== 'chromium-super-admin');
  const question = 'Seluruh pekerjaan telah selesai sesuai lingkup';

  await page.goto('/dashboard/bast-templates/create');
  await page.getByRole('textbox', { name: 'Kode', exact: true }).fill('TPL-BUTIR-' + Date.now());
  await page.getByRole('textbox', { name: 'Nama Template' }).fill('Template pemeriksaan E2E');
  await page.getByRole('textbox', { name: 'Judul Dokumen' }).fill('Pemeriksaan E2E');
  await submitCreate(page);
  await expect(page).toHaveURL(/\/bast-templates\/\d+$/);

  const secondTab = await page.context().newPage();
  try {
    await secondTab.goto(page.url());
    for (const tab of [page, secondTab]) {
      await openTab(tab, 'Butir');
      await tab.getByRole('button', { name: 'Tambah Butir' }).click();
      await visibleDialog(tab).getByRole('combobox', { name: 'Butir BAST' }).click();
      await tab.getByRole('option', { name: new RegExp(question) }).click();
    }

    await submitCreate(visibleDialog(page));
    await expect(visibleDialog(page)).toBeHidden();
    await expect(rowWith(page, question)).toHaveCount(1);

    await submitCreate(visibleDialog(secondTab));
    await expect(visibleDialog(secondTab)).toBeVisible();
    await expect(visibleDialog(secondTab).getByText(/sudah ada di template|tidak valid/i)).toBeVisible();

    await page.getByRole('button', { name: 'Tambah Butir' }).click();
    await visibleDialog(page).getByRole('combobox', { name: 'Butir BAST' }).click();
    await expect(page.getByRole('option', { name: new RegExp(question) })).toHaveCount(0);
  } finally {
    await secondTab.close();
  }
});
