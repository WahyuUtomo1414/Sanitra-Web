import { expect, request, test } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import { createInvoice } from '../helpers/konsultan-helpers';
import { E2E_BASE_URL, approvedOrder, createProject, rolePage } from '../helpers/project-helpers';
import { submitCreate } from '../helpers/quotation-helpers';

// Bukti pembayaran disimpan di disk privat: tampil untuk Finance, tidak bisa dibuka tanpa tautan sementara.

const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lXcAAAAASUVORK5CYII=', 'base64');
const PDF = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n');

test.describe('Bukti pembayaran', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-marketing'));
  test.describe.configure({ timeout: 180_000 });

  for (const proof of [
    { name: 'bukti.png', mimeType: 'image/png', buffer: PNG },
    { name: 'bukti.pdf', mimeType: 'application/pdf', buffer: PDF },
  ]) {
    test(`${proof.name} tampil untuk Finance dan tertutup tanpa tautan sementara`, async ({ browser, page }) => {
      const ppic = await rolePage(browser, 'ppic');
      const finance = await rolePage(browser, 'finance');
      const guest = await request.newContext({ baseURL: E2E_BASE_URL, storageState: { cookies: [], origins: [] } });

      try {
        const order = await approvedOrder(page, { terms: [['Uang Muka', '40', '0'], ['Pelunasan', '60', '100']] });
        await createProject(ppic, order.url);
        const invoice = await createInvoice(finance, order.url, 'Uang Muka');

        await finance.goto('/dashboard/payments/create');
        await selectOption(finance, 'Invoice', invoice.code);
        await selectOption(finance, 'Metode Pembayaran', 'Transfer');
        await finance.locator('input[type="file"]').setInputFiles(proof);
        await expect(finance.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
        await submitCreate(finance);
        await expect(finance).toHaveURL(/\/payments\/\d+$/);

        const url = proof.mimeType === 'application/pdf'
          ? await finance.getByRole('link', { name: 'Buka bukti pembayaran' }).getAttribute('href')
          : await finance.locator('img[src*="/berkas?"]').getAttribute('src');
        const signed = new URL(url ?? '', E2E_BASE_URL);
        expect(signed.searchParams.has('signature')).toBe(true);
        // CDN hosting mengubah alamat berakhiran .png/.jpg, jadi nama file harus di query, bukan di path.
        expect(signed.pathname).toBe('/berkas');
        const opened = await finance.request.get(signed.href);
        expect(opened.status()).toBe(200);
        expect((await opened.body()).equals(proof.buffer)).toBe(true);

        // Alamat file tanpa tanda tangan, atau dengan masa berlaku yang diubah, ditolak.
        const path = signed.searchParams.get('path') ?? '';
        expect((await guest.get('/berkas', { params: { path } })).status()).toBe(403);
        expect((await guest.get('/storage/' + path)).status()).toBe(403);
        signed.searchParams.set('expires', '4102444800');
        expect((await guest.get(signed.href)).status()).toBe(403);
      } finally {
        await guest.dispose();
        await Promise.all([ppic, finance].map((role) => role.context().close()));
      }
    });
  }
});
