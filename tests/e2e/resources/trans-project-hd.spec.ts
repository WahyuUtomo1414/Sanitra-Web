import { expect, test } from '@playwright/test';
import { approvedOrder, createProject, fillProject, openTab, rolePage, rowWith } from '../flows/helpers/project-helpers';
import { submitCreate, visibleDialog } from '../flows/helpers/quotation-helpers';

import { selectOption } from './master-resource';

const projectIndex = '/dashboard/projects';

test('Akses daftar dan tombol Buat Project mengikuti role', async ({ page }, info) => {
  await page.goto(projectIndex);
  await expect(page).toHaveURL(new RegExp(projectIndex + '$'));
  const create = page.getByRole('link', { name: /^Buat Project$/i });
  if (info.project.name === 'chromium-super-admin') {
    await expect(create).toBeVisible();
  } else {
    await expect(create).toBeHidden();
  }
});

test('Create menyalin workflow dan membatasi pilihan SO serta tanggal', async ({ browser, page }, info) => {
  test.skip(info.project.name !== 'chromium-super-admin');
  test.setTimeout(120_000);
  const marketing = await rolePage(browser, 'marketing');
  const ppic = await rolePage(browser, 'ppic');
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
    await ppic.goto(projectIndex + '/create');
    await ppic.getByRole('combobox', { name: 'Sales Order' }).click();
    // Filament 5.9: .fi-select-input adalah wrapper div; kotak pencarian berada di .fi-select-input-search-ctn.
    await ppic.locator('.fi-select-input-search-ctn input').filter({ visible: true }).last().fill(order.code);
    await ppic.getByRole('option', { name: new RegExp(order.code) }).click();
    await fillProject(ppic, '20', '10');
    await submitCreate(ppic);
    await expect(ppic).toHaveURL(/\/projects\/create$/);
    await expect(ppic.locator('.fi-fo-field-wrp-error-message').first()).toBeVisible();

    const project = await createProject(ppic, order.url);
    await openTab(ppic, 'Tahap');
    await expect(rowWith(ppic, workflowStage)).toContainText(detail);
    await expect(ppic.getByText('Total bobot 100% · Progress 0%')).toBeVisible();

    await ppic.goto(projectIndex + '/create');
    await ppic.getByRole('combobox', { name: 'Sales Order' }).click();
    await expect(ppic.getByRole('option', { name: new RegExp(order.code) })).toBeHidden();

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
    await ppic.goto(projectIndex + '/create');
    await ppic.getByRole('combobox', { name: 'Sales Order' }).click();
    await expect(ppic.getByRole('option', { name: new RegExp(closedOrder.code) })).toBeHidden();
  } finally {
    await Promise.all([marketing, ppic, finance].map((role) => role.context().close()));
  }
});
