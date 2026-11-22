import { expect, test, type Page } from '@playwright/test';
import { createInvoice, expectTerm } from '../helpers/konsultan-helpers';
import { approvedOrder, createProject, openTab, rolePage } from '../helpers/project-helpers';
import { createDraftQuotation, sendQuotation } from '../helpers/quotation-helpers';

// Kasus negatif akses per role di sepanjang alur Konsultan (izin dari RoleSeeder). Lulus 22 November
// 2026 (run tersendiri dan run penuh). Halaman tanpa izin harus 403; halaman yang boleh dilihat tidak menampilkan tombol di luar peran.

async function expectForbidden(page: Page, url: string): Promise<void> {
  const response = await page.goto(url);
  expect(response?.status(), `${url} harus 403`).toBe(403);
}

async function expectHidden(page: Page, names: string[]): Promise<void> {
  for (const name of names) {
    await expect(page.getByRole('button', { name, exact: true }).or(page.getByRole('link', { name, exact: true })),
      `${name} tidak boleh tampil`).toHaveCount(0);
  }
}

test.describe('Alur Konsultan — akses role', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-marketing'));
  test.describe.configure({ timeout: 240_000 });

  test('setiap role hanya melihat aksi sesuai perannya', async ({ page, browser }) => {
    const ppic = await rolePage(browser, 'ppic');
    const teknis = await rolePage(browser, 'teknis');
    const finance = await rolePage(browser, 'finance');

    try {
      // Data: satu quotation Dikirim, satu SO Berjalan dengan project; invoice (Uang Muka threshold 0) dibuat setelah
      // pemeriksaan project, karena Sunting Struktur Tahap memang tersembunyi untuk semua role begitu ada termin ditagih.
      const sent = await createDraftQuotation(page);
      await sendQuotation(page);
      const order = await approvedOrder(page, { terms: [['Uang Muka', '40', '0'], ['Pelunasan', '60', '100']] });
      const project = await createProject(ppic, order.url);

      // Quotation hanya diproses Marketing. Finance boleh melihat tanpa tombol proses; Marketing sebagai pembanding.
      await page.goto(sent.viewUrl);
      await expect(page.getByRole('button', { name: 'Setujui Penawaran', exact: true })).toBeVisible();
      await finance.goto(sent.viewUrl);
      await expect(finance.getByText('Dikirim', { exact: true }).first()).toBeVisible();
      await expectHidden(finance, ['Setujui Penawaran', 'Revisi', 'Tolak', 'Ubah Detail']);
      await expectForbidden(finance, '/dashboard/quotations/create');
      for (const role of [teknis, ppic]) {
        await expectForbidden(role, '/dashboard/quotations');
        await expectForbidden(role, sent.viewUrl);
      }

      // Sales Order: Buat Project hanya PPIC, Buat Invoice hanya Finance, Tutup SO bukan untuk keempat role ini.
      await page.goto(order.url);
      await expectHidden(page, ['Buat Project', 'Buat Invoice', 'Tutup SO']);
      await finance.goto(order.url);
      await expectHidden(finance, ['Buat Project', 'Tutup SO']);
      await teknis.goto(order.url);
      await expectHidden(teknis, ['Buat Project', 'Buat Invoice', 'Tutup SO']);
      await ppic.goto(order.url);
      await expectHidden(ppic, ['Buat Invoice', 'Tutup SO']);

      // Project: Marketing dan Finance hanya melihat; tidak bisa membuat project, mengubah tahap, atau mencatat kendala.
      for (const role of [page, finance]) {
        await expectForbidden(role, '/dashboard/projects/create');
        await role.goto(project);
        await openTab(role, 'Tahap');
        await expectHidden(role, ['Ubah Status', 'Sunting Struktur Tahap', 'Atur Urutan Tahap', 'Override']);
        await openTab(role, 'Kendala');
        await expectHidden(role, ['Catat Kendala']);
      }
      // Pembanding: Teknis melihat Catat Kendala.
      await teknis.goto(project);
      await openTab(teknis, 'Kendala');
      await expect(teknis.getByRole('button', { name: 'Catat Kendala' })).toBeVisible();
      // Teknis: ubah status dan catat kendala boleh, struktur tahap dan buat project tidak.
      await expectForbidden(teknis, '/dashboard/projects/create');
      await teknis.goto(project);
      await openTab(teknis, 'Tahap');
      await expect(teknis.getByRole('button', { name: 'Ubah Status' }).first()).toBeVisible();
      await expectHidden(teknis, ['Sunting Struktur Tahap', 'Atur Urutan Tahap', 'Override']);
      // Pembanding: PPIC melihat Sunting Struktur Tahap pada project yang sama (belum ada termin ditagih).
      await ppic.goto(project);
      await openTab(ppic, 'Tahap');
      await expect(ppic.getByRole('button', { name: 'Sunting Struktur Tahap' })).toBeVisible();

      await expectTerm(finance, order.url, 'Uang Muka', 'Siap Ditagih');
      const invoice = await createInvoice(finance, order.url, 'Uang Muka');

      // Invoice dan pembayaran hanya Finance.
      for (const role of [page, teknis, ppic]) {
        await expectForbidden(role, invoice.url);
        await expectForbidden(role, '/dashboard/invoices');
        await expectForbidden(role, '/dashboard/payments');
        await expectForbidden(role, '/dashboard/payments/create');
      }
      await finance.goto(invoice.url);
      await expect(finance.getByText('Belum Dibayar', { exact: true }).first()).toBeVisible();
    } finally {
      await Promise.all([ppic, teknis, finance].map((role) => role.context().close()));
    }
  });
});
