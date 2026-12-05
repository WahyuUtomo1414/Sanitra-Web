import { expect, test } from '@playwright/test';
import { selectOption } from '../../resources/master-resource';
import { createProject, rolePage } from '../helpers/project-helpers';
import { submitCreate, visibleDialog } from '../helpers/quotation-helpers';
import {
  SEEDED_OTHER_OPERATOR_LOCATION,
  dayName,
  expectContractCreated,
  fillContractForm,
  isoDate,
  openContractForm,
  startLkh,
  supportServiceOrder,
  toast,
} from '../helpers/service-helpers';

// Kasus negatif form Kontrak Layanan dan LKH, dengan kontrak Half Service (docs/task/support-service/08-testing-e2e.md §3).
// Hari layanan dipilih relatif terhadap hari ini (hari ini, +2, +4) sehingga kemarin selalu bukan hari layanan.
// Ditulis 5 Desember 2026.

test.describe('Support Service — kontrak dan LKH (negatif)', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-super-admin'));
  test.describe.configure({ timeout: 300_000 });

  test('form kontrak menolak isian salah, lalu Half Service 3 hari tersimpan dan LKH hanya di hari layanan', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');
    const teknis = await rolePage(browser, 'teknis');
    const operator = await rolePage(browser, 'operator');
    const supervisor = await rolePage(browser, 'supervisor');
    const location = `IPAL E2E Half ${Date.now()}`;
    const serviceDays = [dayName(0), dayName(2), dayName(4)];

    try {
      const order = await supportServiceOrder(marketing);
      const projectUrl = await createProject(ppic, order.url);
      await openContractForm(teknis, projectUrl);

      // Negatif: isian wajib kosong.
      // Negatif: isian wajib kosong ditahan validasi browser (atribut required), form tidak terkirim.
      await submitCreate(teknis);
      expect(await teknis.getByRole('textbox', { name: /^Lokasi IPAL\*?$/ }).evaluate((input: HTMLInputElement) => input.validity.valueMissing)).toBe(true);
      await expect(teknis).toHaveURL(/\/service-contracts\/create/);
      await fillContractForm(teknis, location);

      // Negatif: lama kontrak tidak sama dengan jumlah termin SO (12).
      const duration = teknis.getByRole('spinbutton', { name: /^Lama Kontrak \(bulan\)\*?$/ });
      await duration.fill('13');
      await duration.blur();
      await expect(teknis.getByText('Perhatian: sales order memiliki 12 termin bulanan; lama kontrak harus 12 bulan.')).toBeVisible();
      await submitCreate(teknis);
      await expect(toast(teknis, 'Jumlah termin sales order (12) harus sama dengan jumlah bulan kontrak (13).')).toBeVisible();

      // Negatif: kurang dari 12 bulan.
      await duration.fill('11');
      await duration.blur();
      await submitCreate(teknis);
      expect(await duration.evaluate((input: HTMLInputElement) => input.validity.rangeUnderflow)).toBe(true);
      await expect(teknis).toHaveURL(/\/service-contracts\/create/);
      await duration.fill('12');
      await duration.blur();

      // Negatif: Half Service dengan 2 hari.
      await teknis.getByRole('radio', { name: /Half Service/ }).check();
      for (const day of serviceDays.slice(0, 2)) {
        await teknis.getByRole('checkbox', { name: day, exact: true }).check();
      }
      await submitCreate(teknis);
      await expect(toast(teknis, 'Half Service wajib memilih tepat 3 hari layanan.')).toBeVisible();

      // Negatif: tanpa operator utama.
      await teknis.getByRole('checkbox', { name: serviceDays[2], exact: true }).check();
      await teknis.getByRole('switch', { name: 'Operator Utama' }).click();
      await submitCreate(teknis);
      await expect(toast(teknis, 'Pilih tepat satu operator utama.')).toBeVisible();

      // Negatif: operator yang sama dua kali.
      await teknis.getByRole('switch', { name: 'Operator Utama' }).click();
      await teknis.getByRole('button', { name: 'Tambah Operator' }).click();
      await expect(teknis.locator('.fi-fo-repeater-item')).toHaveCount(2);
      await selectOption(teknis.locator('.fi-fo-repeater-item').last(), 'Operator', 'Joko Prasetyo');
      await submitCreate(teknis);
      await expect(toast(teknis, 'Operator yang sama tidak boleh dipilih dua kali.')).toBeVisible();
      await teknis.locator('.fi-fo-repeater-item').last().getByRole('button', { name: 'Hapus', exact: true }).click();
      await expect(teknis.locator('.fi-fo-repeater-item')).toHaveCount(1);

      // Positif: Half Service 3 hari tersimpan.
      await submitCreate(teknis);
      await expectContractCreated(teknis);
      await expect(teknis.getByText('Half Service').first()).toBeVisible();

      // Operator tidak bertugas di kontrak lain tidak melihat kontrak itu.
      await operator.goto('/dashboard/lkh');
      await expect(operator.locator('#lkh-contract option', { hasText: location })).toHaveCount(1);
      await expect(operator.locator('#lkh-contract option', { hasText: SEEDED_OTHER_OPERATOR_LOCATION })).toHaveCount(0);

      // Negatif tanggal LKH: kemarin bukan hari layanan (atau di luar kontrak bila hari ini tanggal 1), besok, dan > 3 hari lalu.
      await startLkh(operator, location, isoDate(-1));
      await expect(toast(operator, /Tanggal ini bukan hari layanan kontrak\.|Tanggal berada di luar masa kontrak\./)).toBeVisible();
      await startLkh(operator, location, isoDate(1));
      await expect(toast(operator, 'LKH tidak dapat diisi untuk tanggal yang akan datang.')).toBeVisible();
      await startLkh(operator, location, isoDate(-5));
      await expect(toast(operator, 'LKH hanya dapat diisi paling lama 3 hari ke belakang.')).toBeVisible();

      // Hari layanan: LKH terbuka.
      await startLkh(operator, location, isoDate(0));
      await expect(operator.getByText('25 baris belum diisi')).toBeVisible();
      const reportId = new URL(operator.url()).searchParams.get('report');
      expect(reportId).not.toBeNull();

      // Negatif: kondisi Kurang tanpa keterangan.
      await operator.getByRole('button', { name: 'Semua Normal & Sudah', exact: true }).click();
      await operator.locator('button[title="Kurang"]').first().click();
      await operator.getByRole('button', { name: 'Kirim', exact: true }).click();
      await expect(toast(operator, /Keterangan wajib diisi untuk pekerjaan berkondisi Kurang atau Rusak/)).toBeVisible();
      await expect(operator.locator('.lkh-badge')).not.toHaveText('Dikirim');

      // Catatan berisi tag HTML disimpan sebagai teks biasa.
      await operator.getByRole('textbox', { name: 'Keterangan Pembersihan Grease Trap' }).fill('Grease trap penuh.');
      await operator.locator('#lkh-notes').fill('<script>alert("x")</script> catatan uji');
      await operator.getByRole('button', { name: 'Kirim', exact: true }).click();
      await expect(operator.getByText('LKH dikirim ke Supervisor.')).toBeVisible();
      await expect(operator.locator('.lkh-badge')).toHaveText('Dikirim');

      // LKH tanggal yang sama tidak dobel: membuka lagi menampilkan LKH yang sudah dikirim.
      await startLkh(operator, location, isoDate(0));
      await expect(operator).toHaveURL(new RegExp(`report=${reportId}`));
      await expect(operator.getByRole('button', { name: 'Kirim', exact: true })).toHaveCount(0);

      // Supervisor: catatan tampil apa adanya; tolak tanpa alasan ditolak.
      await supervisor.goto(`/dashboard/service-daily-reports/${reportId}`);
      await expect(supervisor.getByText('<script>alert("x")</script> catatan uji')).toBeVisible();
      await supervisor.getByRole('button', { name: 'Tolak', exact: true }).click();
      const dialog = visibleDialog(supervisor);
      await dialog.getByRole('button', { name: 'Tolak LKH', exact: true }).click();
      // Ditahan validasi browser (required): modal tetap terbuka dan status tidak berubah.
      expect(await dialog.getByRole('textbox', { name: /^Alasan Penolakan\*?$/ }).evaluate((input: HTMLTextAreaElement) => input.validity.valueMissing)).toBe(true);
      await expect(dialog.getByRole('textbox', { name: /^Alasan Penolakan\*?$/ })).toBeVisible();
      await dialog.getByRole('button', { name: 'Batal' }).click();
      await expect(supervisor.getByText('Dikirim', { exact: true }).first()).toBeVisible();
    } finally {
      await Promise.all([marketing, ppic, teknis, operator, supervisor].map((page) => page.context().close()));
    }
  });
});
