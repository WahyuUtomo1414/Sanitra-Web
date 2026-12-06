import { expect, test, type Page, type TestInfo } from '@playwright/test';
import { openTab, rolePage } from '../helpers/project-helpers';
import { SEEDED_CLOSABLE_LOCATION, openContractByLocation, startLkh } from '../helpers/service-helpers';

// UI/UX Support Service di layar kecil sampai sedang: tanpa geser horizontal halaman, tombol LKH cukup besar untuk
// disentuh, dan screenshot tiap halaman dilampirkan ke laporan untuk ditinjau. Ditulis 5 Desember 2026.

const VIEWPORTS = [
  { name: 'hp', width: 375, height: 812 },
  { name: 'tablet', width: 768, height: 1024 },
  { name: 'laptop-kecil', width: 1024, height: 768 },
];

/** Minimal tinggi target sentuh di halaman LKH (operator memakai HP di lapangan). */
const MIN_TAP = 40;

async function expectNoHorizontalScroll(page: Page): Promise<void> {
  await page.waitForLoadState('networkidle');
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  expect(overflow, 'halaman tidak boleh bisa digeser ke samping').toBeLessThanOrEqual(1);
}

/** Tombol Lihat baris pertama tabel harus utuh di dalam layar, tidak terdorong ke kanan. */
async function expectFirstRowActionVisible(page: Page, width: number): Promise<void> {
  const box = await page.locator('tr.fi-ta-row').first().getByRole('link', { name: 'Lihat', exact: true }).boundingBox();
  expect(box, 'tombol Lihat harus terlihat').not.toBeNull();
  // Lebar tiap sel baris pertama, agar kolom yang terlalu lebar langsung terbaca di pesan gagal.
  const cells = await page.locator('tr.fi-ta-row').first().locator('td').evaluateAll((tds) => tds
    .map((td) => `${Math.round(td.getBoundingClientRect().width)}px "${(td.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 40)}"`).join(' | '));
  expect(box!.x + box!.width, `tombol Lihat harus di dalam layar; sel: ${cells}`).toBeLessThanOrEqual(width);
}

async function snapshot(page: Page, testInfo: TestInfo, name: string): Promise<void> {
  const path = testInfo.outputPath(`${name}.png`);
  await page.screenshot({ path, fullPage: true });
  await testInfo.attach(name, { path, contentType: 'image/png' });
}

/** Tombol yang terlihat di area LKH dengan tinggi di bawah batas sentuh. */
async function smallTapTargets(page: Page): Promise<string[]> {
  return page.locator('.lkh button:visible, .lkh select:visible, .lkh input:visible').evaluateAll((elements, min) => elements
    .filter((element) => element.getBoundingClientRect().height < (min as number))
    .map((element) => `${element.tagName.toLowerCase()} "${(element.textContent || element.getAttribute('title') || element.id).trim().slice(0, 30)}" ${Math.round(element.getBoundingClientRect().height)}px`), MIN_TAP);
}

test.describe('Support Service — tampilan layar kecil dan sedang', () => {
  test.beforeEach(({}, info) => test.skip(!/^(chromium|webkit)-super-admin$/.test(info.project.name)));
  test.describe.configure({ timeout: 300_000 });

  for (const viewport of VIEWPORTS) {
    test(`halaman Support Service nyaman di ${viewport.name} (${viewport.width}px)`, async ({ browser }, testInfo) => {
      const operator = await rolePage(browser, 'operator');
      const supervisor = await rolePage(browser, 'supervisor');
      const teknis = await rolePage(browser, 'teknisSupportService');
      await Promise.all([operator, supervisor, teknis].map((page) => page.setViewportSize(viewport)));

      try {
        // Operator: layar awal Isi LKH dan lembar kerja.
        await operator.goto('/dashboard/lkh');
        await expectNoHorizontalScroll(operator);
        expect(await smallTapTargets(operator)).toEqual([]);
        await snapshot(operator, testInfo, `${viewport.name}-lkh-awal`);

        await startLkh(operator, SEEDED_CLOSABLE_LOCATION);
        await expect(operator.locator('.lkh-row').first()).toBeVisible();
        await expectNoHorizontalScroll(operator);
        expect(await smallTapTargets(operator)).toEqual([]);
        await snapshot(operator, testInfo, `${viewport.name}-lkh-lembar`);

        await operator.goto('/dashboard/service-daily-reports');
        await expectNoHorizontalScroll(operator);
        await snapshot(operator, testInfo, `${viewport.name}-lkh-riwayat-operator`);

        // Supervisor: daftar dan detail LKH.
        await supervisor.goto('/dashboard/service-daily-reports');
        await expectNoHorizontalScroll(supervisor);
        await expectFirstRowActionVisible(supervisor, viewport.width);
        await snapshot(supervisor, testInfo, `${viewport.name}-lkh-daftar-supervisor`);
        await supervisor.locator('tr.fi-ta-row').first().getByRole('link', { name: 'Lihat', exact: true }).click();
        await expect(supervisor).toHaveURL(/\/service-daily-reports\/\d+$/);
        await expectNoHorizontalScroll(supervisor);
        await snapshot(supervisor, testInfo, `${viewport.name}-lkh-detail-supervisor`);

        // Teknis: daftar kontrak, detail kontrak, dan tab Periode Layanan.
        await teknis.goto('/dashboard/service-contracts');
        await expectNoHorizontalScroll(teknis);
        await expectFirstRowActionVisible(teknis, viewport.width);
        await snapshot(teknis, testInfo, `${viewport.name}-kontrak-daftar`);
        await openContractByLocation(teknis, SEEDED_CLOSABLE_LOCATION);
        await openTab(teknis, 'Periode Layanan');
        await expectNoHorizontalScroll(teknis);
        await snapshot(teknis, testInfo, `${viewport.name}-kontrak-periode`);
      } finally {
        await Promise.all([operator, supervisor, teknis].map((page) => page.context().close()));
      }
    });
  }
});
