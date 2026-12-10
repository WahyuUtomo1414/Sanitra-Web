import { expect, test, type Page } from '@playwright/test';
import { ROLES } from '../../fixtures/roles';
import { selectOption } from '../../resources/master-resource';
import { createInvoice, expectTerm, payInvoice, submitModal, updateStage } from '../helpers/konsultan-helpers';
import { approvedOrder, createProject, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';

test.describe('Project Konsultan', () => {
  // Dijalankan sekali; sesi `page` memakai akun PPIC, pemilik alur project.
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));
  test.use({ storageState: ROLES.ppic.storageStatePath });
  test.describe.configure({ timeout: 180_000 });

  test('struktur, status, invoice, pembayaran, dan penutupan otomatis', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const finance = await rolePage(browser, 'finance');

    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(page, order.url);
      await openTab(page, 'Tahap');
      await page.getByRole('button', { name: 'Sunting Struktur Tahap' }).click();
      const structure = visibleDialog(page);
      // Tiap tahap punya tombol "Tambah Poin" (work_detail JSON), jadi pakai label tombol repeater tahap.
      const stageNames = structure.getByRole('textbox', { name: 'Nama Tahap' });
      await expect(stageNames.first()).toBeVisible();
      const stageCount = await stageNames.count();
      await structure.getByRole('button', { name: 'Tambahkan ke tahap', exact: true }).click();
      // Tunggu baris baru dirender; tanpa ini .last() mengisi tahap terakhir yang lama.
      await expect(stageNames).toHaveCount(stageCount + 1);
      await structure.getByRole('textbox', { name: 'Nama Tahap' }).last().fill('Tahap Tambahan E2E');
      await structure.getByRole('spinbutton', { name: 'Bobot' }).last().fill('5');
      await submitModal(page);
      await expect(page.getByText('Total bobot tahap harus 100%.')).toBeVisible();
      await structure.getByRole('spinbutton', { name: 'Bobot' }).nth(1).fill('5');
      await submitModal(page);
      await expect(structure).toBeHidden();
      await openTab(page, 'Tahap');
      await expect(rowWith(page, 'Tahap Tambahan E2E')).toBeVisible();
      await expect(page.getByText('Total bobot 100% · Progress 0%')).toBeVisible();

      await updateStage(page, 'Penyusunan Draf', 'Selesai');
      await openTab(page, 'Tahap');
      await expect(rowWith(page, 'Penyusunan Draf')).toContainText('Selesai');
      await expect(page.getByText('Total bobot 100% · Progress 20%')).toBeVisible();
      await openTab(page, 'Log Monitoring');
      await expect(rowWith(page, 'Penyusunan Draf')).toContainText('0% → 20%');

      await expectTerm(finance, order.url, 'Termin Awal', 'Siap Ditagih');
      const firstInvoice = await createInvoice(finance, order.url, 'Termin Awal');
      await expectTerm(finance, order.url, 'Termin Awal', 'Sudah Ditagih');
      await page.goto(project);
      await openTab(page, 'Tahap');
      await expect(rowWith(page, 'Penyusunan Draf').getByRole('button', { name: 'Ubah Status' })).toBeHidden();
      await expect(page.getByRole('button', { name: 'Sunting Struktur Tahap' })).toBeHidden();

      await payInvoice(finance, firstInvoice);
      await expectTerm(finance, order.url, 'Termin Awal', 'Lunas');

      for (const stage of ['Pembentukan Tim', 'Pengumpulan Data / Pemberkasan', 'Public Hearing', 'Pemeriksaan Draf',
        'Submit ke Dinas', 'Pemeriksaan Administrasi', 'Sidang', 'Perbaikan', 'Selesai / Penyerahan Akhir',
        'Tahap Tambahan E2E']) {
        await updateStage(page, stage, 'Selesai');
        await openTab(page, 'Tahap');
        await expect(rowWith(page, stage)).toContainText('Selesai');
      }
      await expect(page.getByText('Total bobot 100% · Progress 100%')).toBeVisible();
      await expectTerm(finance, order.url, 'Pelunasan', 'Siap Ditagih');
      await payInvoice(finance, await createInvoice(finance, order.url, 'Pelunasan'));
      await expectTerm(finance, order.url, 'Pelunasan', 'Lunas');
      await expect(finance.getByText('Selesai', { exact: true }).first()).toBeVisible();
      await page.goto(project);
      await expect(page.getByText('Selesai', { exact: true }).first()).toBeVisible();
    } finally {
      await Promise.all([marketing, finance].map((role) => role.context().close()));
    }
  });

  test('kendala membekukan project sampai kendala terakhir selesai', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    try {
      const order = await approvedOrder(marketing);
      await createProject(page, order.url);
      for (const description of ['Menunggu dokumen klien', 'Akses lokasi ditunda']) {
        await openTab(page, 'Kendala');
        await page.getByRole('button', { name: 'Catat Kendala' }).click();
        const dialog = visibleDialog(page);
        await dialog.getByRole('textbox', { name: 'Uraian Kendala' }).fill(description);
        if (description.startsWith('Menunggu')) {
          await dialog.locator('input[type="file"]').setInputFiles({
            name: 'kendala.png',
            mimeType: 'image/png',
            buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMB/6AxA9sAAAAASUVORK5CYII=', 'base64'),
          });
          await expect(dialog.getByText('Pengunggahan selesai').first()).toBeVisible();
        }
        await submitModal(page);
        await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeVisible();
        await openTab(page, 'Kendala');
        await expect(rowWith(page, description)).toContainText('Terbuka');
        if (description.startsWith('Menunggu')) {
          await rowWith(page, description).getByRole('button', { name: 'Detail' }).click();
          await expect(visibleDialog(page).getByRole('link', { name: 'kendala.png' })).toBeVisible();
          await visibleDialog(page).locator('button').first().click();
          await openTab(page, 'Log Monitoring');
          await expect(rowWith(page, description)).toHaveCount(1);
          await expect(rowWith(page, description)).toContainText('Berjalan → Terkendala');
          await openTab(page, 'Tahap');
          await expect(page.getByRole('button', { name: 'Sunting Struktur Tahap' })).toBeHidden();
          await expect(page.getByRole('button', { name: 'Ubah Status' })).toHaveCount(0);
        }
      }
      for (const description of ['Menunggu dokumen klien', 'Akses lokasi ditunda']) {
        await openTab(page, 'Kendala');
        await rowWith(page, description).getByRole('button', { name: 'Selesaikan', exact: true }).click();
        const dialog = visibleDialog(page);
        const notes = dialog.getByRole('textbox', { name: 'Catatan Penyelesaian' });
        await submitModal(page);
        // Pembungkus .fi-modal dilaporkan hidden oleh Playwright walau modal terbuka; periksa isinya.
        await expect(notes).toBeVisible();
        await expect(notes).toHaveValue('');
        await notes.fill('Kendala telah ditangani.');
        await submitModal(page);
        await openTab(page, 'Kendala');
        await expect(rowWith(page, description)).toContainText('Terselesaikan');
        if (description.startsWith('Menunggu')) {
          await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeVisible();
        }
      }
      await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeHidden();
      await openTab(page, 'Tahap');
      await expect(rowWith(page, 'Public Hearing').getByRole('button', { name: 'Ubah Status' })).toBeVisible();
    } finally {
      await marketing.context().close();
    }
  });

  test('Teknis mengubah status tahap tetapi tidak menyunting struktur atau menyelesaikan kendala', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const teknis = await rolePage(browser, 'teknis');
    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(page, order.url);
      await openTab(page, 'Kendala');
      await page.getByRole('button', { name: 'Catat Kendala' }).click();
      await visibleDialog(page).getByRole('textbox', { name: 'Uraian Kendala' }).fill('Kendala untuk cek akses Teknis');
      await submitModal(page);
      await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeVisible();

      await teknis.goto('/dashboard/projects');
      await expect(teknis.getByRole('link', { name: /^Buat Project$/i })).toBeHidden();
      await teknis.goto(project);
      await openTab(teknis, 'Kendala');
      await expect(rowWith(teknis, 'Kendala untuk cek akses Teknis')).toContainText('Terbuka');
      await expect(teknis.getByRole('button', { name: 'Selesaikan', exact: true })).toHaveCount(0);
      await expect(teknis.getByRole('button', { name: 'Catat Kendala' })).toBeVisible();

      await openTab(page, 'Kendala');
      await rowWith(page, 'Kendala untuk cek akses Teknis').getByRole('button', { name: 'Selesaikan', exact: true }).click();
      await visibleDialog(page).getByRole('textbox', { name: 'Catatan Penyelesaian' }).fill('Selesai.');
      await submitModal(page);

      await teknis.goto(project);
      await openTab(teknis, 'Tahap');
      await expect(rowWith(teknis, 'Public Hearing').getByRole('button', { name: 'Ubah Status' })).toBeVisible();
      await expect(teknis.getByRole('button', { name: 'Sunting Struktur Tahap' })).toBeHidden();
    } finally {
      await Promise.all([marketing, teknis].map((role) => role.context().close()));
    }
  });

  test('catatan wajib, override, pembatalan invoice, dan penutupan manual', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const finance = await rolePage(browser, 'finance');
    const owner = await rolePage(browser, 'superAdmin');
    // Bobot 20 = threshold Termin Awal, sehingga termin Siap Ditagih setelah tahap ini Selesai.
    // Public Hearing hanya berbobot 10 sejak workflow Konsultan menjadi 10 tahap.
    const stage = 'Penyusunan Draf';

    try {
      const order = await approvedOrder(marketing);
      const project = await createProject(page, order.url);
      await openTab(page, 'Tahap');
      await updateStage(page, stage, 'Terkendala');
      await expect(page.getByText(/Catatan wajib diisi/).first()).toBeVisible();
      await visibleDialog(page).getByRole('textbox', { name: 'Catatan' }).fill('Pekerjaan tertunda.');
      await submitModal(page);
      await openTab(page, 'Tahap');
      await updateStage(page, stage, 'Belum Dimulai');
      await expect(page.getByText(/Catatan wajib diisi/).first()).toBeVisible();
      await selectOption(page, 'Status', 'Selesai');
      await submitModal(page);
      // Tunggu simpan selesai sebelum Finance membuka SO; halaman SO tidak memuat ulang status termin sendiri.
      await expect(visibleDialog(page)).toBeHidden();
      await openTab(page, 'Tahap');
      await expect(rowWith(page, stage)).toContainText('Selesai');

      const invoice = await createInvoice(finance, order.url, 'Termin Awal');
      await page.goto(project);
      await openTab(page, 'Tahap');
      await expect(rowWith(page, stage).getByRole('button', { name: 'Ubah Status' })).toBeHidden();
      await expect(rowWith(page, stage).getByRole('button', { name: 'Override' })).toBeHidden();
      await owner.goto(project);
      await openTab(owner, 'Tahap');
      await rowWith(owner, stage).getByRole('button', { name: 'Override' }).click();
      await selectOption(owner, 'Status', 'Sedang Dikerjakan');
      await visibleDialog(owner).getByRole('textbox', { name: 'Alasan' }).fill('Koreksi tahap terkunci.');
      await submitModal(owner);
      await openTab(owner, 'Log Monitoring');
      await expect(rowWith(owner, 'Koreksi tahap terkunci.')).toContainText('Override');
      await expect(rowWith(owner, 'Koreksi tahap terkunci.')).toContainText('20% → 0%');

      await finance.goto(invoice.url);
      await finance.getByRole('button', { name: 'Batalkan Invoice' }).click();
      await visibleDialog(finance).getByRole('textbox', { name: 'Alasan Pembatalan' }).fill('Koreksi penagihan.');
      await submitModal(finance);
      await expectTerm(finance, order.url, 'Termin Awal', 'Siap Ditagih');
      await page.goto(project);
      await openTab(page, 'Tahap');
      await expect(rowWith(page, stage).getByRole('button', { name: 'Ubah Status' })).toBeVisible();

      await owner.goto(order.url);
      await owner.getByRole('button', { name: 'Tutup SO' }).click();
      await expect(visibleDialog(owner).getByText('Sales Order akan berstatus Dibatalkan.', { exact: false })).toBeVisible();
      await visibleDialog(owner).getByRole('textbox', { name: 'Catatan Penutupan' }).fill('Pekerjaan dibatalkan.');
      await submitModal(owner);
      await expect(owner.getByText('Dibatalkan', { exact: true }).first()).toBeVisible();
      await owner.goto(project);
      await expect(owner.getByText('Dibatalkan', { exact: true }).first()).toBeVisible();
    } finally {
      await Promise.all([marketing, finance, owner].map((role) => role.context().close()));
    }
  });
});
