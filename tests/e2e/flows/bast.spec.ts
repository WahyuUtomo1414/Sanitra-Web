import { randomUUID } from 'node:crypto';
import { expect, test, type Page } from '@playwright/test';
import { selectOption } from '../resources/master-resource';
import { approvedOrder, createProject, openTab, rolePage, rowWith } from './project-helpers';
import { submitCreate, visibleDialog } from './quotation-helpers';

const requiredQuestions = [
  'Seluruh pekerjaan telah selesai sesuai lingkup',
  'Dokumen pendukung telah diserahkan',
  'Hasil pekerjaan telah diperiksa',
];
const photoQuestion = 'Dokumentasi kondisi saat serah terima';
const picture = {
  name: 'bukti-bast.png',
  mimeType: 'image/png',
  buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMB/6AxA9sAAAAASUVORK5CYII=', 'base64'),
};

async function beginBast(page: Page, project: string): Promise<void> {
  await page.goto(project);
  await page.getByRole('link', { name: 'Buat BAST' }).click();
  await expect(page).toHaveURL(/\/basts\/create\?project=/);
}

async function createBast(page: Page): Promise<string> {
  await selectOption(page, 'Template BAST', 'BAST Pekerjaan');
  await selectOption(page, 'Pihak yang Menyerahkan', 'Ahmad Fauzi');
  await page.getByRole('textbox', { name: 'Nama Penerima' }).fill('Rina Wibawa');
  await page.getByRole('textbox', { name: 'Jabatan Penerima' }).fill('Manajer Proyek');
  await submitCreate(page);
  await expect(page).toHaveURL(/\/basts\/\d+$/);

  return page.url();
}

async function submitModal(page: Page): Promise<void> {
  const button = visibleDialog(page).locator('button[type="submit"]');
  await expect(button).toBeEnabled();
  await button.click();
}

async function fillItem(page: Page, question: string, answer: 'Ya' | 'Tidak' | null, photo = false): Promise<void> {
  await openTab(page, 'Butir');
  await rowWith(page, question).getByRole('button', { name: 'Isi', exact: true }).click();
  const dialog = visibleDialog(page);
  const file = dialog.locator('input[type="file"]');

  if (requiredQuestions.includes(question)) await expect(file).toHaveCount(0);
  if (answer === null) {
    await dialog.getByRole('checkbox', { name: 'Kosongkan Jawaban' }).check();
  } else {
    await dialog.getByRole('radio', { name: answer, exact: true }).check();
  }
  if (photo) {
    await file.setInputFiles(picture);
    await expect(dialog.getByText('Pengunggahan selesai').first()).toBeVisible();
  }

  await submitModal(page);
  await expect(dialog).toBeHidden();
}

async function createTemplate(owner: Page, type?: string, active = true): Promise<string> {
  const suffix = randomUUID();
  const name = 'Template E2E ' + suffix;
  await owner.goto('/dashboard/bast-templates/create');
  await owner.getByRole('textbox', { name: 'Kode', exact: true }).fill('TPL-' + suffix);
  await owner.getByRole('textbox', { name: 'Nama Template' }).fill(name);
  await owner.getByRole('textbox', { name: 'Judul Dokumen' }).fill(name);
  if (type) await selectOption(owner, 'Tipe Project', type);
  if (!active) await owner.getByRole('switch', { name: 'Aktif', exact: true }).click();
  await submitCreate(owner);
  await expect(owner).toHaveURL(/\/bast-templates\/\d+$/);
  return name;
}

