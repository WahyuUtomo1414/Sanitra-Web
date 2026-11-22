import { expect, test } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import { approvedOrder, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { submitCreate } from '../helpers/quotation-helpers';
import { createConstructionProject } from '../helpers/planning-helpers';

// BAST project Konstruksi, dipindah dari flows/bast.spec.ts saat spec dipisah per tipe project (22 November 2026).
// Lulus 22 November 2026 (run penuh 2x).
test.describe('BAST Konstruksi', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));

  test('BAST I dan BAST II pada project Konstruksi mengikuti tahap planning', async ({ browser, page }) => {
    test.setTimeout(300_000);
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, {
        projectType: 'Konstruksi',
        terms: [['Termin Awal', '40', '10'], ['Pelunasan', '60', '100']],
      });
      const project = await createConstructionProject(ppic, order.url);

      for (const stage of ['BAST I', 'BAST II']) {
        await page.goto(project);
        await openTab(page, 'BAST');
        await page.getByRole('link', { name: 'Buat BAST' }).click();
        await expect(page).toHaveURL(/\/basts\/create\?project=/);
        await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue(/^Project E2E Planning /);

        // Tahap pelaksanaan Konstruksi berasal dari planning final, termasuk BAST I dan BAST II.
        await selectOption(page, 'Tahap Project', stage);
        await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue(stage);
        await page.getByRole('textbox', { name: 'Laporan Pekerjaan' }).fill(`Serah terima ${stage}.`);
        await selectOption(page, 'Pihak yang Menyerahkan', 'Ahmad Fauzi');
        await page.getByRole('textbox', { name: 'Nama Penerima' }).fill('Rina Wibawa');
        await submitCreate(page);
        await expect(page).toHaveURL(/\/basts\/\d+$/);
        await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();

        const download = page.waitForEvent('download');
        await page.getByRole('button', { name: 'Download PDF' }).click();
        expect((await download).suggestedFilename()).toMatch(/^BAST-.*\.pdf$/);
      }

      // BAST tidak mencentang tahap dan tidak mengubah progress project.
      await page.goto(project);
      await expect(page.getByText('Berjalan', { exact: true }).first()).toBeVisible();
      await openTab(page, 'BAST');
      await expect(rowWith(page, 'BAST I')).toContainText('Draft');
      await expect(rowWith(page, 'BAST II')).toContainText('Draft');
      await openTab(page, 'Tahap');
      await expect(page.getByText('Progress 0% · 0 dari 11 tahap selesai')).toBeVisible();
      await expect(rowWith(page, 'BAST I').getByRole('button', { name: 'Centang Selesai' })).toBeVisible();
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });
});
