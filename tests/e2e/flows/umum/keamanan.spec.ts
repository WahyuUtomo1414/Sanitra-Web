import { expect, test, type Page } from '@playwright/test';
import { ROLES, type RoleKey } from '../../fixtures/roles';
import { E2E_BASE_URL, rolePage } from '../helpers/project-helpers';
import { EMPLOYEES } from '../../fixtures/master-data';

// Uji keamanan akses (review 5 Desember 2026): menu dan URL langsung harus konsisten untuk setiap role, halaman
// tanpa login dialihkan ke login, file privat tidak bisa dibuka tanpa tanda tangan URL, header keamanan terpasang,
// dan file berbahaya yang menyamar sebagai gambar ditolak.

const OTHER_ROLES = (Object.keys(ROLES) as RoleKey[]).filter((role) => role !== 'superAdmin');

/** Semua link menu sidebar (path saja), termasuk yang ada di grup yang sedang tertutup. */
async function menuPaths(page: Page): Promise<string[]> {
  await page.goto('/dashboard');
  const hrefs = await page.locator('.fi-sidebar a[href]').evaluateAll((links) => links.map((link) => (link as HTMLAnchorElement).href));

  return [...new Set(hrefs.map((href) => new URL(href).pathname).filter((path) => path.startsWith('/dashboard/')))].sort();
}

