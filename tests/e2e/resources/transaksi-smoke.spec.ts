import { expect, test, type Page } from '@playwright/test';
import { selectOption } from './master-resource';
import { createInvoice, expectTerm, recordPayment } from '../flows/helpers/konsultan-helpers';
import { approvedOrder, createProject, rolePage } from '../flows/helpers/project-helpers';
import { createDraftQuotation, submitCreate } from '../flows/helpers/quotation-helpers';
import { EMPLOYEES } from '../fixtures/master-data';

// Smoke halaman daftar resource transaksi: akses per role, pencarian, filter status, dan Unduh Excel.
// Aksi dan guard di dalam alur sudah diuji spec flows/*; spec ini hanya halaman daftar. Ditulis 22 November 2026.

type RoleName = 'superAdmin' | 'marketing' | 'finance' | 'teknis' | 'ppic';

type ListPage = {
  slug: string;
  heading: string;
  exportPrefix: string;
  /** Role yang boleh membuka daftar (izin ViewAny di RoleSeeder); role lain harus 403. */
  allowed: RoleName[];
};

const LISTS: ListPage[] = [
  { slug: 'quotations', heading: 'Quotation', exportPrefix: 'quotations', allowed: ['superAdmin', 'marketing', 'finance'] },
  { slug: 'sales-orders', heading: 'Sales Order', exportPrefix: 'sales-orders', allowed: ['superAdmin', 'marketing', 'finance', 'teknis', 'ppic'] },
  { slug: 'invoices', heading: 'Invoice', exportPrefix: 'invoices', allowed: ['superAdmin', 'finance'] },
  { slug: 'payments', heading: 'Pembayaran', exportPrefix: 'payments', allowed: ['superAdmin', 'finance'] },
  { slug: 'projects', heading: 'Project', exportPrefix: 'projects', allowed: ['superAdmin', 'marketing', 'finance', 'teknis', 'ppic'] },
  { slug: 'basts', heading: 'BAST', exportPrefix: 'basts', allowed: ['superAdmin', 'marketing', 'finance', 'teknis', 'ppic'] },
];

const ROLE_NAMES: RoleName[] = ['superAdmin', 'marketing', 'finance', 'teknis', 'ppic'];

function list(slug: string): ListPage {
  const found = LISTS.find((item) => item.slug === slug);
  if (found === undefined) {
    throw new Error(`Daftar ${slug} tidak dikenal.`);
  }
  return found;
}

/** Nomor dokumen dari judul halaman View ("Lihat QUO/26/11/0001"). */
async function viewCode(page: Page): Promise<string> {
  const heading = await page.getByRole('heading', { level: 1 }).innerText();
  return heading.replace(/^Lihat\s+/, '').trim();
}

async function search(page: Page, slug: string, value: string): Promise<void> {
  await page.goto(`/dashboard/${slug}`);
  await page.getByRole('searchbox', { name: 'Cari' }).fill(value);
  await page.waitForLoadState('networkidle');
}

function rowWithCode(page: Page, code: string) {
  return page.getByRole('row').filter({ has: page.getByRole('cell', { name: code, exact: true }) });
}

/**
 * Buka panel filter tabel (bila belum terbuka), pilih nilai Status, lalu "Terapkan filter".
 * Field Status di panel filter adalah <select> native dengan id tableFiltersForm.status_id.value.
 */
async function filterStatus(page: Page, status: string): Promise<void> {
  const select = page.locator('select[id="tableFiltersForm.status_id.value"]');
  // Tombol Filter bersifat toggle dan panelnya dimuat Alpine; klik di awal muat halaman kadang tidak membuka panel.
  // Tunggu jaringan tenang, lalu coba buka sampai dua kali.
  await page.waitForLoadState('networkidle');
  for (let attempt = 0; attempt < 2 && !(await select.isVisible()); attempt++) {
    await page.getByRole('button', { name: 'Filter', exact: true }).click();
    await select.waitFor({ state: 'visible', timeout: 5_000 }).catch(() => undefined);
  }
  await expect(select).toBeVisible();
  await select.selectOption({ label: status });
  await page.getByRole('button', { name: 'Terapkan filter', exact: true }).click();
  await page.waitForLoadState('networkidle');
}

