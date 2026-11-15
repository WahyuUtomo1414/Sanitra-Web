import { expect, test } from '@playwright/test';

test('Daftar BAST tersedia untuk empat role dan tombol Buat sesuai izin', async ({ page }, info) => {
  await page.goto('/dashboard/basts');
  await expect(page.getByRole('heading', { name: 'BAST', exact: true })).toBeVisible();

  const create = page.getByRole('link', { name: 'Buat BAST', exact: true });
  if (['chromium-super-admin', 'chromium-teknis'].includes(info.project.name)) {
    await expect(create).toBeVisible();
  } else {
    await expect(create).toHaveCount(0);
    const denied = await page.goto('/dashboard/basts/create');
    expect(denied?.status()).toBe(403);
  }
});
