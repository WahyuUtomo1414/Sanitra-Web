import { expect, test } from '@playwright/test';
import { registerMasterResourceTests, selectOption } from './master-resource';

registerMasterResourceTests({
  slug: 'employees',
  label: 'Karyawan',
  nameField: 'Nama',
  access: { 'super-admin': 'write' },
  codeIsAutomatic: true,
  fillCreate: async (page, name) => {
    await page.getByRole('textbox', { name: /^Nama\*?$/ }).fill(name);
    await selectOption(page, 'Jabatan', 'Teknis');
    await page.getByRole('textbox', { name: 'Email' }).fill(`e2e-${Date.now()}@example.test`);
    await page.getByRole('textbox', { name: 'Telepon' }).fill('081234567890');
    await selectOption(page, 'Perusahaan', 'Sanitra Sapta Utama');
  },
});

test('super admin mengunggah dokumen karyawan, lalu melihat dan mengunduhnya', async ({ page }, testInfo) => {
  test.skip(testInfo.project.name !== 'chromium-super-admin', 'Dokumen karyawan dikelola Super Admin');
  test.setTimeout(90_000);

  const name = `E2E Dokumen Karyawan ${Date.now()}`;
  await page.goto('/dashboard/employees/create');
  await page.getByRole('textbox', { name: /^Nama\*?$/ }).fill(name);
  await selectOption(page, 'Jabatan', 'Teknis');
  await page.getByRole('textbox', { name: 'Email' }).fill(`e2e-${Date.now()}@example.test`);
  await page.getByRole('textbox', { name: 'Telepon' }).fill('081234567890');
  await selectOption(page, 'Perusahaan', 'Sanitra Sapta Utama');
  await page.getByRole('button', { name: 'Buat', exact: true }).click();
  await expect(page).toHaveURL(/\/employees\/\d+(\/edit)?$/);
  const employeeUrl = page.url().replace(/\/edit$/, '');

  await page.goto(employeeUrl + '/edit');
  // Relation manager dimuat lazy saat terlihat; gulir ke bawah form supaya mulai dimuat.
  await page.waitForLoadState('networkidle');
  await page.mouse.wheel(0, 5000);
  await page.getByRole('button', { name: 'Tambah Dokumen' }).click();
  const dialog = page.getByRole('dialog').filter({ hasText: 'Nama Dokumen' });
  await dialog.getByRole('textbox', { name: 'Nama Dokumen' }).fill('Sertifikat K3');
  await dialog.locator('input[type="file"]').setInputFiles({
    name: 'sertifikat-k3.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF'),
  });
  // Unggahan Livewire berjalan async; tunggu selesai sebelum menyimpan.
  await expect(dialog.getByText('Pengunggahan selesai').first()).toBeVisible();
  await dialog.getByRole('button', { name: 'Buat', exact: true }).click();

  const row = page.getByRole('row', { name: /Sertifikat K3/ });
  await expect(row).toBeVisible();

  // PDF dibuka lewat URL sementara, bukan path publik.
  const pdfUrl = await row.getByRole('link', { name: 'Lihat PDF' }).getAttribute('href');
  expect(pdfUrl).toContain('signature=');
  const pdf = await page.request.get(pdfUrl!);
  expect(pdf.status()).toBe(200);
  expect(pdf.headers()['content-type']).toContain('application/pdf');

  const downloadPromise = page.waitForEvent('download');
  await row.getByRole('button', { name: 'Unduh' }).click();
  expect((await downloadPromise).suggestedFilename()).toMatch(/\.pdf$/);
});
