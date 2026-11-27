import { expect, test } from '@playwright/test';
import { registerMasterResourceTests, selectOption } from './master-resource';

// Master Daftar Pekerjaan IPAL (Support Service). Ditulis 24 November 2026.

registerMasterResourceTests({
  slug: 'service-checklists',
  label: 'Daftar Pekerjaan IPAL',
  nameField: 'Nama Grup',
  access: { 'super-admin': 'write', teknis: 'read' },
  fillCreate: async (page, name) => {
    await selectOption(page, 'Bagian', 'B. Pemeliharaan Peralatan');
    await page.getByRole('textbox', { name: /^Nama Grup\*?$/ }).fill(name);
    await page.getByRole('spinbutton', { name: /^Urutan dalam Bagian\*?$/ }).fill('9');
    await page.getByRole('textbox', { name: /^Nama Pekerjaan\*?$/ }).fill('Pemeriksaan tambahan');
  },
});

test.describe('Daftar Pekerjaan IPAL — data awal', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));

  test('9 grup dari template Lembar Kerja Harian', async ({ page }) => {
    await page.goto('/dashboard/service-checklists');
    for (const group of ['Bak Influent', 'Bak Equalisasi', 'Bak Aerasi', 'Bak Sedimentasi', 'Bak Effluent', 'Blower', 'Pompa', 'Panel', 'Analisa Lab (Outlet IPAL)']) {
      await expect(page.getByRole('row').filter({ has: page.getByRole('cell', { name: group, exact: true }) })).toHaveCount(1);
    }
  });
});
