import { expect, test } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import {
  confirmPayment, createInvoice, expectTerm, infolistEntry, recordPayment, submitModal, updateStage,
} from '../helpers/konsultan-helpers';
import { approvedOrder, createProject, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { createDraftQuotation, itemName, sendQuotation, visibleDialog } from '../helpers/quotation-helpers';

// Kasus negatif di dalam alur Konsultan: aksi yang harus ditolak atau disembunyikan saat syarat alur belum
// terpenuhi. Lulus 22 November 2026 (run tersendiri dan run penuh). Akses per role ada di akses-role.spec.ts.

test.describe('Alur Konsultan — kasus negatif', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-marketing'));
  test.describe.configure({ timeout: 240_000 });

  test('quotation tidak bisa dikirim sebelum lengkap (BR-01)', async ({ page }) => {
    // Total termin 40%: belum 100.
    const partial = await createDraftQuotation(page, [['Termin Awal', '40', '20']]);
    await expect(page.getByText('Lengkapi quotation sebelum dikirim: Total persentase termin harus 100%.')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Kirim Penawaran', exact: true })).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Download PDF' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Ubah Detail', exact: true })).toBeVisible();

    // Termin lengkap tetapi item dihapus: belum punya item.
    const noItem = await createDraftQuotation(page);
    await page.goto(noItem.editUrl);
    await page.getByRole('tab', { name: 'Item', exact: true }).click();
    await rowWith(page, itemName).getByRole('button', { name: 'Hapus' }).click();
    await visibleDialog(page).getByRole('button', { name: 'Hapus', exact: true }).click();
    await expect(page.getByRole('row').filter({ hasText: itemName })).toHaveCount(0);
    await page.goto(noItem.viewUrl);
    await expect(page.getByText('Lengkapi quotation sebelum dikirim: Quotation harus memiliki minimal satu item.')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Kirim Penawaran', exact: true })).toHaveCount(0);

    // Quotation pertama tetap Draft (tidak ada yang terkirim).
    await page.goto(partial.viewUrl);
    await expect(page.getByText('Draft', { exact: true }).first()).toBeVisible();
  });

  test('quotation yang sudah dikirim terkunci dari perubahan (BR-11)', async ({ page }) => {
    const quotation = await createDraftQuotation(page);
    await sendQuotation(page);

    await expect(page.getByRole('link', { name: 'Ubah Detail', exact: true })).toHaveCount(0);
    const response = await page.goto(quotation.editUrl);
    expect(response?.status()).toBe(403);

    // Daftar quotation: tombol Ubah dan Hapus tidak tersedia untuk quotation Dikirim.
    await page.goto('/dashboard/quotations');
    await page.getByRole('searchbox', { name: 'Cari' }).fill(quotation.code);
    const row = page.getByRole('row').filter({ hasText: quotation.code });
    await expect(row).toContainText('Dikirim');
    await expect(row.getByRole('link', { name: 'Ubah' })).toHaveCount(0);
    await expect(row.getByRole('button', { name: 'Hapus' })).toHaveCount(0);
  });

  test('pembayaran ditolak tidak mengubah tagihan, dan invoice belum lunas mengunci penutupan SO', async ({ page, browser }) => {
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');
    const owner = await rolePage(browser, 'superAdmin');

    try {
      // Uang Muka threshold 0: Siap Ditagih begitu project dibuat, tanpa perlu menyelesaikan tahap.
      const order = await approvedOrder(page, { terms: [['Uang Muka', '40', '0'], ['Pelunasan', '60', '100']] });
      await createProject(ppic, order.url);
      await expectTerm(finance, order.url, 'Uang Muka', 'Siap Ditagih');
      const invoice = await createInvoice(finance, order.url, 'Uang Muka');

      // SO tidak bisa ditutup selama ada invoice Belum Dibayar.
      await owner.goto(order.url);
      await owner.getByRole('button', { name: 'Tutup SO' }).click();
      await selectOption(owner, 'Alasan Penutupan', 'Dibatalkan');
      await submitModal(owner);
      await expect(owner.getByText('Selesaikan semua invoice yang belum dibayar sebelum menutup Sales Order.')).toBeVisible();
      await owner.goto(order.url);
      await expect(infolistEntry(owner, 'Status Order')).toHaveText(/^\s*Berjalan\s*$/);

      // Pembayaran Menunggu Verifikasi: invoice tidak bisa dibatalkan dan tidak bisa dicatat pembayaran kedua.
      const rejected = await recordPayment(finance, invoice);
      await finance.goto(invoice.url);
      await expect(finance.getByText('Belum Dibayar', { exact: true }).first()).toBeVisible();
      await expect(finance.getByRole('button', { name: 'Batalkan Invoice' })).toHaveCount(0);
      await expect(finance.getByRole('button', { name: 'Catat Pembayaran' })).toHaveCount(0);

      // Tolak tanpa alasan ditolak validasi; dengan alasan status Ditolak.
      await finance.goto(rejected);
      await finance.getByRole('button', { name: 'Tolak Pembayaran', exact: true }).click();
      const dialog = visibleDialog(finance);
      await submitModal(finance);
      await expect(dialog.getByRole('textbox', { name: 'Alasan Penolakan' })).toBeVisible();
      await dialog.getByRole('textbox', { name: 'Alasan Penolakan' }).fill('Bukti transfer tidak terbaca.');
      await submitModal(finance);
      await expect(finance.getByText('Pembayaran ditolak.')).toBeVisible();
      await finance.goto(rejected);
      await expect(finance.getByText('Ditolak', { exact: true }).first()).toBeVisible();
      await expect(finance.getByRole('button', { name: 'Konfirmasi Pembayaran', exact: true })).toHaveCount(0);
      await expect(finance.getByRole('button', { name: 'Download Kwitansi' })).toHaveCount(0);

      // Invoice, termin, dan SO tidak berubah; invoice kembali bisa dibatalkan.
      await finance.goto(invoice.url);
      await expect(finance.getByText('Belum Dibayar', { exact: true }).first()).toBeVisible();
      await expect(finance.getByRole('button', { name: 'Batalkan Invoice' })).toBeVisible();
      await expectTerm(finance, order.url, 'Uang Muka', 'Sudah Ditagih');
      await expect(infolistEntry(finance, 'Status Order')).toHaveText(/^\s*Berjalan\s*$/);

      // Pembayaran baru lalu dikonfirmasi: Lunas, dan invoice Lunas tidak bisa dibatalkan.
      await confirmPayment(finance, await recordPayment(finance, invoice));
      await finance.goto(invoice.url);
      await expect(finance.getByText('Lunas', { exact: true }).first()).toBeVisible();
      await expect(finance.getByRole('button', { name: 'Batalkan Invoice' })).toHaveCount(0);
      await expect(finance.getByRole('button', { name: 'Catat Pembayaran' })).toHaveCount(0);
      await expectTerm(finance, order.url, 'Uang Muka', 'Lunas');
      // SO tetap Berjalan: project belum selesai dan Pelunasan belum dibayar (K-13).
      await expect(infolistEntry(finance, 'Status Order')).toHaveText(/^\s*Berjalan\s*$/);
    } finally {
      await Promise.all([ppic, finance, owner].map((role) => role.context().close()));
    }
  });

  test('project Terkendala membekukan tahap dan override, tetapi invoice tetap bisa dibuat (K-18)', async ({ page, browser }) => {
    const ppic = await rolePage(browser, 'ppic');
    const teknis = await rolePage(browser, 'teknis');
    const finance = await rolePage(browser, 'finance');
    const owner = await rolePage(browser, 'superAdmin');

    try {
      const order = await approvedOrder(page, {
        terms: [['Uang Muka', '20', '0'], ['Termin Awal', '30', '20'], ['Pelunasan', '50', '100']],
      });
      const project = await createProject(ppic, order.url);

      // Penyusunan Draf (bobot 20) Selesai → Termin Awal Siap Ditagih → invoice mengunci tahap itu.
      await openTab(ppic, 'Tahap');
      await updateStage(ppic, 'Penyusunan Draf', 'Selesai');
      await expect(visibleDialog(ppic)).toBeHidden();
      await expectTerm(finance, order.url, 'Termin Awal', 'Siap Ditagih');
      await createInvoice(finance, order.url, 'Termin Awal');

      // Sebelum kendala: super admin melihat Override pada tahap terkunci.
      await owner.goto(project);
      await openTab(owner, 'Tahap');
      await expect(rowWith(owner, 'Penyusunan Draf').getByRole('button', { name: 'Override' })).toBeVisible();

      // Teknis mencatat kendala → project Terkendala.
      await teknis.goto(project);
      await openTab(teknis, 'Kendala');
      await teknis.getByRole('button', { name: 'Catat Kendala' }).click();
      await visibleDialog(teknis).getByRole('textbox', { name: 'Uraian Kendala' }).fill('Dinas menunda jadwal sidang.');
      await submitModal(teknis);
      await expect(teknis.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeVisible();

      // Selama Terkendala: tidak ada Ubah Status maupun Override (super admin sekalipun). Sunting Struktur sudah
      // tersembunyi sejak termin ditagih, jadi tidak dipakai sebagai bukti di sini.
      await owner.goto(project);
      await expect(infolistEntry(owner, 'Status')).toHaveText(/^\s*Terkendala\s*$/);
      await openTab(owner, 'Tahap');
      await expect(owner.getByRole('button', { name: 'Ubah Status' })).toHaveCount(0);
      await expect(rowWith(owner, 'Penyusunan Draf').getByRole('button', { name: 'Override' })).toHaveCount(0);

      // Penagihan tetap berjalan: Uang Muka (threshold 0) masih bisa ditagih.
      const invoice = await createInvoice(finance, order.url, 'Uang Muka');
      await expect(finance).toHaveURL(invoice.url);
      await expectTerm(finance, order.url, 'Uang Muka', 'Sudah Ditagih');

      // Teknis tidak bisa menyelesaikan kendala; PPIC bisa, lalu project kembali Berjalan.
      await teknis.goto(project);
      await openTab(teknis, 'Kendala');
      await expect(rowWith(teknis, 'Dinas menunda jadwal sidang.').getByRole('button', { name: 'Selesaikan', exact: true })).toHaveCount(0);
      await ppic.goto(project);
      await openTab(ppic, 'Kendala');
      await rowWith(ppic, 'Dinas menunda jadwal sidang.').getByRole('button', { name: 'Selesaikan', exact: true }).click();
      await visibleDialog(ppic).getByRole('textbox', { name: 'Catatan Penyelesaian' }).fill('Jadwal sidang baru sudah terbit.');
      await submitModal(ppic);
      await openTab(ppic, 'Kendala');
      await expect(rowWith(ppic, 'Dinas menunda jadwal sidang.')).toContainText('Terselesaikan');
      await owner.goto(project);
      await expect(infolistEntry(owner, 'Status')).toHaveText(/^\s*Berjalan\s*$/);
      await openTab(owner, 'Tahap');
      await expect(rowWith(owner, 'Penyusunan Draf').getByRole('button', { name: 'Override' })).toBeVisible();
    } finally {
      await Promise.all([ppic, teknis, finance, owner].map((role) => role.context().close()));
    }
  });

  test('satu Sales Order hanya punya satu project (K-01) dan progress tidak naik dari tahap yang belum selesai (K-03)', async ({ page, browser }) => {
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(page);
      const project = await createProject(ppic, order.url);

      await ppic.goto(order.url);
      await expect(ppic.getByRole('link', { name: 'Buat Project' })).toHaveCount(0);
      // Pilihan Sales Order di form Buat Project tidak lagi memuat SO ini.
      await ppic.goto('/dashboard/projects/create');
      await ppic.getByRole('combobox', { name: 'Sales Order' }).click();
      const orderCode = order.code;
      await ppic.locator('.fi-select-input-search-ctn input').filter({ visible: true }).last().fill(orderCode);
      await ppic.waitForLoadState('networkidle');
      await expect(ppic.getByRole('option', { name: new RegExp(orderCode.replace(/\//g, '\\/')) })).toHaveCount(0);

      // Terkendala dan Sedang Dikerjakan tidak menambah progress; Terkendala wajib catatan (K-09).
      await ppic.goto(project);
      await openTab(ppic, 'Tahap');
      await updateStage(ppic, 'Pembentukan Tim', 'Sedang Dikerjakan');
      await openTab(ppic, 'Tahap');
      await updateStage(ppic, 'Pengumpulan Data / Pemberkasan', 'Terkendala');
      await expect(ppic.getByText(/Catatan wajib diisi/).first()).toBeVisible();
      await visibleDialog(ppic).getByRole('textbox', { name: 'Catatan' }).fill('Data klien belum lengkap.');
      await submitModal(ppic);
      await openTab(ppic, 'Tahap');
      await expect(rowWith(ppic, 'Pengumpulan Data / Pemberkasan')).toContainText('Terkendala');
      await expect(ppic.getByText('Total bobot 100% · Progress 0%')).toBeVisible();
      // Status tahap Terkendala tidak membuat project Terkendala; hanya kendala project yang membekukan.
      await expect(infolistEntry(ppic, 'Status')).toHaveText(/^\s*Berjalan\s*$/);
    } finally {
      await ppic.context().close();
    }
  });
});