test.describe('Daftar transaksi — smoke', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));
  test.describe.configure({ timeout: 300_000 });

  test('akses halaman daftar mengikuti izin role', async ({ page, browser }) => {
    const pages: Record<RoleName, Page> = {
      superAdmin: page,
      marketing: await rolePage(browser, 'marketing'),
      finance: await rolePage(browser, 'finance'),
      teknis: await rolePage(browser, 'teknis'),
      ppic: await rolePage(browser, 'ppic'),
    };

    try {
      for (const item of LISTS) {
        for (const role of ROLE_NAMES) {
          const response = await pages[role].goto(`/dashboard/${item.slug}`);
          if (item.allowed.includes(role)) {
            expect(response?.status(), `${role} membuka ${item.slug}`).toBe(200);
            await expect(pages[role].getByRole('heading', { name: item.heading, exact: true }), `${role} ${item.slug}`).toBeVisible();
            await expect(pages[role].getByRole('searchbox', { name: 'Cari' })).toBeVisible();
          } else {
            expect(response?.status(), `${role} tidak boleh membuka ${item.slug}`).toBe(403);
          }
        }
      }
    } finally {
      await Promise.all(ROLE_NAMES.filter((role) => role !== 'superAdmin').map((role) => pages[role].context().close()));
    }
  });

  test('pencarian, filter status, dan Unduh Excel di setiap daftar', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');
    const teknis = await rolePage(browser, 'teknis');

    try {
      // Satu rangkaian data: quotation Draft, quotation Disetujui → SO → project → invoice → pembayaran → BAST.
      const draft = await createDraftQuotation(marketing);
      const order = await approvedOrder(marketing, { terms: [['Uang Muka', '40', '0'], ['Pelunasan', '60', '100']] });
      const project = await createProject(ppic, order.url);
      const projectCode = await viewCode(ppic);
      await expectTerm(finance, order.url, 'Uang Muka', 'Siap Ditagih');
      const invoice = await createInvoice(finance, order.url, 'Uang Muka');
      await recordPayment(finance, invoice);
      // Halaman View pembayaran berjudul "Pembayaran", jadi nomornya diambil dari isi halaman (format PAY/yy/mm/nnnn).
      const paymentCode = (await finance.getByText(/PAY\/\d{2}\/\d{2}\/\d{4,}/).first().innerText()).match(/PAY\/\d{2}\/\d{2}\/\d{4,}/)?.[0] ?? '';
      expect(paymentCode).toMatch(/^PAY\//);

      await teknis.goto(project);
      await teknis.getByRole('link', { name: 'Buat BAST' }).click();
      await selectOption(teknis, 'Tahap Pekerjaan', 'Public Hearing');
      await selectOption(teknis, 'Template BAST', 'BAST Pekerjaan Konsultan');
      await teknis.getByRole('textbox', { name: 'Laporan Pekerjaan' }).fill('Smoke daftar BAST.');
      await selectOption(teknis, 'Pihak yang Menyerahkan', EMPLOYEES.teknisKonsultan);
      await teknis.getByRole('textbox', { name: 'Nama Penerima' }).fill('Rina Wibawa');
      await submitCreate(teknis);
      // BAST baru langsung membuka halaman Ubah untuk mengisi butir.
      await expect(teknis).toHaveURL(/\/basts\/\d+\/edit$/);
      await teknis.goto(teknis.url().replace(/\/edit$/, ''));
      const bastCode = await viewCode(teknis);

      const codes: Record<string, string> = {
        quotations: draft.code,
        'sales-orders': order.code,
        invoices: invoice.code,
        payments: paymentCode,
        projects: projectCode,
        basts: bastCode,
      };

      // Pencarian: nomor dokumen menghasilkan tepat satu baris; teks acak tidak menghasilkan baris itu.
      for (const [slug, code] of Object.entries(codes)) {
        await search(page, slug, code);
        await expect(rowWithCode(page, code), `${slug} mencari ${code}`).toHaveCount(1);
        await search(page, slug, 'TIDAK-ADA-' + Date.now());
        await expect(rowWithCode(page, code), `${slug} pencarian acak`).toHaveCount(0);
      }

      // Filter status: quotation Draft tampil di filter Draft dan hilang di filter Disetujui.
      await search(page, 'quotations', draft.code);
      await filterStatus(page, 'Draft');
      await expect(rowWithCode(page, draft.code)).toHaveCount(1);
      await search(page, 'quotations', draft.code);
      await filterStatus(page, 'Disetujui');
      await expect(rowWithCode(page, draft.code)).toHaveCount(0);

      // Filter status invoice: Belum Dibayar tampil, Lunas tidak.
      await search(page, 'invoices', invoice.code);
      await filterStatus(page, 'Belum Dibayar');
      await expect(rowWithCode(page, invoice.code)).toHaveCount(1);
      await search(page, 'invoices', invoice.code);
      await filterStatus(page, 'Lunas');
      await expect(rowWithCode(page, invoice.code)).toHaveCount(0);

      // Unduh Excel di setiap daftar menghasilkan file .xlsx.
      for (const item of LISTS) {
        await page.goto(`/dashboard/${item.slug}`);
        const download = page.waitForEvent('download');
        await page.getByRole('button', { name: 'Unduh Excel' }).click();
        expect((await download).suggestedFilename(), `${item.slug} Unduh Excel`).toMatch(new RegExp(`^${list(item.slug).exportPrefix}-\\d{8}\\.xlsx$`));
      }
    } finally {
      await Promise.all([marketing, ppic, finance, teknis].map((role) => role.context().close()));
    }
  });
});
