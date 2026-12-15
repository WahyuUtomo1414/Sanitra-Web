import { expect, test, type Page } from '@playwright/test';
import { approvedOrder, createProject, openTab, rolePage } from '../helpers/project-helpers';
import { infolistEntry } from '../helpers/konsultan-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';
import {
  CLIENT_WITHOUT_ORDER, SEEDED_PORTAL, createPortalAccount, guestPage, openClient, portalLogin,
} from '../helpers/portal-helpers';

// Portal Client (docs/task/portal-client/10-testing-e2e.md). Panel /portal hanya baca untuk klien Konsultan dan
// Konstruksi. Data Konstruksi, BAST, dan satu akun portal dari database/seeders/E2ePortalClientSeeder.php; project
// Konsultan dan akun lain dibuat lewat UI. `page` = Marketing.
test.describe('Portal Client', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-marketing'));
  test.describe.configure({ timeout: 240_000 });

  test('akun portal: Marketing membuat akun, ditolak untuk klien tanpa SO/project, Finance tidak melihat tab', async ({ browser, page }) => {
    // P5: klien tanpa SO Berjalan atau project berjalan ditolak dengan pesan jelas.
    await openClient(page, CLIENT_WITHOUT_ORDER);
    await openTab(page, 'Akun Portal');
    await page.getByRole('button', { name: 'Buat Akun' }).click();
    const dialog = visibleDialog(page);
    await expect(dialog).toContainText('belum punya SO berstatus Berjalan');
    await dialog.getByRole('textbox', { name: 'Nama' }).fill('Tidak Boleh');
    await dialog.getByRole('textbox', { name: 'Email' }).fill(`tolak-${Date.now()}@example.test`);
    await dialog.getByLabel('Password Awal').fill('Password123');
    await dialog.locator('button[type="submit"]').click();
    await expect(page.getByText('Akun portal hanya bisa dibuat untuk klien yang punya SO berstatus Berjalan')).toBeVisible();
    await dialog.getByRole('button', { name: 'Batal' }).click();

    // PPIC punya izin kelola akun portal; Finance dan Teknis tidak, sehingga tab tidak tampil.
    for (const [role, visible] of [['ppic', 1], ['finance', 0], ['teknis', 0]] as const) {
      const other = await rolePage(browser, role);
      try {
        await openClient(other, SEEDED_PORTAL.client);
        await expect(other.getByRole('tab', { name: 'Kontak Klien' })).toBeVisible();
        await expect(other.getByRole('tab', { name: 'Akun Portal' })).toHaveCount(visible);
      } finally {
        await other.context().close();
      }
    }
  });

  test('reset password: Marketing mereset, klien masuk dengan password baru', async ({ browser, page }) => {
    const account = await createPortalAccount(page, SEEDED_PORTAL.client);
    const row = page.getByRole('tabpanel').getByRole('row').filter({ hasText: account.email });
    await row.getByRole('button', { name: 'Reset Password' }).click();
    const dialog = visibleDialog(page);
    await dialog.getByLabel('Password Baru').fill('ResetBaru123');
    await dialog.locator('button[type="submit"]').click();
    await expect(page.getByText('Password direset')).toBeVisible();

    const portal = await guestPage(browser);
    try {
      await portal.goto('/portal/login');
      await portal.getByRole('textbox', { name: 'Alamat email' }).fill(account.email);
      await portal.getByRole('textbox', { name: 'Kata sandi' }).fill(account.password);
      await portal.getByRole('button', { name: 'Masuk' }).click();
      await expect(portal).toHaveURL(/\/portal\/login/);
      await portalLogin(portal, account.email, 'ResetBaru123');
    } finally {
      await portal.context().close();
    }
  });

  test('Konsultan: akun baru melihat project kliennya dan tahapnya, tanpa data internal', async ({ browser, page }) => {
    const ppic = await rolePage(browser, 'ppic');
    const portal = await guestPage(browser);

    try {
      const order = await approvedOrder(page);
      const clientName = (await infolistEntry(page, 'Klien').innerText()).trim();
      const projectUrl = await createProject(ppic, order.url);
      const projectName = (await infolistEntry(ppic, 'Nama Project').innerText()).trim();

      const account = await createPortalAccount(page, clientName);
      await portalLogin(portal, account.email, account.password);

      const card = portal.locator('.portal-card', { hasText: projectName });
      await expect(card).toBeVisible();
      await expect(card).toContainText('Konsultan');
      // Project klien lain (Konstruksi demo) tidak terlihat.
      await expect(portal.getByText(SEEDED_PORTAL.project)).toHaveCount(0);

      await card.click();
      await expect(portal).toHaveURL(/\/portal\/projects\/\d+$/);
      expect(portal.url().split('/').pop()).toBe(projectUrl.split('/').pop());
      await expect(portal.getByRole('heading', { name: 'Tahap Pekerjaan' })).toBeVisible();
      await expect(portal.locator('.portal-stage').first()).toBeVisible();
      await expect(portal.getByRole('heading', { name: /Gantt/ })).toHaveCount(0);
      await expectNoInternalData(portal);
    } finally {
      await ppic.context().close();
      await portal.context().close();
    }
  });

  test('Konstruksi: beranda, Gantt, Kurva S, unduh PDF Kurva S dan BAST Ditandatangani', async ({ browser }) => {
    const portal = await guestPage(browser);

    try {
      await portalLogin(portal, SEEDED_PORTAL.email, SEEDED_PORTAL.password);
      const card = portal.locator('.portal-card', { hasText: SEEDED_PORTAL.project });
      await expect(card).toContainText('Konstruksi');
      await expect(card).toContainText(/Terlambat/);

      await portal.getByRole('link', { name: 'Project' }).first().click();
      await expect(portal.getByRole('row').filter({ hasText: SEEDED_PORTAL.project })).toBeVisible();
      await portal.getByRole('row').filter({ hasText: SEEDED_PORTAL.project }).getByRole('link', { name: 'Lihat' }).click();
      await expect(portal).toHaveURL(/\/portal\/projects\/\d+$/);

      await expect(portal.getByRole('heading', { name: 'Ringkasan Kurva S' })).toBeVisible();
      await expect(portal.getByText('Rencana s.d. minggu ini')).toBeVisible();
      await expect(portal.locator('#project-gantt .sanitra-gantt')).toBeVisible();
      await expect(portal.locator('#project-gantt')).not.toContainText('Kendala terbuka');
      await expect(portal.locator('canvas').first()).toBeVisible();
      await expectNoInternalData(portal);

      // Dokumen: hanya BAST Ditandatangani (BAST I); Draft BAST II tidak tampil.
      const documents = portal.locator('#project-documents');
      await expect(documents.locator('.portal-doc')).toHaveCount(1);
      await expect(documents).not.toContainText('Draft BAST II');
      const bastDownload = portal.waitForEvent('download');
      await documents.getByRole('link', { name: 'Unduh' }).click();
      expect((await bastDownload).suggestedFilename()).toMatch(/\.pdf$/);

      const pdfDownload = portal.waitForEvent('download');
      await portal.getByRole('button', { name: 'Unduh PDF Kurva S' }).click();
      expect((await pdfDownload).suggestedFilename()).toMatch(/^Kurva-S-PRO-.+\.pdf$/);
    } finally {
      await portal.context().close();
    }
  });

  test('keamanan: dashboard ditolak, project lain 404, akun internal ditolak di portal, nonaktif memutus sesi', async ({ browser, page }) => {
    const portal = await guestPage(browser);
    const superAdmin = await rolePage(browser, 'superAdmin');

    try {
      const account = await createPortalAccount(page, SEEDED_PORTAL.client);
      await portalLogin(portal, account.email, account.password);

      expect((await portal.goto('/dashboard'))?.status()).toBe(403);
      // Project 1 dan 2 = Support Service milik klien lain (E2eSupportServiceSeeder); 999999 tidak ada.
      for (const id of [1, 2, 999999]) {
        expect((await portal.goto(`/portal/projects/${id}`))?.status()).toBe(404);
      }

      // Akun internal, termasuk Super Admin, tidak bisa membuka portal.
      expect((await page.goto('/portal'))?.status()).toBe(403);
      expect((await superAdmin.goto('/portal'))?.status()).toBe(403);

      // Marketing menonaktifkan akun saat sesi portal masih terbuka: request berikutnya ditolak.
      expect((await portal.goto('/portal'))?.status()).toBe(200);
      await openClient(page, SEEDED_PORTAL.client);
      await openTab(page, 'Akun Portal');
      const row = page.getByRole('tabpanel').getByRole('row').filter({ hasText: account.email });
      await row.getByRole('button', { name: 'Nonaktifkan', exact: true }).click();
      await visibleDialog(page).getByRole('button', { name: 'Konfirmasi' }).click();
      // exact: nama 'Aktifkan' juga cocok sebagai potongan 'Nonaktifkan'.
      await expect(row.getByRole('button', { name: 'Aktifkan', exact: true })).toBeVisible();
      expect((await portal.goto('/portal'))?.status()).toBe(403);
    } finally {
      await portal.context().close();
      await superAdmin.context().close();
    }
  });

  test('profil: klien mengganti nama dan password, lalu masuk dengan password baru', async ({ browser, page }) => {
    const account = await createPortalAccount(page, SEEDED_PORTAL.client);
    const portal = await guestPage(browser);

    try {
      await portalLogin(portal, account.email, account.password);
      await portal.goto('/portal/profile');
      await expect(portal.getByRole('textbox', { name: 'Alamat email' })).toBeDisabled();
      await portal.getByRole('textbox', { name: 'Nama' }).fill('Nama Baru Klien');
      await portal.getByLabel('Kata sandi baru', { exact: true }).fill('PasswordBaru123');
      await portal.getByLabel('Konfirmasi kata sandi baru').fill('PasswordBaru123');
      await portal.getByLabel('Kata sandi saat ini').fill(account.password);
      await portal.getByRole('button', { name: 'Simpan' }).click();
      await expect(portal.getByText('Disimpan')).toBeVisible();
    } finally {
      await portal.context().close();
    }

    const again = await guestPage(browser);
    try {
      await again.goto('/portal/login');
      await again.getByRole('textbox', { name: 'Alamat email' }).fill(account.email);
      await again.getByRole('textbox', { name: 'Kata sandi' }).fill(account.password);
      await again.getByRole('button', { name: 'Masuk' }).click();
      await expect(again).toHaveURL(/\/portal\/login/);

      await portalLogin(again, account.email, 'PasswordBaru123');
    } finally {
      await again.context().close();
    }
  });

  test('layar HP 375×812: kartu project dan Gantt bisa digeser tanpa merusak halaman', async ({ browser }) => {
    const portal = await guestPage(browser, { width: 375, height: 812 });

    try {
      await portalLogin(portal, SEEDED_PORTAL.email, SEEDED_PORTAL.password);
      const card = portal.locator('.portal-card', { hasText: SEEDED_PORTAL.project });
      await expect(card).toBeVisible();
      expect((await card.boundingBox())?.width ?? 999).toBeLessThanOrEqual(375);

      await card.click();
      const scroller = portal.locator('#project-gantt .portal-gantt-scroll');
      await expect(scroller).toBeVisible();
      const overflow = await scroller.evaluate((element) => ({ scroll: element.scrollWidth, client: element.clientWidth }));
      expect(overflow.client).toBeLessThanOrEqual(375);
      // Halaman sendiri tidak melebar: yang digeser hanya Gantt.
      const pageWidth = await portal.evaluate(() => document.documentElement.scrollWidth);
      expect(pageWidth).toBeLessThanOrEqual(380);
    } finally {
      await portal.context().close();
    }
  });
});

/** Data internal yang tidak boleh tampil di portal (README §4, Q1). */
async function expectNoInternalData(page: Page): Promise<void> {
  const main = page.locator('main');
  for (const text of ['Sales Order', 'Kendala', 'Termin', 'Invoice', 'Catatan']) {
    await expect(main).not.toContainText(text);
  }
}
