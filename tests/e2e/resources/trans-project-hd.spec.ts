import { expect, test } from '@playwright/test';
import { approvedOrder, createProject, fillProject, openTab, rolePage, rowWith } from '../flows/project-helpers';
import { submitCreate, visibleDialog } from '../flows/quotation-helpers';

import { selectOption } from './master-resource';

const projectIndex = '/dashboard/projects';

test('Akses daftar dan tombol Buat Project mengikuti role', async ({ page }, info) => {
  await page.goto(projectIndex);
  await expect(page).toHaveURL(new RegExp(projectIndex + '$'));
  const create = page.getByRole('link', { name: /^Buat Project$/i });
  if (['chromium-super-admin', 'chromium-teknis'].includes(info.project.name)) {
    await expect(create).toBeVisible();
  } else {
    await expect(create).toBeHidden();
  }
});

test('Create menyalin workflow dan membatasi pilihan SO serta tanggal', async ({ browser, page }, info) => {
  test.skip(info.project.name !== 'chromium-super-admin');
  test.setTimeout(120_000);
  const marketing = await rolePage(browser, 'marketing');
  const teknis = await rolePage(browser, 'teknis');
  const finance = await rolePage(browser, 'finance');
  const workflowStage = 'Public Hearing';
  const detail = 'Detail pekerjaan E2E Public Hearing';

  try {
    await page.goto('/dashboard/project-workflows');
    await page.getByRole('searchbox', { name: 'Cari' }).fill(workflowStage);
    await rowWith(page, workflowStage).getByRole('link', { name: 'Ubah' }).click();
    await page.getByRole('textbox', { name: 'Detail Pekerjaan' }).fill(detail);
    await page.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(page.getByText('Data berhasil disimpan')).toBeVisible();

    const order = await approvedOrder(marketing);
    await teknis.goto(projectIndex + '/create');
    await teknis.getByRole('combobox', { name: 'Sales Order' }).click();
    await teknis.locator('.fi-select-input').filter({ visible: true }).last().fill(order.code);
    await teknis.getByRole('option', { name: new RegExp(order.code) }).click();
    await fillProject(teknis, '20', '10');
    await submitCreate(teknis);
    await expect(teknis).toHaveURL(/\/projects\/create$/);
    await expect(teknis.locator('.fi-fo-field-wrp-error-message').first()).toBeVisible();

    const project = await createProject(teknis, order.url);
    await openTab(teknis, 'Tahap');
    await expect(rowWith(teknis, workflowStage)).toContainText(detail);
    await expect(teknis.getByText('Total bobot 100% · Progress 0%')).toBeVisible();

    await teknis.goto(projectIndex + '/create');
    await teknis.getByRole('combobox', { name: 'Sales Order' }).click();
    await expect(teknis.getByRole('option', { name: new RegExp(order.code) })).toBeHidden();

    for (const reader of [marketing, finance]) {
      await reader.goto(project);
      await openTab(reader, 'Tahap');
      await expect(rowWith(reader, workflowStage)).toBeVisible();
      await expect(reader.getByRole('button', { name: 'Ubah Status' })).toHaveCount(0);
      await expect(reader.getByRole('button', { name: 'Sunting Struktur Tahap' })).toBeHidden();
      await openTab(reader, 'Kendala');
      await expect(reader.getByRole('button', { name: 'Catat Kendala' })).toBeHidden();
    }

    const closedOrder = await approvedOrder(marketing);
    await page.goto(closedOrder.url);
    await page.getByRole('button', { name: 'Tutup SO' }).click();
    await selectOption(page, 'Alasan Penutupan', 'Ditutup');
    await visibleDialog(page).locator('button[type="submit"]').click();
    await expect(page.getByText('Ditutup', { exact: true }).first()).toBeVisible();
    await teknis.goto(projectIndex + '/create');
    await teknis.getByRole('combobox', { name: 'Sales Order' }).click();
    await expect(teknis.getByRole('option', { name: new RegExp(closedOrder.code) })).toBeHidden();
  } finally {
    await Promise.all([marketing, teknis, finance].map((role) => role.context().close()));
  }
});
