import { expect, test } from '@playwright/test';
import { selectOption, selectField } from '../../resources/master-resource';
import { approvedOrder, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { submitCreate } from '../helpers/quotation-helpers';
import { CONSTRUCTION_ORDER, LEAF_NUMBERS, createConstructionProject, expectProgress } from '../helpers/konstruksi-helpers';
import { EMPLOYEES } from '../../fixtures/master-data';

// BAST project Konstruksi bertingkat: pilihan Tahap Project hanya tahap level 1, dan BAST tidak mencentang tahap.
test.describe('BAST Konstruksi', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis-konstruksi'));
  test.describe.configure({ timeout: 300_000 });

  test('BAST I dan BAST II memakai tahap level 1 dan tidak mengubah progres', async ({ browser, page }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createConstructionProject(ppic, order.url);

      for (const stage of ['BAST I', 'BAST II']) {
        await page.goto(project);
        await openTab(page, 'BAST');
        await page.getByRole('tabpanel', { name: 'BAST' }).getByRole('link', { name: 'Buat BAST' }).click();
        await expect(page).toHaveURL(/\/basts\/create\?project=/);

        await selectField(page, 'Tahap Project').click();
        await expect(page.getByRole('option', { name: 'Mobilisasi', exact: true })).toBeVisible();
        await expect(page.getByRole('option', { name: 'Personel', exact: true })).toHaveCount(0);
        await page.keyboard.press('Escape');

        await selectOption(page, 'Tahap Project', stage);
        await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue(stage);
        await page.getByRole('textbox', { name: 'Laporan Pekerjaan' }).fill(`Serah terima ${stage}.`);
        await selectOption(page, 'Pihak yang Menyerahkan', EMPLOYEES.teknisKonstruksi);
        await page.getByRole('textbox', { name: 'Nama Penerima' }).fill('Rina Wibawa');
        await submitCreate(page);
        await expect(page).toHaveURL(/\/basts\/\d+$/);
      }

      await page.goto(project);
      await openTab(page, 'BAST');
      await expect(rowWith(page, 'BAST I')).toContainText('Draft');
      await expect(rowWith(page, 'BAST II')).toContainText('Draft');
      await openTab(page, 'Tahap');
      await expectProgress(page, 0, 0, LEAF_NUMBERS.length);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });
});
