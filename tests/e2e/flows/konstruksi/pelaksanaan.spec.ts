import { expect, test } from '@playwright/test';
import { selectOption, selectField } from '../../resources/master-resource';
import { createInvoice, expectTerm, infolistEntry, payInvoice, submitModal } from '../helpers/konsultan-helpers';
import { approvedOrder, openTab, rolePage, rowWith } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';
import {
  CONSTRUCTION_ORDER, LEAF_NUMBERS, checkLeaf, closeDialog, createConstructionProject, expectProgress, openStageBox, rowAction,
  stageBox, tableRow, uncheckLeaf,
} from '../helpers/konstruksi-helpers';

// Pelaksanaan Konstruksi bertingkat (paket 04): checkbox di kolom Selesai, tahap induk otomatis, alert penolakan.
// Session `page` = Teknis (pencentang). Bobot dari ProjectSeeder: Mobilisasi 5% → 1.1 dan 1.2 masing-masing 2,5%.

const LEAVES = LEAF_NUMBERS.length;

test.describe('Pelaksanaan Konstruksi bertingkat', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis-konstruksi'));
  test.describe.configure({ timeout: 300_000 });

  test('centang sub-pekerjaan, tahap induk selesai otomatis, batal centang wajib alasan', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createConstructionProject(ppic, order.url);

      await page.goto(project);
      await openTab(page, 'Tahap');
      await expectProgress(page, 0, 0, LEAVES);
      await expect(tableRow(page, '1.1')).toContainText('2,5%');

      // Tahap induk tidak dicentang langsung: alert menjelaskan.
      let dialog = await openStageBox(page, '1');
      await expect(dialog.getByRole('heading', { name: 'Tahap dihitung otomatis' })).toBeVisible();
      await expect(dialog).toContainText('(0 dari 2)');
      await expect(dialog.getByRole('button', { name: 'Tandai selesai' })).toHaveCount(0);
      await closeDialog(page, dialog);

      // Sub pertama: progres naik 2,5% (tampil tepat; kolom progress dibulatkan ke bawah untuk termin), induk "1 dari 2 selesai".
      dialog = await openStageBox(page, '1.1');
      await expect(dialog).toContainText('Progres project naik 2,5%.');
      await expect(dialog).toContainText('Tahap "Mobilisasi" masih menunggu 1 sub-pekerjaan lain.');
      await closeDialog(page, dialog);
      await checkLeaf(page, '1.1');
      await expectProgress(page, 2.5, 1, LEAVES);
      await expect(tableRow(page, '1')).toContainText('1 dari 2 selesai');
      await expect(stageBox(page, '1')).toHaveAttribute('aria-checked', 'mixed');

      // Sub terakhir: induk ikut selesai.
      dialog = await openStageBox(page, '1.2');
      await expect(dialog).toContainText('Ini sub-pekerjaan terakhir, jadi tahap "Mobilisasi" ikut selesai.');
      await closeDialog(page, dialog);
      await checkLeaf(page, '1.2');
      await expectProgress(page, 5, 2, LEAVES);
      await expect(stageBox(page, '1')).toHaveAttribute('aria-checked', 'true');
      await expect(tableRow(page, '1')).toContainText('Selesai');

      // Tahap tanpa sub tetap bisa dicentang langsung.
      await checkLeaf(page, '3');
      await expectProgress(page, 15, 3, LEAVES);

      // Batal centang: alasan wajib, induk kembali belum selesai.
      dialog = await openStageBox(page, '1.2');
      await expect(dialog).toContainText('Tahap "Mobilisasi" juga kembali belum selesai.');
      await dialog.getByRole('button', { name: 'Ya, batalkan' }).click();
      await expect(visibleDialog(page).getByRole('heading').first()).toBeVisible();
      await expect(page.getByText('Tahap berhasil diperbarui.')).toHaveCount(0);
      await closeDialog(page, visibleDialog(page));
      await uncheckLeaf(page, '1.2', 'Peralatan belum lengkap di lokasi.');
      await expectProgress(page, 12.5, 2, LEAVES);
      await expect(tableRow(page, '1')).toContainText('1 dari 2 selesai');

      await openTab(page, 'Log Monitoring');
      await expect(rowWith(page, 'Peralatan belum lengkap di lokasi.')).toContainText('15% → 12%');

      // Kurva S tersedia setelah planning final.
      await page.goto(project);
      await page.getByRole('link', { name: 'Kurva S' }).click();
      await expect(page).toHaveURL(/\/kurva-s$/);
      await expect(page.getByRole('heading', { name: 'Kurva S — rencana vs realisasi kumulatif' })).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Rincian tahap' })).toBeVisible();
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('invoice mengunci sub-pekerjaan: alert belum dibayar, lunas, dan override ditolak setelah lunas', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');
    const owner = await rolePage(browser, 'superAdmin');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createConstructionProject(ppic, order.url);

      await page.goto(project);
      await openTab(page, 'Tahap');
      for (const number of ['1.1', '1.2', '2.1', '2.2']) {
        await checkLeaf(page, number);
      }
      await expectProgress(page, 10, 4, LEAVES);

      await expectTerm(finance, order.url, 'Termin Awal', 'Siap Ditagih');
      const invoice = await createInvoice(finance, order.url, 'Termin Awal');

      await page.goto(project);
      await openTab(page, 'Tahap');
      // Kolom Tagihan dihapus (a396e55); status kunci tampil di checkbox, kode invoice di dialog.
      await expect(tableRow(page, '1.1').getByRole('checkbox', { name: 'Sudah ditagih, terkunci' })).toBeChecked();
      let dialog = await openStageBox(page, '1.1');
      await expect(dialog.getByRole('heading', { name: 'Sudah ditagih, belum dibayar' })).toBeVisible();
      await expect(dialog).toContainText(invoice.code);
      await expect(dialog.getByRole('link', { name: 'Lihat invoice' })).toHaveAttribute('href', new RegExp(invoice.url.replace(/^https?:\/\/[^/]+/, '') + '$'));
      await closeDialog(page, dialog);
      // Teknis tidak punya izin override.
      await expect(tableRow(page, '1.1').getByRole('button', { name: 'Override' })).toHaveCount(0);

      await payInvoice(finance, invoice);
      await page.goto(project);
      await openTab(page, 'Tahap');
      dialog = await openStageBox(page, '1.1');
      await expect(dialog.getByRole('heading', { name: 'Sudah ditagih dan lunas' })).toBeVisible();
      await closeDialog(page, dialog);

      // Termin sudah lunas: override super admin yang menurunkan progres di bawah ambangnya ditolak (keputusan 6 Des 2026).
      // Override yang berhasil (invoice belum dibayar) diuji di konsultan/alur-project.spec.ts.
      await owner.goto(project);
      await openTab(owner, 'Tahap');
      dialog = await rowAction(owner, '1.1', 'Override');
      await expect(dialog).toContainText('Progres tidak dapat turun di bawah termin yang sudah lunas.');
      await selectOption(owner, 'Status', 'Belum selesai');
      await dialog.getByRole('textbox', { name: 'Alasan' }).fill('Koreksi centang Personel.');
      await submitModal(owner);
      await expect(owner.getByText(/sudah lunas, sehingga progres project tidak boleh turun di bawah/).first()).toBeVisible();
      await owner.goto(project);
      await openTab(owner, 'Tahap');
      await expectProgress(owner, 10, 4, LEAVES);
      await openTab(owner, 'Log Monitoring');
      await expect(rowWith(owner, 'Koreksi centang Personel.')).toHaveCount(0);
    } finally {
      await Promise.all([marketing, ppic, finance, owner].map((role) => role.context().close()));
    }
  });

  test('kendala membekukan centang dengan alert sampai PPIC menyelesaikannya', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createConstructionProject(ppic, order.url);

      await page.goto(project);
      await openTab(page, 'Kendala');
      await page.getByRole('button', { name: 'Catat Kendala' }).click();
      const issueDialog = visibleDialog(page);
      // Pilihan tahap = baris daun dengan nomor tampilan; tahap induk tidak ada.
      await selectField(page, 'Tahap Terkait').click();
      await expect(page.getByRole('option', { name: '1.1 Personel', exact: true })).toBeVisible();
      await expect(page.getByRole('option', { name: '1 Mobilisasi', exact: true })).toHaveCount(0);
      await page.getByRole('option', { name: '3 Galian Tanah', exact: true }).click();
      await issueDialog.getByRole('textbox', { name: 'Uraian Kendala' }).fill('Hujan deras menghentikan galian.');
      await submitModal(page);
      await expect(page.getByText('Project terkendala. Selesaikan kendala untuk melanjutkan.')).toBeVisible();

      await openTab(page, 'Tahap');
      const dialog = await openStageBox(page, '3');
      await expect(dialog.getByRole('heading', { name: 'Project sedang terkendala' })).toBeVisible();
      await expect(dialog).toContainText('Hujan deras menghentikan galian.');
      await dialog.getByRole('link', { name: 'Buka tab Kendala' }).click();
      await expect(page).toHaveURL(/relation=/);
      await expect(page.getByRole('tab', { name: 'Kendala', exact: true })).toHaveAttribute('aria-selected', 'true');
      // Panel relation manager dimuat lazy saat masuk layar.
      await page.locator('[role="tabpanel"]:visible').first().scrollIntoViewIfNeeded();
      await expect(rowWith(page, 'Hujan deras menghentikan galian.')).toBeVisible({ timeout: 15_000 });

      await ppic.goto(project);
      await openTab(ppic, 'Kendala');
      await rowWith(ppic, 'Hujan deras menghentikan galian.').getByRole('button', { name: 'Selesaikan', exact: true }).click();
      await visibleDialog(ppic).getByRole('textbox', { name: 'Catatan Penyelesaian' }).fill('Galian dilanjutkan setelah hujan reda.');
      await submitModal(ppic);
      await openTab(ppic, 'Kendala');
      await expect(rowWith(ppic, 'Hujan deras menghentikan galian.')).toContainText('Terselesaikan');

      await page.goto(project);
      await openTab(page, 'Tahap');
      await checkLeaf(page, '3');
      await expectProgress(page, 10, 1, LEAVES);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('semua sub-pekerjaan dicentang dan termin lunas menutup project dan Sales Order', async ({ page, browser }) => {
    test.setTimeout(480_000);
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createConstructionProject(ppic, order.url);

      await page.goto(project);
      await openTab(page, 'Tahap');
      for (const number of LEAF_NUMBERS) {
        await checkLeaf(page, number);
      }
      await expectProgress(page, 100, LEAVES, LEAVES);
      for (const parent of ['1', '2', '7']) {
        await expect(stageBox(page, parent)).toHaveAttribute('aria-checked', 'true');
      }

      for (const term of ['Termin Awal', 'Pelunasan']) {
        await expectTerm(finance, order.url, term, 'Siap Ditagih');
        await payInvoice(finance, await createInvoice(finance, order.url, term));
      }
      await finance.goto(order.url);
      await expect(infolistEntry(finance, 'Status Order')).toHaveText(/^\s*Selesai\s*$/);
      await page.goto(project);
      await expect(infolistEntry(page, 'Status')).toHaveText(/^\s*Selesai\s*$/);

      // Project selesai: checkbox dibekukan.
      await openTab(page, 'Tahap');
      const dialog = await openStageBox(page, '3');
      await expect(dialog.getByRole('heading', { name: /Sudah ditagih|Project tidak sedang berjalan/ })).toBeVisible();
    } finally {
      await Promise.all([marketing, ppic, finance].map((role) => role.context().close()));
    }
  });
});

