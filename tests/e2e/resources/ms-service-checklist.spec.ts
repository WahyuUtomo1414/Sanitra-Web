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

test.describe('Daftar Pekerjaan IPAL — tampilan LKH', () => {
  test.beforeEach(({}, info) => test.skip(!['chromium-super-admin', 'chromium-teknis'].includes(info.project.name)));

  test('tombol Lihat Tampilan LKH membuka lembar seperti Excel, hanya baca', async ({ page }) => {
    await page.goto('/dashboard/service-checklists');
    await page.getByRole('link', { name: 'Lihat Tampilan LKH' }).click();
    await expect(page).toHaveURL(/\/service-checklists\/tampilan-lkh$/);

    await expect(page.getByText('LEMBAR KERJA HARIAN', { exact: true })).toBeVisible();
    for (const header of ['No.', 'Pekerjaan', 'Kondisi', 'Status', 'Keterangan', 'N', 'K', 'R', 'S', 'B']) {
      await expect(page.getByRole('columnheader', { name: header, exact: true })).toBeVisible();
    }
    for (const section of ['Pemeliharaan Bak', 'Pemeliharaan Peralatan', 'Lain-lain']) {
      await expect(page.getByRole('cell', { name: section, exact: true })).toBeVisible();
    }
    await expect(page.getByRole('cell', { name: 'Bak Influent', exact: true })).toBeVisible();
    await expect(page.getByRole('cell', { name: 'a. Pembersihan Grease Trap', exact: true })).toBeVisible();
    // Analisa Lab satu baris: tidak muncul dua kali (judul bagian + baris grup).
    await expect(page.getByRole('cell', { name: 'Analisa Lab (Outlet IPAL)', exact: true })).toHaveCount(1);
    await expect(page.getByText('Dikerjakan oleh,')).toBeVisible();
    await expect(page.getByRole('textbox')).toHaveCount(0);
  });
});
