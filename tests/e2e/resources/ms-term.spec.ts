import { expect, test, type Page } from '@playwright/test';
import { registerMasterResourceTests, selectField } from './master-resource';
import { rolePage } from '../flows/helpers/project-helpers';
import { createDraftQuotation, visibleDialog } from '../flows/helpers/quotation-helpers';
import { CONSTRUCTION_ORDER } from '../flows/helpers/konstruksi-helpers';
import { PROJECT_TYPES } from '../fixtures/master-data';

// Template Termin (docs/task/termin/README.md): master CRUD, validasi skema, dan "Pakai Template" di quotation.
// Ditulis 24 November 2026.

const KONSULTAN_TEMPLATE = 'Konsultan DP 30 / Pelunasan 70';
const KONSTRUKSI_TEMPLATE = 'Konstruksi DP 20 / 40 / 35 / Retensi 5';

registerMasterResourceTests({
  slug: 'term-templates',
  label: 'Template Termin',
  nameField: 'Nama Template',
  access: { 'super-admin': 'write', marketing: 'read' },
  codeIsAutomatic: true,
  fillCreate: async (page, name) => {
    await page.getByRole('textbox', { name: /^Nama Template\*?$/ }).fill(name);
    await fillTermRow(page, 0, 'Lunas', '100', '100');
  },
});

/** Isi baris ke-n repeater "Baris Termin" pada form Template Termin. */
async function fillTermRow(page: Page, index: number, name: string, percentage: string, threshold: string): Promise<void> {
  await page.getByRole('textbox', { name: /^Nama Termin\*?$/ }).nth(index).fill(name);
  await page.getByRole('spinbutton', { name: /^Persentase\*?$/ }).nth(index).fill(percentage);
  await page.getByRole('spinbutton', { name: /^Threshold Progres\*?$/ }).nth(index).fill(threshold);
}

function termRow(page: Page, name: string) {
  return page.getByRole('row').filter({ has: page.getByRole('cell', { name, exact: true }) });
}

/** Buka modal "Pakai Template" di tab Skema Termin dan kembalikan dialog serta pilihan template yang tampil. */
async function openApplyTemplate(page: Page, editUrl: string): Promise<{ dialog: ReturnType<typeof visibleDialog>; options: string[] }> {
  await page.goto(editUrl);
  await page.getByRole('tab', { name: 'Skema Termin' }).click();
  await page.getByRole('button', { name: 'Pakai Template', exact: true }).click();
  const dialog = visibleDialog(page);
  await selectField(dialog, /^Template Termin\*?$/).click();
  // Hanya opsi di dropdown modal ini; halaman edit quotation juga punya <select> native lain.
  const listbox = dialog.getByRole('listbox');
  await expect(listbox.getByRole('option').first()).toBeVisible();
  const options = await listbox.getByRole('option').allInnerTexts();
  return { dialog, options: options.map((option) => option.trim()) };
}

