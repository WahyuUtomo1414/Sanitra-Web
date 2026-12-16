import { expect, test } from '@playwright/test';
import { createInvoice, expectTerm, infolistEntry } from '../helpers/konsultan-helpers';
import { createProject, rolePage } from '../helpers/project-helpers';
import { itemName, unitName } from '../helpers/quotation-helpers';
import { createRealQuotation, expectTotals, rupiah, sendAndApprove } from '../real-case/real-case-helpers';
import { PROJECT_TYPES } from '../../fixtures/master-data';

// PPN Include: harga item sudah termasuk PPN 11% (SANITRA_VAT_RATE di start-server.sh). PPN = total × 11/111, Grand
// Total = jumlah harga item (tidak ditambah PPN). Invoice termin membawa PPN sebanding nilai termin.
// Total 2 × Rp 1.110.000 = Rp 2.220.000 → PPN Rp 220.000; Uang Muka 40% = Rp 888.000 → PPN Rp 88.000, DPP Rp 800.000.
test.describe('PPN Include', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-marketing'));
  test.describe.configure({ timeout: 180_000 });

  test('quotation, Sales Order, dan invoice termin menghitung PPN dari dalam harga', async ({ page, browser }) => {
    const ppic = await rolePage(browser, 'ppic');
    const finance = await rolePage(browser, 'finance');

    try {
      const quotation = await createRealQuotation(page, {
        client: `Klien E2E PPN Include ${Date.now()}`,
        projectType: PROJECT_TYPES.konsultan,
        items: [{ name: itemName, unit: unitName, qty: 2, price: 1_110_000 }],
        terms: [
          { name: 'Uang Muka', percentage: '40', threshold: '0' },
          { name: 'Pelunasan', percentage: '60', threshold: '100' },
        ],
        vat: 'PPN Include',
      });

      await page.goto(quotation.viewUrl);
      await expect(page.getByText('PPN Include', { exact: true }).first()).toBeVisible();
      await expectTotals(page, { subtotal: 2_220_000, vat: 220_000, total: 2_220_000 });

      const orderUrl = await sendAndApprove(page, quotation);
      await expectTotals(page, { subtotal: 2_220_000, vat: 220_000, total: 2_220_000 });

      await createProject(ppic, orderUrl);
      await expectTerm(finance, orderUrl, 'Uang Muka', 'Siap Ditagih');
      await expectTerm(finance, orderUrl, 'Uang Muka', rupiah(888_000));

      const invoice = await createInvoice(finance, orderUrl, 'Uang Muka');
      await finance.goto(invoice.url);
      await expect(infolistEntry(finance, 'Jenis PPN')).toHaveText('PPN Include');
      await expect(infolistEntry(finance, 'Subtotal')).toHaveText(rupiah(800_000));
      await expect(infolistEntry(finance, 'PPN')).toHaveText(rupiah(88_000));
      await expect(infolistEntry(finance, 'Total Invoice')).toHaveText(rupiah(888_000));
    } finally {
      await Promise.all([ppic, finance].map((role) => role.context().close()));
    }
  });
});
