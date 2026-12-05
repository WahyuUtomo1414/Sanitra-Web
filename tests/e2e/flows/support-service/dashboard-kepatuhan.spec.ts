import { expect, test } from '@playwright/test';
import { rolePage } from '../helpers/project-helpers';

// Widget Kepatuhan LKH (SRS 3.8 Pantau Kepatuhan Jadwal, 3.13 dashboard Teknis): tampil untuk Teknis dan Supervisor,
// tidak untuk role lain. Isi hitungan diperiksa terhadap data simulasi setahun (review 5 Desember 2026).

test.describe('Support Service — dashboard kepatuhan LKH', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));

  test('Teknis dan Supervisor melihat widget, Marketing dan Finance tidak', async ({ page, browser }) => {
    const heading = 'Kepatuhan LKH Support Service';
    await page.goto('/dashboard');
    await expect(page.getByRole('heading', { name: heading })).toBeVisible();
    await expect(page.getByRole('columnheader', { name: 'Hari tanpa LKH' })).toBeVisible();

    for (const [role, visible] of [['supervisor', true], ['marketing', false], ['finance', false]] as const) {
      const other = await rolePage(browser, role);
      try {
        await other.goto('/dashboard');
        await expect(other.getByRole('heading', { name: 'Dashboard' }).first()).toBeVisible();
        await expect(other.getByRole('heading', { name: heading }), role).toHaveCount(visible ? 1 : 0);
      } finally {
        await other.context().close();
      }
    }
  });
});
