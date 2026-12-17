import { expect, test } from '@playwright/test';
import { ROLES } from '../../fixtures/roles';
import { selectField, selectOption } from '../../resources/master-resource';
import { E2E_BASE_URL, approvedOrder, createProject, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { submitCreate } from '../helpers/quotation-helpers';
import { EMPLOYEES } from '../../fixtures/master-data';
import {
  BAST_TEMPLATES, KONSULTAN_ITEMS, answerItems, chooseKind, createBast, downloadName, fillBastForm, itemCards, itemQuestions,
  itemRow, openCreateBast, openInspectionStep, uploadSigned,
} from '../helpers/bast-helpers';

// BAST project Konsultan versi SRS (docs/task/bast/README.md): tahap dan template wajib, butir Ya/Tidak, Draft →
// Lengkap → Ditandatangani. Ditambah BAST Langsung (tanpa template, langsung Lengkap) dan isi butir di layar HP. BAST Konstruksi ada di flows/konstruksi/bast.spec.ts, master template di
// flows/umum/bast-template.spec.ts. Ditulis ulang 13 Desember 2026.
test.describe('BAST Konsultan', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));
  test.describe.configure({ timeout: 240_000 });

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

  test('buat dari template, isi butir, Lengkap, cetak, unggah bertanda tangan, lalu terkunci', async ({ browser, page }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await browser.newContext({ baseURL: E2E_BASE_URL, storageState: ROLES.ppic.storageStatePath })
      .then((context) => context.newPage());

    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(ppic, order.url);

      // Form terbuka dari tab BAST project, klien dan nama pekerjaan terisi dari project.
      await openCreateBast(page, project);
      await expect(page.getByRole('textbox', { name: 'Klien' })).toHaveValue(/^Klien E2E Quotation/);
      await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue(/^Project E2E /);
      await expect(page.getByRole('textbox', { name: 'Tempat' })).toHaveValue('Tangerang Selatan');

      // Template hanya milik tipe project Konsultan; template Konstruksi tidak ditawarkan.
      // (Spec master template boleh menambah template Konsultan lain, jadi yang dicek hanya ada/tidaknya.)
      const templateOptions = (await selectField(page, 'Template BAST').locator('option').allInnerTexts()).map((option) => option.trim());
      expect(templateOptions).toContain(BAST_TEMPLATES.konsultan);
      expect(templateOptions).not.toContain(BAST_TEMPLATES.konstruksiI);
      expect(templateOptions).not.toContain(BAST_TEMPLATES.konstruksiII);

      // Tahap dan template wajib: simpan tanpa keduanya ditolak.
      await page.getByRole('textbox', { name: 'Laporan Pekerjaan' }).fill('Pekerjaan selesai sesuai lingkup.');
      await selectOption(page, 'Pihak yang Menyerahkan', EMPLOYEES.teknisKonsultan);
      await page.getByRole('textbox', { name: 'Nama Penerima' }).fill('Rina Wibawa');
      await page.getByRole('textbox', { name: 'Jabatan Penerima' }).fill('Manajer Proyek');
      // Template = <select> biasa: browser menahan simpan selama kosong.
      await page.getByRole('button', { name: 'Buat', exact: true }).click();
      await expect(page).toHaveURL(/\/basts\/create/);
      expect(await selectField(page, 'Template BAST').evaluate((select: HTMLSelectElement) => select.validity.valueMissing)).toBe(true);

      // Template terpilih tapi tahap kosong: ditolak server dengan pesan di kolom tahap.
      await selectOption(page, 'Template BAST', BAST_TEMPLATES.konsultan);
      await page.getByRole('button', { name: 'Buat', exact: true }).click();
      const stageField = page.locator('.fi-fo-field').filter({ has: page.locator('label', { hasText: 'Tahap Pekerjaan' }) });
      await expect(stageField.locator('.fi-fo-field-wrp-error-message')).toBeVisible();
      await expect(page).toHaveURL(/\/basts\/create/);

      // Tahap mengisi nama pekerjaan.
      await selectOption(page, 'Tahap Pekerjaan', 'Public Hearing');
      await expect(page.getByRole('textbox', { name: 'Nama Pekerjaan' })).toHaveValue('Public Hearing');
      await submitCreate(page);

      // Setelah dibuat langsung ke halaman Ubah dengan butir template, satu kartu per butir.
      await expect(page).toHaveURL(/\/basts\/\d+\/edit$/);
      const bast = page.url().replace(/\/edit$/, '');
      for (const question of KONSULTAN_ITEMS) {
        await expect(itemRow(page, question)).toContainText('*');
      }

      // Draft: belum ada PDF final dan unggah, tapi form isian manual bisa dicetak.
      await page.goto(bast);
      await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();
      await expect(page.getByRole('button', { name: 'Download PDF' })).toHaveCount(0);
      await expect(page.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' })).toHaveCount(0);
      expect(await downloadName(page, 'Cetak Form Isian')).toMatch(/^Form-BAST-.*\.pdf$/);

      // Satu butir wajib terjawab: masih Draft.
      await answerItems(page, bast, { [KONSULTAN_ITEMS[0]]: { answer: 'Ya' } });
      await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();
      await expect(page.getByRole('button', { name: 'Download PDF' })).toHaveCount(0);

      // Semua butir wajib terjawab (Tidak juga dihitung terjawab): Lengkap.
      await answerItems(page, bast, { [KONSULTAN_ITEMS[1]]: { answer: 'Tidak', notes: 'Revisi laporan menyusul.' } });
      await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
      // Halaman Lihat menampilkan butir sebagai kartu (nyaman di HP).
      const viewItem = (question: string) => page.locator('.fi-in-repeatable-item').filter({ hasText: question });
      await expect(page.getByText('Dengan Pemeriksaan', { exact: true })).toBeVisible();
      await expect(viewItem(KONSULTAN_ITEMS[0])).toContainText('Ya');
      await expect(viewItem(KONSULTAN_ITEMS[1])).toContainText('Tidak');
      await expect(viewItem(KONSULTAN_ITEMS[1])).toContainText('Revisi laporan menyusul.');
      expect(await downloadName(page, 'Download PDF')).toMatch(/^BAST-.*\.pdf$/);

      await uploadSigned(page, bast);
      await expect(page.getByRole('link', { name: 'Ubah', exact: true })).toBeHidden();
      await expect(page.getByRole('button', { name: 'Hapus', exact: true })).toBeHidden();
      await expect(page.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' })).toBeHidden();
      await expect(page.getByRole('button', { name: 'Cetak Form Isian' })).toBeHidden();
      await expect(page.getByRole('button', { name: 'Download PDF' })).toBeVisible();
      expect((await page.goto(bast + '/edit'))?.status()).toBe(403);

      // BAST tidak mengubah status project.
      await page.goto(project);
      await expect(page.getByText('Berjalan', { exact: true }).first()).toBeVisible();
      await openTab(page, 'BAST');
      await expect(rowWith(page, 'Public Hearing')).toContainText('Ditandatangani');
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('BAST Langsung: tanpa template dan butir, langsung Lengkap, cetak, unggah, terkunci', async ({ browser, page }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await browser.newContext({ baseURL: E2E_BASE_URL, storageState: ROLES.ppic.storageStatePath })
      .then((context) => context.newPage());

    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(ppic, order.url);

      // Bawaan Dengan Pemeriksaan; memilih Langsung menyembunyikan template.
      await openCreateBast(page, project);
      await expect(page.getByRole('radio', { name: 'Dengan Pemeriksaan' })).toBeChecked();
      await expect(selectField(page, 'Template BAST')).toBeVisible();
      await chooseKind(page, 'Langsung');
      await expect(page.getByText('Tanpa butir, langsung Lengkap')).toBeVisible();
      await expect(selectField(page, 'Template BAST')).toHaveCount(0);

      // Tahap tetap wajib untuk BAST Langsung.
      await fillBastForm(page, { handoverBy: EMPLOYEES.teknisKonsultan });
      await submitCreate(page);
      await expect(page.getByText('Tahap Pekerjaan wajib diisi.').first()).toBeVisible();

      await selectOption(page, 'Tahap Pekerjaan', 'Public Hearing');
      await submitCreate(page);

      // Tersimpan langsung Lengkap dan membuka halaman Lihat; tanpa butir dan tanpa Cetak Form Isian.
      await expect(page).toHaveURL(/\/basts\/\d+$/);
      const bast = page.url();
      await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
      await expect(page.getByText('Langsung', { exact: true })).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Butir Pemeriksaan' })).toHaveCount(0);
      await expect(page.getByRole('button', { name: 'Cetak Form Isian' })).toHaveCount(0);
      expect(await downloadName(page, 'Download PDF')).toMatch(/^BAST-.*\.pdf$/);

      // Daftar BAST menampilkan badge jenis.
      const code = (await page.title()).match(/BAST\/\d{2}\/\d{2}\/\d{4,}/)?.[0] ?? '';
      expect(code).toMatch(/^BAST\//);
      await page.goto('/dashboard/basts');
      await expect(rowWith(page, code)).toContainText('Langsung');

      await uploadSigned(page, bast);
      await expect(page.getByRole('link', { name: 'Ubah', exact: true })).toBeHidden();
      expect((await page.goto(bast + '/edit'))?.status()).toBe(403);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('isi butir nyaman di layar HP: kartu per butir tanpa geser ke samping', async ({ browser, page }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await browser.newContext({ baseURL: E2E_BASE_URL, storageState: ROLES.ppic.storageStatePath })
      .then((context) => context.newPage());

    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(ppic, order.url);
      const bast = await createBast(page, project, {
        stage: 'Public Hearing', template: BAST_TEMPLATES.konsultan, handoverBy: EMPLOYEES.teknisKonsultan,
      });

      await page.setViewportSize({ width: 375, height: 812 });
      await openInspectionStep(page, bast);
      await expect(itemCards(page)).toHaveCount(KONSULTAN_ITEMS.length);
      // Pertanyaan tampil utuh (turun baris), tidak terpotong.
      expect(await itemQuestions(page)).toEqual([...KONSULTAN_ITEMS]);
      // Halaman tidak melebar melewati layar.
      expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
      // Tombol jawaban cukup besar untuk jari.
      const yes = itemRow(page, KONSULTAN_ITEMS[0]).getByRole('button', { name: 'Ya', exact: true });
      expect((await yes.boundingBox())?.height ?? 0).toBeGreaterThanOrEqual(32);

      await answerItems(page, bast, {
        [KONSULTAN_ITEMS[0]]: { answer: 'Ya' },
        [KONSULTAN_ITEMS[1]]: { answer: 'Ya', notes: 'Diisi dari HP.' },
      });
      await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });
});
