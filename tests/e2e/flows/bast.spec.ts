import { expect, test } from '@playwright/test';
import { ROLES } from '../fixtures/roles';
import { selectOption } from '../resources/master-resource';
import { approvedOrder, createProject, openTab, rolePage, rowWith } from './project-helpers';
import { submitCreate, visibleDialog } from './quotation-helpers';
import { createConstructionProject } from './planning-helpers';

// Dijalankan dan lulus 18 November 2026, lalu 22 November 2026 (run penuh 2x) termasuk BAST Konstruksi
// (SQLite sementara, project chromium-teknis).
test.describe('BAST', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));
  test.describe.configure({ timeout: 180_000 });

  test('akses menu mengikuti role', async ({ browser, page }) => {
    await page.goto('/dashboard/basts');
    await expect(page.getByRole('link', { name: /^Buat BAST$/i })).toBeVisible();

    const marketing = await rolePage(browser, 'marketing');
    try {
      await marketing.goto('/dashboard/basts');
      await expect(marketing).toHaveURL(/\/basts$/);
      await expect(marketing.getByRole('link', { name: /^Buat BAST$/i })).toBeHidden();
    } finally {
      await marketing.context().close();
    }
  });

  test('buat dari project, cetak, unggah bertanda tangan, lalu terkunci', async ({ browser, page }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await browser.newContext({ baseURL: 'http://127.0.0.1:8011', storageState: ROLES.ppic.storageStatePath })
      .then((context) => context.newPage());

    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(ppic, order.url);

      // Tab BAST di project hanya daftar, tanpa tombol buat.
      await page.goto(project);
      await openTab(page, 'BAST');
      await expect(page.getByRole('button', { name: /Buat/i })).toHaveCount(0);

      await page.getByRole('link', { name: 'Buat BAST' }).click();
      await expect(page).toHaveURL(/\/basts\/create\?project=/);
      await expect(page.getByRole('textbox', { name: 'Klien' })).toHaveValue(/^Klien E2E Quotation/);
      await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue(/^Project E2E /);
      await expect(page.getByRole('textbox', { name: 'Tempat' })).toHaveValue('Tangerang Selatan');

      // Memilih tahap mengganti nama pekerjaan dengan nama tahap.
      await selectOption(page, 'Tahap Project', 'Public Hearing');
      await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue('Public Hearing');

      await page.getByRole('textbox', { name: 'Laporan Pekerjaan' }).fill('Pekerjaan selesai sesuai lingkup.');
      await selectOption(page, 'Pihak yang Menyerahkan', 'Ahmad Fauzi');
      await page.getByRole('textbox', { name: 'Nama Penerima' }).fill('Rina Wibawa');
      await page.getByRole('textbox', { name: 'Jabatan Penerima' }).fill('Manajer Proyek');
      await submitCreate(page);
      await expect(page).toHaveURL(/\/basts\/\d+$/);
      const bast = page.url();
      await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();

      const download = page.waitForEvent('download');
      await page.getByRole('button', { name: 'Download PDF' }).click();
      expect((await download).suggestedFilename()).toMatch(/^BAST-.*\.pdf$/);

      await page.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' }).click();
      const dialog = visibleDialog(page);
      await dialog.locator('input[type="file"]').setInputFiles({
        name: 'bast-ttd.pdf',
        mimeType: 'application/pdf',
        buffer: Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF'),
      });
      await expect(dialog.getByText('Pengunggahan selesai').first()).toBeVisible();
      const submit = dialog.locator('button[type="submit"]');
      await expect(submit).toBeEnabled();
      await submit.click();
      await expect(page.getByText('Dokumen bertanda tangan berhasil diunggah.').first()).toBeVisible();

      await page.goto(bast);
      await expect(page.getByText('Ditandatangani', { exact: true }).first()).toBeVisible();
      await expect(page.getByRole('link', { name: 'Ubah', exact: true })).toBeHidden();
      await expect(page.getByRole('button', { name: 'Hapus', exact: true })).toBeHidden();
      await expect(page.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' })).toBeHidden();
      await expect(page.getByRole('button', { name: 'Download PDF' })).toBeVisible();

      // BAST tidak mengubah status project.
      await page.goto(project);
      await expect(page.getByText('Berjalan', { exact: true }).first()).toBeVisible();
      await openTab(page, 'BAST');
      await expect(rowWith(page, 'Public Hearing')).toContainText('Ditandatangani');
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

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