test.describe('Template Termin', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));
  test.describe.configure({ timeout: 300_000 });

  test('validasi skema: total 100%, threshold tidak dobel, retensi wajib threshold 100%', async ({ page }) => {
    await page.goto('/dashboard/term-templates/create');
    await page.getByRole('textbox', { name: /^Nama Template\*?$/ }).fill(`E2E Template Salah ${Date.now()}`);

    // Total 90%.
    await fillTermRow(page, 0, 'Uang Muka', '90', '0');
    await page.getByRole('button', { name: 'Buat', exact: true }).click();
    await expect(page.getByText('Total persentase termin harus 100%.')).toBeVisible();

    // Threshold dobel.
    await page.getByRole('button', { name: 'Tambah Termin' }).click();
    await fillTermRow(page, 1, 'Pelunasan', '10', '0');
    await page.getByRole('button', { name: 'Buat', exact: true }).click();
    await expect(page.getByText('Threshold progres antartermin tidak boleh sama.')).toBeVisible();

    // Retensi dengan threshold selain 100%.
    await page.getByRole('spinbutton', { name: /^Threshold Progres\*?$/ }).nth(1).fill('90');
    await page.getByRole('switch', { name: 'Retensi' }).nth(1).click();
    await page.getByRole('button', { name: 'Buat', exact: true }).click();
    await expect(page.getByText('Termin retensi "Pelunasan" harus memakai threshold progres 100%.')).toBeVisible();
    await expect(page).toHaveURL(/\/term-templates\/create$/);

    // Diperbaiki: retensi di threshold 100% → tersimpan, view menampilkan baris termin dan kode TOP.
    await page.getByRole('spinbutton', { name: /^Threshold Progres\*?$/ }).nth(1).fill('100');
    await page.getByRole('button', { name: 'Buat', exact: true }).click();
    await expect(page.getByText('Data berhasil dibuat').first()).toBeVisible();
    await expect(page.getByText(/TOP\d{4,}/).first()).toBeVisible();
    await expect(page.getByText('Uang Muka', { exact: true })).toBeVisible();
    await expect(page.getByText('Pelunasan', { exact: true })).toBeVisible();
  });

  test('data awal: 2 template Konsultan dan 2 template Konstruksi', async ({ page }) => {
    await page.goto('/dashboard/term-templates');
    for (const name of [
      KONSULTAN_TEMPLATE,
      'Konsultan DP 30 / Progres 40 / Pelunasan 30',
      KONSTRUKSI_TEMPLATE,
      'Konstruksi DP 30 / 65 / Retensi 5',
    ]) {
      await expect(termRow(page, name)).toHaveCount(1);
    }
  });

  test('Pakai Template mengganti termin quotation Draft sesuai alur kerja', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');

    try {
      // Konstruksi: hanya template Konstruksi yang tampil; termin manual diganti 4 termin template.
      const quotation = await createDraftQuotation(marketing, [['Termin Manual', '100', '90']], PROJECT_TYPES.konstruksi, CONSTRUCTION_ORDER.item);
      const { dialog, options } = await openApplyTemplate(marketing, quotation.editUrl);
      expect(options).toContain(KONSTRUKSI_TEMPLATE);
      expect(options).not.toContain(KONSULTAN_TEMPLATE);

      await dialog.getByRole('option', { name: KONSTRUKSI_TEMPLATE, exact: true }).click();
      await dialog.getByRole('button', { name: 'Pakai Template', exact: true }).click();
      await expect(marketing.getByText(`Template ${KONSTRUKSI_TEMPLATE} dipakai (4 termin).`)).toBeVisible();

      await marketing.goto(quotation.editUrl);
      await marketing.getByRole('tab', { name: 'Skema Termin' }).click();
      await expect(termRow(marketing, 'Termin Manual')).toHaveCount(0);
      for (const [name, percentage, threshold] of [['Uang Muka', '20%', '0%'], ['Progres 1', '40%', '50%'], ['Progres 2', '35%', '90%'], ['Retensi', '5%', '100%']]) {
        const row = termRow(marketing, name);
        await expect(row).toHaveCount(1);
        await expect(row.getByRole('cell', { name: percentage, exact: true }).first()).toBeVisible();
        await expect(row.getByRole('cell', { name: threshold, exact: true }).last()).toBeVisible();
      }

      // Termin hasil salinan tetap bisa diubah manual, dengan aturan retensi yang sama.
      await termRow(marketing, 'Retensi').getByRole('button', { name: 'Ubah' }).click();
      const editDialog = visibleDialog(marketing);
      await expect(editDialog.getByRole('switch', { name: 'Retensi' })).toBeChecked();
      await editDialog.getByRole('spinbutton', { name: /^Threshold Progres\*?$/ }).fill('95');
      await editDialog.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(marketing.getByText('Termin retensi harus memakai threshold progres 100%.')).toBeVisible();

      // Konsultan: hanya template Konsultan yang tampil.
      const konsultan = await createDraftQuotation(marketing, [['Termin Manual', '100', '90']], PROJECT_TYPES.konsultan);
      const konsultanModal = await openApplyTemplate(marketing, konsultan.editUrl);
      expect(konsultanModal.options).toContain(KONSULTAN_TEMPLATE);
      expect(konsultanModal.options).not.toContain(KONSTRUKSI_TEMPLATE);
    } finally {
      await marketing.context().close();
    }
  });
});
