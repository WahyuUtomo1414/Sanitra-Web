import { expect, test, type Page } from '@playwright/test';
import { selectOption, selectField } from '../../resources/master-resource';
import { expectTerm, infolistEntry, submitModal } from '../helpers/konsultan-helpers';
import { approvedOrder, createProject, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';
import { EMPLOYEES } from '../../fixtures/master-data';
import {
  BAST_TEMPLATES, completeBast, createBast as createBastWith, fillBastForm as fillWith, uploadSigned,
} from '../helpers/bast-helpers';

// Kasus negatif BAST project Konsultan (aturan B-01 s/d B-13, docs/task/bast/README.md). Ditulis 22 November 2026,
// disesuaikan 13 Desember 2026 untuk BAST per tahap dari template.
// Sesi `page` = Teknis (pembuat BAST). PPIC, Marketing, Finance, dan super_admin lewat rolePage().

type NegativeInput = { stage?: string; workName?: string };

const DEFAULT_STAGE = 'Public Hearing';

/** BAST Konsultan dengan tahap bawaan Public Hearing dan template Konsultan; mengembalikan URL halaman Lihat. */
async function createBast(page: Page, projectUrl: string, input: NegativeInput = {}): Promise<string> {
  return createBastWith(page, projectUrl, bastInput(input));
}

async function fillBastForm(page: Page, input: NegativeInput): Promise<void> {
  await fillWith(page, bastInput(input));
}

function bastInput(input: NegativeInput) {
  return {
    stage: input.stage ?? DEFAULT_STAGE,
    template: BAST_TEMPLATES.konsultan,
    workName: input.workName,
    handoverBy: EMPLOYEES.teknisKonsultan,
  };
}

/** Jawab semua butir lalu unggah dokumen bertanda tangan. */
async function signBast(page: Page, bastUrl: string): Promise<void> {
  await completeBast(page, bastUrl);
  await uploadSigned(page, bastUrl);
}

async function expectForbidden(page: Page, url: string): Promise<void> {
  const response = await page.goto(url);
  expect(response?.status(), `${url} harus 403`).toBe(403);
}

/** Baris tabel BAST di tab BAST halaman project. */
async function projectBastRows(page: Page, projectUrl: string) {
  await page.goto(projectUrl);
  await openTab(page, 'BAST');
  return page.getByRole('tabpanel').getByRole('row').filter({ has: page.getByRole('link', { name: 'Lihat' }) });
}

test.describe('BAST Konsultan — kasus negatif', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));
  test.describe.configure({ timeout: 240_000 });

  test('B-01: project Dibatalkan tidak bisa dibuatkan BAST, project Terkendala tetap bisa', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const owner = await rolePage(browser, 'superAdmin');

    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(ppic, order.url);
      const projectId = project.split('/').pop();

      // Pembanding: project Terkendala tetap boleh dibuatkan BAST.
      await page.goto(project);
      await openTab(page, 'Kendala');
      await page.getByRole('button', { name: 'Catat Kendala' }).click();
      await visibleDialog(page).getByRole('textbox', { name: 'Uraian Kendala' }).fill('Menunggu tanda tangan klien.');
      await submitModal(page);
      await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeVisible();
      await expect(infolistEntry(page, 'Status')).toHaveText(/^\s*Terkendala\s*$/);
      const blockedBast = await createBast(page, project, { workName: 'Serah terima saat terkendala' });

      // Super admin menutup SO tanpa invoice Belum Dibayar → project Dibatalkan.
      await owner.goto(order.url);
      await owner.getByRole('button', { name: 'Tutup SO' }).click();
      await visibleDialog(owner).getByRole('textbox', { name: 'Catatan Penutupan' }).fill('Pekerjaan dibatalkan klien.');
      await submitModal(owner);
      await expect(owner.getByText('Dibatalkan', { exact: true }).first()).toBeVisible();

      // Halaman project Dibatalkan: tombol Buat BAST hilang (Teknis berhak membuat BAST, lihat pembanding di atas).
      await page.goto(project);
      await expect(infolistEntry(page, 'Status')).toHaveText(/^\s*Dibatalkan\s*$/);
      await expect(page.getByRole('link', { name: 'Buat BAST' })).toHaveCount(0);

      // Pilihan Project di form tidak memuat project Dibatalkan.
      await page.goto('/dashboard/basts/create');
      await selectField(page, /^Project\*?$/).click();
      const projectCode = (await infolistCode(ppic, project)).trim();
      await page.locator('.fi-select-input-search-ctn input').filter({ visible: true }).last().fill(projectCode);
      await page.waitForLoadState('networkidle');
      await expect(page.getByRole('option', { name: new RegExp(projectCode.replace(/\//g, '\\/')) })).toHaveCount(0);

      // URL langsung ?project= project Dibatalkan: klien tidak terisi dan simpan ditolak, BAST tidak bertambah.
      await page.goto(`/dashboard/basts/create?project=${projectId}`);
      await expect(page.getByRole('textbox', { name: 'Klien' })).toHaveValue('');
      // Template mengikuti tipe project; project Dibatalkan tidak punya pilihan template sama sekali.
      await expect(selectField(page, 'Template BAST').locator('option')).toHaveCount(1);
      // Tahap tidak mengisi nama pekerjaan karena project tidak ditemukan; nama pekerjaan diisi manual.
      await fillWith(page, { ...bastInput({ workName: 'Serah terima project batal' }), stage: undefined, template: undefined });
      // Tanpa template yang bisa dipilih, browser menahan simpan (template = <select> wajib).
      await page.getByRole('button', { name: 'Buat', exact: true }).click();
      await expect(page).toHaveURL(/\/basts\/create/);
      expect(await selectField(page, 'Template BAST').evaluate((select: HTMLSelectElement) => select.validity.valueMissing)).toBe(true);
      const rows = await projectBastRows(page, project);
      await expect(rows).toHaveCount(1);
      await expect(rows.first()).toContainText('Serah terima saat terkendala');

      // BAST lama tetap bisa dilihat dan form isiannya tetap bisa dicetak.
      await page.goto(blockedBast);
      await expect(page.getByRole('button', { name: 'Cetak Form Isian' })).toBeVisible();
    } finally {
      await Promise.all([marketing, ppic, owner].map((role) => role.context().close()));
    }
  });

  test('B-02: pilihan tahap hanya memuat tahap project yang dipilih', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const projectA = await createProject(ppic, (await approvedOrder(marketing)).url);
      const projectB = await createProject(ppic, (await approvedOrder(marketing)).url);

      // Project B mendapat tahap khusus agar nama tahapnya bisa dibedakan dari project A.
      await ppic.goto(projectB);
      await openTab(ppic, 'Tahap');
      await ppic.getByRole('button', { name: 'Sunting Struktur Tahap' }).click();
      const structure = visibleDialog(ppic);
      const stageNames = structure.getByRole('textbox', { name: 'Nama Tahap' });
      await expect(stageNames.first()).toBeVisible();
      const stageCount = await stageNames.count();
      await structure.getByRole('button', { name: 'Tambahkan ke tahap', exact: true }).click();
      await expect(stageNames).toHaveCount(stageCount + 1);
      await stageNames.last().fill('Tahap Khusus B-02');
      await structure.getByRole('spinbutton', { name: 'Bobot' }).last().fill('5');
      await structure.getByRole('spinbutton', { name: 'Bobot' }).nth(1).fill('5');
      await submitModal(ppic);
      await expect(structure).toBeHidden();
      await openTab(ppic, 'Tahap');
      await expect(rowWith(ppic, 'Tahap Khusus B-02')).toBeVisible();

      // Form BAST untuk project A: tahap workflow ada, tahap khusus project B tidak.
      await page.goto(projectA);
      await page.getByRole('link', { name: 'Buat BAST' }).click();
      await selectField(page, 'Tahap Pekerjaan').click();
      await expect(page.getByRole('option', { name: 'Public Hearing', exact: true })).toBeVisible();
      await expect(page.getByRole('option', { name: 'Tahap Khusus B-02', exact: true })).toHaveCount(0);

      // Form BAST untuk project B: tahap khusus muncul.
      await page.goto(projectB);
      await page.getByRole('link', { name: 'Buat BAST' }).click();
      await selectField(page, 'Tahap Pekerjaan').click();
      await expect(page.getByRole('option', { name: 'Tahap Khusus B-02', exact: true })).toBeVisible();
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('B-05: periode selesai sebelum periode mulai ditolak dan BAST tidak tersimpan', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      // Periode project tanggal 10–20 bulan berjalan (fillProject), jadi periode BAST bawaan 10–20.
      const project = await createProject(ppic, (await approvedOrder(marketing)).url);
      await page.goto(project);
      await page.getByRole('link', { name: 'Buat BAST' }).click();
      await fillBastForm(page, { workName: 'Periode terbalik' });

      const endLabel = await page.locator('label', { hasText: 'Periode Selesai' }).first().getAttribute('for');
      const endInput = page.locator(`[id="${endLabel}"]`);
      await endInput.click();
      await endInput.locator('..').locator('..').getByRole('grid').getByText('5', { exact: true }).click();
      // Panel kalender menutupi tombol; tutup dengan klik judul halaman.
      await page.getByRole('heading').first().click();

      await page.getByRole('button', { name: 'Buat', exact: true }).click();
      const endField = page.locator('.fi-fo-field').filter({ has: page.locator('label', { hasText: 'Periode Selesai' }) });
      await expect(endField.locator('.fi-fo-field-wrp-error-message')).toBeVisible();
      await expect(page).toHaveURL(/\/basts\/create/);
      await expect(await projectBastRows(page, project)).toHaveCount(0);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('B-06 s/d B-10: banyak BAST, hapus Draft, Ditandatangani terkunci, status lain tidak berubah', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');

    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(ppic, order.url);

      // Kondisi awal (B-10).
      await expectTerm(finance, order.url, 'Termin Awal', 'Menunggu');
      await expectTerm(finance, order.url, 'Pelunasan', 'Menunggu');
      await expect(infolistEntry(finance, 'Status Order')).toHaveText(/^\s*Berjalan\s*$/);
      await page.goto(project);
      await expect(infolistEntry(page, 'Status')).toHaveText(/^\s*Berjalan\s*$/);
      await openTab(page, 'Tahap');
      await expect(page.getByText('Total bobot 100% · Progress 0%')).toBeVisible();
      await expect(rowWith(page, 'Public Hearing')).toContainText('Belum Dimulai');

      // B-09: dua BAST untuk satu project.
      const stageBast = await createBast(page, project, { stage: 'Public Hearing' });
      const draftBast = await createBast(page, project, { workName: 'BAST Draft untuk dihapus' });
      let rows = await projectBastRows(page, project);
      await expect(rows).toHaveCount(2);
      await expect(rowWith(page, 'Public Hearing')).toContainText('Draft');
      await expect(rowWith(page, 'BAST Draft untuk dihapus')).toContainText('Draft');

      // B-06: BAST Draft bisa dihapus dan hilang dari daftar.
      await page.goto(draftBast);
      await expect(page.getByRole('link', { name: 'Ubah', exact: true })).toBeVisible();
      await page.getByRole('button', { name: 'Hapus', exact: true }).click();
      await visibleDialog(page).getByRole('button', { name: /Konfirmasi|Confirm|Hapus/ }).click();
      await expect(page.getByText('BAST berhasil dihapus.').first()).toBeVisible();
      rows = await projectBastRows(page, project);
      await expect(rows).toHaveCount(1);
      await expect(rowWith(page, 'BAST Draft untuk dihapus')).toHaveCount(0);
      expect((await page.goto(draftBast))?.status()).toBe(404);

      // B-07: setelah butir lengkap dan diunggah bertanda tangan, tombol unggah hilang.
      await signBast(page, stageBast);
      await expect(page.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' })).toHaveCount(0);

      // B-06: Ditandatangani tidak punya Ubah/Hapus di halaman View, dan URL edit 403.
      // (Tombol Ubah di tabel daftar BAST diuji di test terpisah di bawah.)
      await expect(page.getByRole('link', { name: 'Ubah', exact: true })).toHaveCount(0);
      await expect(page.getByRole('button', { name: 'Hapus', exact: true })).toHaveCount(0);
      await expectForbidden(page, stageBast + '/edit');

      // B-08: PDF tetap bisa diunduh setelah Ditandatangani.
      await page.goto(stageBast);
      const download = page.waitForEvent('download');
      await page.getByRole('button', { name: 'Download PDF' }).click();
      expect((await download).suggestedFilename()).toMatch(/^BAST-.*\.pdf$/);

      // B-10: status project, tahap, termin, dan SO sama seperti sebelum BAST.
      await page.goto(project);
      await expect(infolistEntry(page, 'Status')).toHaveText(/^\s*Berjalan\s*$/);
      await openTab(page, 'Tahap');
      await expect(page.getByText('Total bobot 100% · Progress 0%')).toBeVisible();
      await expect(rowWith(page, 'Public Hearing')).toContainText('Belum Dimulai');
      await expectTerm(finance, order.url, 'Termin Awal', 'Menunggu');
      await expectTerm(finance, order.url, 'Pelunasan', 'Menunggu');
      await expect(infolistEntry(finance, 'Status Order')).toHaveText(/^\s*Berjalan\s*$/);
    } finally {
      await Promise.all([marketing, ppic, finance].map((role) => role.context().close()));
    }
  });

  test('B-06: daftar BAST tidak menawarkan Ubah untuk BAST Ditandatangani', async ({ page, browser }) => {
    // Bug ditemukan test ini 22 November 2026 (link Ubah tampil untuk BAST Ditandatangani) dan sudah diperbaiki di
    // TransBastsTable: EditAction kini mengikuti TransBastResource::canEdit.
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const project = await createProject(ppic, (await approvedOrder(marketing)).url);
      const draft = await createBast(page, project, { workName: 'BAST daftar Draft' });
      const signed = await createBast(page, project, { workName: 'BAST daftar Ditandatangani' });
      await signBast(page, signed);

      await page.goto('/dashboard/basts');
      // Pembanding: BAST Draft di daftar yang sama memang punya Ubah.
      const draftRow = page.getByRole('row').filter({ has: page.locator(`a[href$="/basts/${draft.split('/').pop()}"]`) }).first();
      await expect(draftRow.getByRole('link', { name: 'Ubah' })).toBeVisible();
      const signedRow = page.getByRole('row').filter({ has: page.locator(`a[href$="/basts/${signed.split('/').pop()}"]`) }).first();
      await expect(signedRow).toContainText('Ditandatangani');
      await expect(signedRow.getByRole('link', { name: 'Ubah' })).toHaveCount(0);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('B-13: template yang sudah dipakai BAST tidak bisa dihapus', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const owner = await rolePage(browser, 'superAdmin');

    try {
      const project = await createProject(ppic, (await approvedOrder(marketing)).url);
      await createBast(page, project, { workName: 'BAST pemakai template' });

      await owner.goto('/dashboard/bast-templates');
      const row = owner.getByRole('row').filter({ hasText: 'BAST-KONSULTAN' });
      await expect(row).toBeVisible();
      await expect(row.getByRole('button', { name: 'Hapus' })).toBeDisabled();
    } finally {
      await Promise.all([marketing, ppic, owner].map((role) => role.context().close()));
    }
  });

  test('akses role: Marketing dan Finance hanya melihat BAST', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');

    try {
      const project = await createProject(ppic, (await approvedOrder(marketing)).url);
      const bast = await createBast(page, project, { workName: 'BAST cek akses role' });
      await completeBast(page, bast);

      // Pembanding: Teknis (pembuat) melihat Ubah, Hapus, dan Unggah pada BAST Lengkap.
      await page.goto(bast);
      await expect(page.getByRole('link', { name: 'Ubah', exact: true })).toBeVisible();
      await expect(page.getByRole('button', { name: 'Hapus', exact: true })).toBeVisible();
      await expect(page.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' })).toBeVisible();

      for (const viewer of [marketing, finance]) {
        // Halaman lihat terbuka (Download PDF tampil) tetapi tanpa aksi ubah.
        await viewer.goto(bast);
        await expect(viewer.getByRole('button', { name: 'Download PDF' })).toBeVisible();
        await expect(viewer.getByRole('link', { name: 'Ubah', exact: true })).toHaveCount(0);
        await expect(viewer.getByRole('button', { name: 'Hapus', exact: true })).toHaveCount(0);
        await expect(viewer.getByRole('button', { name: 'Unggah Dokumen Bertanda Tangan' })).toHaveCount(0);
        await expectForbidden(viewer, '/dashboard/basts/create');
        await expectForbidden(viewer, bast + '/edit');

        await viewer.goto(project);
        await expect(viewer.getByText('Berjalan', { exact: true }).first()).toBeVisible();
        await expect(viewer.getByRole('link', { name: 'Buat BAST' })).toHaveCount(0);
      }

      // BAST tetap Lengkap dan tetap ada setelah percobaan role tanpa izin.
      await page.goto(bast);
      await expect(page.getByText('Lengkap', { exact: true }).first()).toBeVisible();
    } finally {
      await Promise.all([marketing, ppic, finance].map((role) => role.context().close()));
    }
  });
});

/** Nomor project dari halaman View project (dibuka dengan sesi lain agar halaman Teknis tidak berpindah). */
async function infolistCode(page: Page, projectUrl: string): Promise<string> {
  await page.goto(projectUrl);
  const heading = await page.getByRole('heading', { level: 1 }).innerText();
  return heading.replace(/^Lihat\s+/, '');
}
