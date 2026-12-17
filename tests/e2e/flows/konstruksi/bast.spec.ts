import { expect, test } from '@playwright/test';
import { selectField } from '../../resources/master-resource';
import { approvedOrder, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { submitCreate } from '../helpers/quotation-helpers';
import { CONSTRUCTION_ORDER, LEAF_NUMBERS, createConstructionProject, expectProgress } from '../helpers/konstruksi-helpers';
import { EMPLOYEES } from '../../fixtures/master-data';
import { BAST_TEMPLATES, fillBastForm, itemRow, openCreateBast, openInspectionStep } from '../helpers/bast-helpers';

/** PNG 1×1 untuk foto butir. */
const PHOTO = {
  name: 'uji-coba.png',
  mimeType: 'image/png',
  buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lXcAAAAASUVORK5CYII=', 'base64'),
};

/** Butir wajib template BAST I (BastSeeder); butir pelatihan operasional tidak wajib. */
const BAST_I_REQUIRED = [
  'Seluruh pekerjaan telah selesai sesuai lingkup pekerjaan.',
  'Unit / peralatan berfungsi normal saat uji coba.',
  'Area kerja telah dibersihkan dari sisa material.',
];

// BAST project Konstruksi bertingkat: pilihan Tahap Pekerjaan hanya tahap level 1, template BAST I/II milik tipe
// Konstruksi, butir tidak wajib boleh kosong, dan BAST tidak mencentang tahap.
test.describe('BAST Konstruksi', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis-konstruksi'));
  test.describe.configure({ timeout: 300_000 });

  test('BAST I dan BAST II memakai tahap level 1 dan tidak mengubah progres', async ({ browser, page }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createConstructionProject(ppic, order.url);

      for (const [stage, template] of [['BAST I', BAST_TEMPLATES.konstruksiI], ['BAST II', BAST_TEMPLATES.konstruksiII]]) {
        await openCreateBast(page, project);

        // Hanya tahap level 1 yang ditawarkan; sub-pekerjaan tidak. Tahap dipilih dari daftar yang sama.
        await selectField(page, 'Tahap Pekerjaan').click();
        const stages = page.getByRole('listbox', { name: 'Tahap Pekerjaan*' });
        await expect(stages.getByRole('option', { name: 'Mobilisasi', exact: true })).toBeVisible();
        await expect(stages.getByRole('option', { name: 'Personel', exact: true })).toHaveCount(0);
        await stages.getByRole('option', { name: stage, exact: true }).click();
        await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue(stage);

        // Template Konstruksi: BAST I dan BAST II, tanpa template Konsultan.
        const options = (await selectField(page, 'Template BAST').locator('option').allInnerTexts()).map((option) => option.trim());
        expect(options).toEqual(['Pilih template', BAST_TEMPLATES.konstruksiI, BAST_TEMPLATES.konstruksiII]);

        await fillBastForm(page, { template, handoverBy: EMPLOYEES.teknisKonstruksi });
        await submitCreate(page);
        await expect(page).toHaveURL(/\/basts\/\d+\/edit$/);
      }

      // BAST I: butir wajib dijawab Ya; butir tidak wajib boleh kosong, BAST tetap Lengkap.
      await page.goto(project);
      await openTab(page, 'BAST');
      await rowWith(page, 'BAST I').getByRole('link', { name: 'Lihat' }).click();
      const bastI = page.url();

      // Foto butir: hanya butir yang boleh foto (BastSeeder) yang punya unggahan; foto tersimpan dan bisa dibuka.
      await openInspectionStep(page, bastI);
      await expect(itemRow(page, BAST_I_REQUIRED[0]).locator('input[type="file"]')).toHaveCount(0);
      const photoRow = itemRow(page, BAST_I_REQUIRED[1]);
      await photoRow.locator('input[type="file"]').setInputFiles(PHOTO);
      await expect(photoRow.getByText('Pengunggahan selesai').first()).toBeVisible();
      // Jawab di halaman yang sama: completeBast membuka ulang halaman Ubah dan membuang unggahan yang belum disimpan.
      for (const question of BAST_I_REQUIRED) {
        await itemRow(page, question).getByRole('button', { name: 'Ya', exact: true }).click();
      }
      await page.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(page).toHaveURL(new RegExp(`${bastI.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}$`));
      await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
      // Hanya satu butir yang berfoto.
      const photoLink = page.getByRole('link', { name: 'Lihat foto' });
      await expect(photoLink).toHaveCount(1);
      const photoResponse = await page.request.get((await photoLink.getAttribute('href'))!);
      expect(photoResponse.status()).toBe(200);
      expect(photoResponse.headers()['content-type']).toContain('image/png');

      await expect(page.getByRole('button', { name: 'Download PDF' })).toBeVisible();

      await page.goto(project);
      await openTab(page, 'BAST');
      await expect(rowWith(page, 'BAST I')).toContainText('Lengkap');
      await expect(rowWith(page, 'BAST II')).toContainText('Draft');
      await openTab(page, 'Tahap');
      await expectProgress(page, 0, 0, LEAF_NUMBERS.length);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });
});
