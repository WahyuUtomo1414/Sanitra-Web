import { expect, test } from '@playwright/test';
import { EMPLOYEES, PROJECT_TYPES } from '../../fixtures/master-data';
import { selectField } from '../../resources/master-resource';
import { createInvoice, expectTerm, infolistEntry, payInvoice, type InvoiceRef } from '../helpers/konsultan-helpers';
import { openTab } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';
import { MONTHS, createContract, periodRow } from '../helpers/service-helpers';
import { Mailbox } from './mailbox';
import {
  PHOTO, SIGNED_PDF, ScenarioClock, createRealProject, createRealQuotation, expectStatus, expectTotals, openIssue, openRoles, resolveIssue,
  sendAndApprove,
} from './real-case-helpers';

// Real case Support Service: kontrak pemeliharaan 12 bulan Rp 266.400.000 (termasuk PPN 11%), satu LKH per bulan,
// tagih di awal bulan, tutup periode di awal bulan berikutnya.

const TOTAL = 266_400_000;
const ARREARS_MONTH = 6;
const ARREARS = 'Tunggakan tagihan bulan ke-6';

test('Support Service: kontrak 12 bulan dengan LKH, tunggakan, pengingat perpanjangan, sampai SO selesai', async ({ browser, request }) => {
  const clock = new ScenarioClock(request, 1);
  const mailbox = new Mailbox();
  await mailbox.open();
  const roles = await openRoles(browser, ['marketing', 'ppic', 'teknisSupportService', 'finance', 'operator', 'supervisor']);
  const { marketing, ppic, teknisSupportService: teknis, finance, operator, supervisor } = roles;
  const location = `IPAL Mal Serpong ${Date.now()}`;
  /** Tanggal `day` pada bulan ke-`month` kontrak (1 = bulan pertama). */
  const date = (month: number, day: number) => new Date(clock.start.getFullYear(), clock.start.getMonth() + month - 1, day);
  const client = `PT Mal Serpong Real Case ${Date.now()}`;
  let order = '';
  let orderCode = '';
  let project = '';
  let contract = '';
  let billed = 0;

  const bill = async (month: number): Promise<InvoiceRef> => {
    await expectTerm(finance, order, `Bulan ke-${month}`, 'Siap Ditagih');
    const invoice = await createInvoice(finance, order, `Bulan ke-${month}`);
    billed += Number((await infolistEntry(finance, 'Total Invoice').innerText()).replace(/\D/g, ''));
    return invoice;
  };
  const todayCard = () => operator.locator('.sanitra-lkh-item').filter({ hasText: location }).first();
  /** Operator membuka LKH dari kartu dashboard, mengisi semua baris, dan mengirim. Mengembalikan id LKH. */
  const fillReport = async (photo?: string): Promise<string> => {
    await operator.goto('/dashboard');
    await expect(todayCard()).toContainText('Belum diisi');
    await todayCard().getByRole('link', { name: 'Isi LKH' }).click();
    await expect(operator.locator('#lkh-contract option:checked')).toContainText(location);
    await operator.getByRole('button', { name: 'Isi LKH', exact: true }).click();
    await operator.getByRole('button', { name: 'Semua Normal & Sudah', exact: true }).click();
    await expect(operator.getByText('Semua baris terisi')).toBeVisible();
    if (photo !== undefined) {
      await operator.locator('input[type="file"]').setInputFiles({ name: photo, ...PHOTO });
      await expect(operator.getByText('Foto ditambahkan.')).toBeVisible();
    }
    await operator.getByRole('button', { name: 'Kirim', exact: true }).click();
    await expect(operator.locator('.lkh-badge')).toHaveText('Dikirim');
    return new URL(operator.url()).searchParams.get('report') ?? '';
  };
  const verify = async (report: string) => {
    await supervisor.goto(`/dashboard/service-daily-reports/${report}`);
    await supervisor.getByRole('button', { name: 'Verifikasi', exact: true }).click();
    await visibleDialog(supervisor).getByRole('button', { name: /^(Konfirmasi|Ya)/ }).click();
    await expect(supervisor.getByText('Diverifikasi', { exact: true }).first()).toBeVisible();
  };
  const closePeriod = async (month: number) => {
    await teknis.goto(contract);
    await openTab(teknis, 'Periode Layanan');
    const row = periodRow(teknis, `Bulan ke-${month}`);
    await row.getByRole('button', { name: 'Tutup Periode' }).click();
    const dialog = visibleDialog(teknis);
    await expect(dialog.locator('.filepond--drop-label')).toBeVisible();
    await dialog.locator('input[type="file"]').setInputFiles(SIGNED_PDF);
    await expect(dialog.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
    await dialog.getByRole('textbox', { name: 'Nama Pelanggan (Mengetahui)' }).fill('Budi Santoso');
    await dialog.getByRole('button', { name: 'Tutup Periode', exact: true }).click();
    await expect(row).toContainText('Ditutup');
  };

  try {
    await operator.setViewportSize({ width: 375, height: 812 });

    await test.step('Bulan 1: kontrak dibuat, tagihan pertama lunas', async () => {
      await clock.goTo(date(1, 1));
      const quotation = await createRealQuotation(marketing, {
        client,
        projectType: PROJECT_TYPES.supportService,
        items: [{ name: 'Maintenance dan Monitoring IPAL 1 Tahun', unit: 'Paket', qty: 1, price: 240_000_000 }],
        terms: [],
      });
      await marketing.getByRole('tab', { name: 'Skema Termin' }).click();
      await marketing.getByRole('button', { name: 'Pakai Template', exact: true }).click();
      const dialog = visibleDialog(marketing);
      await selectField(dialog, /^Template Termin\*?$/).click();
      await dialog.getByRole('option', { name: 'Support Service 12 bulan', exact: true }).click();
      await dialog.getByRole('button', { name: 'Pakai Template', exact: true }).click();
      await expect(marketing.getByText('Template Support Service 12 bulan dipakai (12 termin).')).toBeVisible();
      order = await sendAndApprove(marketing, quotation);
      orderCode = (await infolistEntry(marketing, 'Nomor Sales Order').innerText()).trim();
      await expectTotals(marketing, { subtotal: 240_000_000, vat: 26_400_000, total: TOTAL });

      project = await createRealProject(ppic, order, {
        name: `Pemeliharaan IPAL Mal Serpong ${Date.now()}`, pic: EMPLOYEES.teknisSupportService, start: date(1, 1), end: date(13, 0),
      });
      contract = await createContract(teknis, project, location, `1 ${MONTHS[clock.start.getMonth()]} ${clock.start.getFullYear()}`);
      await payInvoice(finance, await bill(1));
      await expectTerm(finance, order, 'Bulan ke-2', 'Menunggu');
    });

    await test.step('Bulan 1: LKH berfoto ditolak, diperbaiki keesokan harinya dari dashboard, lalu diverifikasi', async () => {
      await clock.goTo(date(1, 2));
      const report = await fillReport('bak-aerasi.png');
      await supervisor.goto(`/dashboard/service-daily-reports/${report}`);
      await expect(supervisor.getByRole('link', { name: 'bak-aerasi.png' })).toBeVisible();
      await supervisor.getByRole('button', { name: 'Tolak', exact: true }).click();
      await visibleDialog(supervisor).getByRole('textbox', { name: /^Alasan Penolakan\*?$/ }).fill('Tambahkan foto blower.');
      await visibleDialog(supervisor).getByRole('button', { name: 'Tolak LKH', exact: true }).click();
      await expect(supervisor.getByText('Ditolak', { exact: true }).first()).toBeVisible();

      await clock.goTo(date(1, 3));
      await operator.goto('/dashboard');
      await expect(operator.getByText('Ditolak, perlu diperbaiki')).toBeVisible();
      await operator.locator('.sanitra-lkh-item').filter({ hasText: location }).getByRole('link', { name: 'Perbaiki' }).click();
      await expect(operator.getByText(/Tambahkan foto blower\./)).toBeVisible();
      await operator.locator('input[type="file"]').setInputFiles({ name: 'blower.png', ...PHOTO });
      await expect(operator.getByText('Foto ditambahkan.')).toBeVisible();
      await operator.getByRole('button', { name: 'Kirim', exact: true }).click();
      await expect(operator.locator('.lkh-badge')).toHaveText('Dikirim');
      await verify(report);
      await expect(supervisor.getByRole('link', { name: 'blower.png' })).toBeVisible();
    });

    await test.step('Bulan 1: LKH dibuka tetapi tidak dikirim, besoknya dihitung Tidak Diisi', async () => {
      await clock.goTo(date(1, 4));
      await operator.goto('/dashboard');
      await todayCard().getByRole('link', { name: 'Isi LKH' }).click();
      await operator.getByRole('button', { name: 'Isi LKH', exact: true }).click();
      await expect(operator.locator('.lkh-badge')).toHaveText('Draft');
      const draft = operator.url();

      await clock.goTo(date(1, 5));
      await operator.goto(draft);
      await expect(operator.locator('.lkh-badge')).toHaveText('Tidak Diisi');
      await expect(operator.getByRole('button', { name: 'Kirim', exact: true })).toHaveCount(0);
      // LKH bulan ini hanya tanggal 2; tanggal 1 dan 3 tidak dibuka, tanggal 4 tidak dikirim.
      await teknis.goto('/dashboard');
      await expect(teknis.locator('tr.fi-ta-row').filter({ hasText: location })).toContainText('3 hari');
    });

    for (let month = 2; month <= 12; month++) {
      await test.step(`Bulan ${month}: Penjadwal membuka periode, tagihan, LKH, dan tutup bulan ${month - 1}`, async () => {
        await clock.goTo(date(month, 1));
        mailbox.clear();
        const daily = await clock.runDaily();
        expect(daily['service:activate-periods']).toMatch(/^[1-9]\d* periode/);
        await mailbox.expectMail(new RegExp(`Termin Siap Ditagih — Bulan ke-${month} / ${orderCode}`));
        // Pengingat dikirim 3 bulan sebelum kontrak berakhir, jadi terkirim saat bulan ke-10 dimulai.
        if (month === 10) {
          expect(daily['service:renewal-reminders']).toMatch(/untuk [1-9]\d* kontrak/);
          await mailbox.expectMail(new RegExp(`Pengingat Perpanjangan Kontrak — .* / ${client}`));
        }
        await closePeriod(month - 1);
        const invoice = await bill(month);

        if (month === ARREARS_MONTH) {
          // Jatuh tempo 14 hari terlewat: Finance menangguhkan layanan sampai tagihan dibayar.
          await clock.goTo(date(month, 18));
          expect((await clock.runDaily())['invoice:due-reminders']).toContain('untuk 1 invoice');
          await openIssue(finance, project, ARREARS);
          await operator.goto('/dashboard');
          await expect(todayCard()).toContainText('Layanan sedang ditangguhkan');
          await expect(todayCard().getByRole('link')).toHaveCount(0);

          await clock.goTo(date(month, 20));
          await payInvoice(finance, invoice);
          await resolveIssue(finance, project, ARREARS, 'Tagihan sudah dibayar.');
        } else {
          await payInvoice(finance, invoice);
          await clock.goTo(date(month, 5));
        }

        await verify(await fillReport());
        await operator.goto('/dashboard');
        await expect(todayCard()).toContainText('Diverifikasi');
      });
    }

    await test.step('Setelah bulan 12: periode terakhir ditutup, kontrak berakhir, SO selesai', async () => {
      expect(billed).toBe(TOTAL);
      await expectStatus(finance, order, 'Status Order', 'Berjalan');
      await clock.goTo(date(13, 1));
      await closePeriod(12);
      await expectStatus(teknis, contract, 'Status', 'Berakhir');
      await expectStatus(ppic, project, 'Status', 'Selesai');
      await expectStatus(finance, order, 'Status Order', 'Selesai');
      await operator.goto('/dashboard');
      await expect(todayCard()).toHaveCount(0);
    });
  } finally {
    await clock.reset();
    await mailbox.close();
    await roles.close();
  }
});