test.describe('Keamanan akses', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));
  test.describe.configure({ timeout: 600_000 });

  test('menu dan URL langsung konsisten: halaman di luar menu role ditolak 403, tombol Buat tersembunyi berarti URL buat ditolak', async ({ page, browser }) => {
    const allPaths = await menuPaths(page);
    expect(allPaths.length).toBeGreaterThan(10);
    const problems: string[] = [];

    for (const role of OTHER_ROLES) {
      const other = await rolePage(browser, role);
      try {
        const ownPaths = await menuPaths(other);
        for (const path of allPaths) {
          const status = (await other.goto(path))?.status();
          const inMenu = ownPaths.includes(path);
          if (inMenu && status !== 200) {
            problems.push(`${role}: ${path} ada di menu tetapi status ${status}`);
          }
          // Profil Saya milik pengguna lain: record di luar query role itu → 404 (tidak bocor), juga diterima.
          const ownRecordOnly = path.startsWith('/dashboard/profile/');
          if (!inMenu && status !== 403 && !(ownRecordOnly && status === 404)) {
            problems.push(`${role}: ${path} tidak ada di menu tetapi status ${status} (harus 403)`);
          }
          if (!inMenu || status !== 200) {
            continue;
          }

          // Tombol Buat di halaman daftar dan URL /create harus sejalan.
          const createVisible = await other.locator('.fi-header').getByRole('link', { name: /^Buat\b|^Tambah\b|^New\b/ }).count() > 0;
          const createStatus = (await other.goto(`${path}/create`))?.status();
          if (createStatus === 404) {
            continue;
          }
          if (!createVisible && createStatus !== 403) {
            problems.push(`${role}: ${path}/create status ${createStatus} padahal tombol Buat tidak tampil`);
          }
          if (createVisible && createStatus !== 200) {
            problems.push(`${role}: ${path}/create status ${createStatus} padahal tombol Buat tampil`);
          }
        }
      } finally {
        await other.context().close();
      }
    }

    expect(problems, problems.join('\n')).toEqual([]);
  });

  test('tanpa login: dashboard dan template dialihkan ke login, file privat tanpa tanda tangan ditolak', async ({ browser }) => {
    const guest = await browser.newPage({ baseURL: E2E_BASE_URL, storageState: { cookies: [], origins: [] } });
    try {
      for (const path of ['/dashboard', '/dashboard/sales-orders', '/dashboard/users', '/import/template/client']) {
        await guest.goto(path);
        await expect(guest, `${path} tanpa login`).toHaveURL(/\/dashboard\/login$/);
      }
      // Header keamanan (SecurityHeaders): tidak bisa di-iframe situs lain, tanpa tebak tipe file, versi PHP tidak diumumkan.
      const headers = (await guest.request.get('/dashboard/login')).headers();
      expect(headers['x-frame-options']).toBe('SAMEORIGIN');
      expect(headers['x-content-type-options']).toBe('nosniff');
      expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin');
      expect(headers['x-powered-by']).toBeUndefined();

      // Disk local (storage/app/private) hanya bisa dibuka dengan temporaryUrl bertanda tangan.
      for (const path of ['/storage/documents/bast/1/x.pdf', '/storage/documents/client/1/x.pdf', '/storage/tmp/planning-import/x.xlsx']) {
        const status = (await guest.request.get(path)).status();
        expect([403, 404], `${path} tanpa tanda tangan: ${status}`).toContain(status);
      }
    } finally {
      await guest.close();
    }
  });

  test('upload berbahaya: skrip PHP yang menyamar sebagai gambar ditolak dan tidak tersimpan', async ({ page }) => {
    test.setTimeout(120_000);
    await page.goto('/dashboard');
    await page.locator('.fi-sidebar a[href*="/dashboard/profile/"]').first().click();
    await page.getByRole('link', { name: /^Ubah$|^Edit$/ }).first().click();
    await expect(page).toHaveURL(/\/profile\/\d+\/edit$/);

    await page.locator('input[type="file"]').setInputFiles({ name: 'avatar.png', mimeType: 'image/png', buffer: Buffer.from('<?php echo "pwned"; ?>') });
    await page.waitForTimeout(3_000);
    const state = await page.locator('.filepond--item').getAttribute('data-filepond-item-state');
    if (state === 'processing-complete') {
      await page.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(page.getByText('Avatar harus berformat gambar (JPG, PNG, atau WebP).')).toBeVisible();
      await expect(page).toHaveURL(/\/edit$/);
    } else {
      expect(state, 'upload harus gagal di server').toMatch(/error|invalid/);
    }
  });

  test('login: password salah dan akun yang employee-nya nonaktif ditolak, sesi terbuka ikut ditolak', async ({ page, browser }) => {
    test.setTimeout(180_000);
    const login = async (password: string): Promise<Page> => {
      const guest = await browser.newPage({ baseURL: E2E_BASE_URL, storageState: { cookies: [], origins: [] } });
      await guest.goto('/dashboard/login');
      await guest.getByRole('textbox', { name: 'Alamat email' }).fill(ROLES.operator.email);
      await guest.getByRole('textbox', { name: 'Kata sandi' }).fill(password);
      await guest.getByRole('button', { name: 'Masuk' }).click();
      return guest;
    };
    const setOperatorActive = async (active: boolean): Promise<void> => {
      await page.goto('/dashboard/employees');
      await page.getByRole('searchbox').first().fill(EMPLOYEES.operator);
      const row = page.locator('tr.fi-ta-row').filter({ hasText: EMPLOYEES.operator });
      await expect(row).toHaveCount(1);
      await row.getByRole('link', { name: 'Ubah' }).or(row.getByRole('button', { name: 'Ubah' })).first().click();
      await expect(page.getByRole('heading', { name: 'Ubah Karyawan' })).toBeVisible();
      await page.waitForLoadState('networkidle');
      // Data seed memakai telepon "-" yang tidak lolos validasi form; isi nomor valid agar bisa disimpan.
      const phone = page.getByRole('textbox', { name: 'Telepon' });
      if ((await phone.inputValue()).length < 8) {
        await phone.fill('081234567890');
      }
      const toggle = page.getByRole('switch', { name: 'Aktif' });
      await toggle.setChecked(active);
      await expect(toggle).toBeChecked({ checked: active });
      await page.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(page.getByText(/Tersimpan|Disimpan|berhasil/i).first()).toBeVisible();
    };

    // Password salah: tetap di halaman login dengan pesan.
    const wrong = await login('password-salah-sekali');
    await expect(wrong).toHaveURL(/\/dashboard\/login$/);
    await expect(wrong.getByText('Kredensial yang diberikan tidak dapat ditemukan.')).toBeVisible();
    await wrong.close();

    const openSession = await rolePage(browser, 'operator');
    try {
      await setOperatorActive(false);
      const inactive = await login(ROLES.operator.password);
      await expect(inactive).toHaveURL(/\/dashboard\/login$/);
      await expect(inactive.getByText('Kredensial yang diberikan tidak dapat ditemukan.')).toBeVisible();
      await inactive.close();
      expect((await openSession.goto('/dashboard'))?.status(), 'sesi operator yang masih terbuka').toBe(403);
    } finally {
      await setOperatorActive(true);
      await openSession.context().close();
    }
    expect((await (await rolePage(browser, 'operator')).goto('/dashboard'))?.status()).toBe(200);
  });
});

