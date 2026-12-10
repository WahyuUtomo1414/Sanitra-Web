import { expect, test } from '@playwright/test';
import { EMPLOYEES, PROJECT_TYPES } from '../../fixtures/master-data';
import { confirmPayment, createInvoice, expectTerm, infolistEntry, payInvoice, recordPayment, updateStage } from '../helpers/konsultan-helpers';
import { openTab, rowWith } from '../helpers/project-helpers';
import { confirmAction, sendQuotation, visibleDialog } from '../helpers/quotation-helpers';
import { Mailbox } from './mailbox';
import {
  ScenarioClock, createRealProject, createRealQuotation, expectStatus, expectTotals, openIssue, openRoles, rejectPayment, resolveIssue,
  rupiah, sendAndApprove, signedBast,
} from './real-case-helpers';

// Real case Konsultan, sekitar 2 bulan: pengurusan izin lingkungan Rp 166.500.000 (termasuk PPN 11%).
test('Konsultan: izin lingkungan dari penawaran yang direvisi sampai SO selesai', async ({ browser, request }) => {
  const clock = new ScenarioClock(request, 5);
  const mailbox = new Mailbox();
  await mailbox.open();
  const roles = await openRoles(browser, ['marketing', 'ppic', 'teknis', 'finance', 'superAdmin']);
  const { marketing, ppic, teknis, finance, superAdmin: owner } = roles;
  const finish = async (stages: string[]) => {
    for (const stage of stages) {
      await teknis.goto(project);
      await openTab(teknis, 'Tahap');
      await updateStage(teknis, stage, 'Selesai');
      await expect(visibleDialog(teknis)).toHaveCount(0);
      await openTab(teknis, 'Tahap');
      await expect(rowWith(teknis, stage)).toContainText('Selesai');
    }
  };
  const expectProgress = (progress: number) => expect(teknis.getByText(`Total bobot 100% · Progress ${progress}%`)).toBeVisible();
  let order = '';
  let project = '';

  try {
    await test.step('Hari 1: penawaran dikirim, klien minta potongan, direvisi, lalu disetujui', async () => {
      await clock.goToDay(0);
      const quotation = await createRealQuotation(marketing, {
        client: `PT Graha Medika Real Case ${Date.now()}`,
        projectType: PROJECT_TYPES.konsultan,
        items: [
          { name: 'Jasa Pengurusan Izin Lingkungan', unit: 'Paket', qty: 1, price: 150_000_000 },
          { name: 'Jasa Survei IPAL', unit: 'Hari', qty: 5, price: 2_000_000 },
        ],
        terms: [
          { name: 'Uang Muka', percentage: '30', threshold: '0' },
          { name: 'Draf Dokumen', percentage: '30', threshold: '45' },
          { name: 'Submit Dinas', percentage: '20', threshold: '65' },
          { name: 'Pelunasan', percentage: '20', threshold: '100' },
        ],
      });
      await marketing.goto(quotation.viewUrl);
      await expectTotals(marketing, { subtotal: 160_000_000, vat: 17_600_000, total: 177_600_000 });
      await sendQuotation(marketing);

      await confirmAction(marketing, 'Revisi', 'Ya, revisi');
      await expect(infolistEntry(marketing, 'Status')).toHaveText(/Draft/);
      await marketing.goto(quotation.editUrl);
      await marketing.getByRole('tab', { name: 'Item', exact: true }).click();
      await rowWith(marketing, 'Jasa Pengurusan Izin Lingkungan').getByRole('button', { name: 'Ubah' }).click();
      const dialog = visibleDialog(marketing);
      await dialog.getByRole('textbox', { name: 'Diskon Baris' }).fill('10000000');
      await dialog.getByRole('button', { name: 'Simpan', exact: true }).click();
      await expect(rowWith(marketing, 'Jasa Pengurusan Izin Lingkungan')).toContainText(rupiah(140_000_000));
      await marketing.goto(quotation.viewUrl);
      await expectTotals(marketing, { subtotal: 150_000_000, vat: 16_500_000, total: 166_500_000 });

      order = await sendAndApprove(marketing, quotation);
      await expectTotals(marketing, { subtotal: 150_000_000, vat: 16_500_000, total: 166_500_000 });
    });

    await test.step('Hari 3: project dibuat, uang muka ditagih, pembayaran salah nominal ditolak lalu dicatat ulang', async () => {
      await clock.goToDay(2);
      project = await createRealProject(ppic, order, {
        name: `Izin Lingkungan Graha Medika ${Date.now()}`, pic: EMPLOYEES.teknisKonsultan, start: clock.day(2), end: clock.day(62),
      });
      await mailbox.expectMail(/Project Baru Dibuat — PRO/);
      await mailbox.expectMail(/Termin Siap Ditagih — Uang Muka/);
      await expectTerm(finance, order, 'Uang Muka', 'Siap Ditagih');
      const invoice = await createInvoice(finance, order, 'Uang Muka');
      await expect(infolistEntry(finance, 'Total Invoice')).toHaveText(rupiah(49_950_000));

      await rejectPayment(finance, await recordPayment(finance, invoice), 'Bukti transfer tidak terbaca.');
      await expectStatus(finance, invoice.url, 'Status', 'Belum Dibayar');
      await clock.goToDay(4);
      await confirmPayment(finance, await recordPayment(finance, invoice));
      await expectTerm(finance, order, 'Uang Muka', 'Lunas');
    });

    await test.step('Minggu 3: pengerjaan terhenti karena berkas klien, dilanjutkan seminggu kemudian', async () => {
      await clock.goToDay(16);
      await finish(['Pembentukan Tim', 'Pengumpulan Data / Pemberkasan', 'Public Hearing']);
      await expectProgress(25);
      await openIssue(teknis, project, 'Sertifikat tanah klien belum lengkap', 'surat-klien.png');
      await expectStatus(ppic, project, 'Status', 'Terkendala');
      await openTab(teknis, 'Tahap');
      await expect(teknis.getByRole('button', { name: 'Ubah Status' })).toHaveCount(0);

      await clock.goToDay(23);
      await resolveIssue(ppic, project, 'Sertifikat tanah klien belum lengkap', 'Berkas diterima lengkap.');
      await expectStatus(ppic, project, 'Status', 'Berjalan');
    });

    await test.step('Bulan 2: dua termin ditagih dalam satu invoice, pengingat jatuh tempo, lalu lunas', async () => {
      await clock.goToDay(34);
      await finish(['Penyusunan Draf', 'Pemeriksaan Draf', 'Submit ke Dinas']);
      await expectProgress(65);
      await expectTerm(finance, order, 'Pelunasan', 'Menunggu');
      const invoice = await createInvoice(finance, order, ['Draf Dokumen', 'Submit Dinas']);
      await expect(infolistEntry(finance, 'Total Invoice')).toHaveText(rupiah(83_250_000));
      expect((await clock.runDaily())['invoice:due-reminders']).toContain('untuk 0 invoice');

      // Jatuh tempo bawaan 14 hari; pengingat mulai 3 hari sebelumnya.
      await clock.goToDay(45);
      expect((await clock.runDaily())['invoice:due-reminders']).toContain('untuk 1 invoice');
      await mailbox.expectMail(/Pengingat Jatuh Tempo — 1 invoice belum lunas \(0 lewat jatuh tempo\)/);
      await payInvoice(finance, invoice);
      expect((await clock.runDaily())['invoice:due-reminders']).toContain('untuk 0 invoice');
    });

    await test.step('Akhir bulan 2: sidang, penyerahan, BAST, pelunasan, SO selesai', async () => {
      await clock.goToDay(60);
      await finish(['Pemeriksaan Administrasi', 'Sidang', 'Perbaikan', 'Selesai / Penyerahan Akhir']);
      await expectProgress(100);
      await signedBast(teknis, project, 'Selesai / Penyerahan Akhir', EMPLOYEES.teknisKonsultan);

      await expectStatus(finance, order, 'Status Order', 'Berjalan');
      // Tutup manual mengikuti project: project sudah Selesai, jadi SO akan Selesai, bukan Dibatalkan (tidak dilanjutkan).
      await owner.goto(order);
      await owner.getByRole('button', { name: 'Tutup SO' }).click();
      await expect(visibleDialog(owner).getByText('Sales Order ditutup dengan status Selesai', { exact: false })).toBeVisible();

      const invoice = await createInvoice(finance, order, 'Pelunasan');
      await expect(infolistEntry(finance, 'Total Invoice')).toHaveText(rupiah(33_300_000));
      await payInvoice(finance, invoice);

      await expectStatus(ppic, project, 'Status', 'Selesai');
      await expectStatus(finance, order, 'Status Order', 'Selesai');
      for (const term of ['Uang Muka', 'Draf Dokumen', 'Submit Dinas', 'Pelunasan']) {
        await expectTerm(finance, order, term, 'Lunas');
      }
    });
  } finally {
    await clock.reset();
    await mailbox.close();
    await roles.close();
  }
});