test.describe('BAST', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));
  test.describe.configure({ timeout: 180_000 });

  test('draft, lengkap, PDF, dan penandatanganan tanpa mengubah Project atau termin', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(ppic, order.url);
      await beginBast(page, project);
      const client = page.getByRole('textbox', { name: 'Klien' });
      await expect(client).toBeDisabled();
      await expect(client).toHaveValue(/^Klien E2E Quotation/);
      const clientName = await client.inputValue();
      await createBast(page);
      await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();
      await expect(page.getByText(clientName, { exact: true })).toBeVisible();
      const print = page.getByRole('button', { name: 'Download PDF' });
      const upload = page.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' });
      await expect(print).toBeHidden();
      await openTab(page, 'Butir');
      for (const question of [...requiredQuestions, photoQuestion]) await expect(rowWith(page, question)).toHaveCount(1);
      await expect(page.getByRole('button', { name: 'Isi', exact: true })).toHaveCount(4);

      await fillItem(page, requiredQuestions[0], 'Ya');
      await fillItem(page, requiredQuestions[1], 'Tidak');
      await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();
      await expect(print).toBeHidden();
      await fillItem(page, requiredQuestions[2], 'Ya');
      await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
      await expect(print).toBeVisible();
      await expect(upload).toBeVisible();
      await expect(page.getByRole('button', { name: 'Hapus', exact: true })).toBeHidden();

      await fillItem(page, requiredQuestions[1], null);
      await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();
      await expect(upload).toBeHidden();
      await fillItem(page, requiredQuestions[1], 'Ya');
      await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
      await fillItem(page, photoQuestion, 'Ya', true);
      await openTab(page, 'Butir');
      await rowWith(page, photoQuestion).getByRole('button', { name: 'Isi' }).click();
      await expect(visibleDialog(page).getByText(/bukti-bast\.png|\.png/i).first()).toBeVisible();
      await page.keyboard.press('Escape');

      const downloaded = page.waitForEvent('download');
      await print.click();
      expect((await downloaded).suggestedFilename()).toMatch(/^BAST-.*\.pdf$/i);
      await upload.click();
      await visibleDialog(page).locator('input[type="file"]').setInputFiles({ ...picture, name: 'bast-ditandatangani.png' });
      await expect(visibleDialog(page).getByText('Pengunggahan selesai').first()).toBeVisible();
      await submitModal(page);
      await expect(page.getByText('Ditandatangani', { exact: true }).first()).toBeVisible();
      await expect(page.getByRole('link', { name: 'Unduh Dokumen Bertanda Tangan' })).toBeVisible();
      await expect(page.getByRole('link', { name: 'Ubah', exact: true })).toBeHidden();
      await openTab(page, 'Butir');
      await expect(page.getByRole('button', { name: 'Isi', exact: true })).toHaveCount(0);

      await page.goto(project);
      await expect(page.getByText('Berjalan', { exact: true }).first()).toBeVisible();
      await expect(page.getByText('0%', { exact: true }).first()).toBeVisible();
      await page.goto(order.url);
      await expect(page.getByText('Berjalan', { exact: true }).first()).toBeVisible();
      await openTab(page, 'Skema Termin');
      for (const term of ['Termin Awal', 'Pelunasan']) await expect(rowWith(page, term)).toContainText('Menunggu');
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('template terfilter, butir tersalin, dokumen jamak, dan hapus Draft', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const owner = await rolePage(browser, 'superAdmin');
    const originalQuestion = requiredQuestions[0];
    const changedQuestion = originalQuestion + ' (diperbarui)';
    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(ppic, order.url);
      const otherType = 'Tipe E2E ' + randomUUID();
      await owner.goto('/dashboard/project-types/create');
      await owner.getByRole('textbox', { name: 'Nama Tipe Project' }).fill(otherType);
      await submitCreate(owner);
      await expect(owner.getByText(otherType, { exact: true }).first()).toBeVisible();

      const restricted = await createTemplate(owner, otherType);
      const inactive = await createTemplate(owner, undefined, false);
      await beginBast(page, project);
      await page.getByRole('combobox', { name: 'Template BAST' }).click();
      await expect(page.getByRole('option', { name: 'BAST Pekerjaan', exact: true })).toBeVisible();
      await expect(page.getByRole('option', { name: restricted, exact: true })).toHaveCount(0);
      await expect(page.getByRole('option', { name: inactive, exact: true })).toHaveCount(0);
      await page.keyboard.press('Escape');

      const first = await createBast(page);
      await beginBast(page, project);
      const second = await createBast(page);
      expect(second).not.toEqual(first);
      await page.goto(project);
      await openTab(page, 'BAST');
      await expect(page.getByRole('link', { name: 'Lihat', exact: true })).toHaveCount(2);

      await owner.goto('/dashboard/bast-items');
      await owner.getByRole('searchbox', { name: 'Cari' }).fill(originalQuestion);
      await rowWith(owner, originalQuestion).getByRole('link', { name: 'Ubah', exact: true }).click();
      const questionField = owner.getByRole('textbox', { name: 'Pertanyaan / Pernyataan' });
      const save = owner.getByRole('button', { name: 'Simpan', exact: true });
      await questionField.fill(changedQuestion);
      await save.click();
      await expect(owner.getByText('Data berhasil disimpan').first()).toBeVisible();
      try {
        await page.goto(first);
        await openTab(page, 'Butir');
        await expect(rowWith(page, originalQuestion)).toBeVisible();
        await expect(rowWith(page, changedQuestion)).toHaveCount(0);
      } finally {
        await questionField.fill(originalQuestion);
        await save.click();
        await expect(owner.getByText('Data berhasil disimpan').first()).toBeVisible();
      }

      await page.goto(second);
      await page.getByRole('button', { name: 'Hapus', exact: true }).click();
      await submitModal(page);
      await expect(page).toHaveURL(/\/basts$/);
      await page.goto(project);
      await openTab(page, 'BAST');
      await expect(page.getByRole('link', { name: 'Lihat', exact: true })).toHaveCount(1);
    } finally {
      await Promise.all([marketing, owner, ppic].map((role) => role.context().close()));
    }
  });
});
