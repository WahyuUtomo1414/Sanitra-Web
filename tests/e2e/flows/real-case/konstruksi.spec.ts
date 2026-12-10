import { expect, test } from '@playwright/test';
import { EMPLOYEES, PROJECT_TYPES } from '../../fixtures/master-data';
import { editXlsx, xlsxPayload } from '../../fixtures/xlsx';
import { createInvoice, expectTerm, infolistEntry, payInvoice } from '../helpers/konsultan-helpers';
import {
  LEAF_NUMBERS, SEEDED_TREE, checkLeaf, createPlanningProject, expectProgress, finalizePlanning, planningRow, rowAction, stageBox, submitDialog,
} from '../helpers/konstruksi-helpers';
import { openTab } from '../helpers/project-helpers';
import { visibleDialog } from '../helpers/quotation-helpers';
import {
  ScenarioClock, createRealQuotation, expectStatus, expectTotals, isoDay, openIssue, openRoles, resolveIssue, rupiah, sendAndApprove, signedBast,
} from './real-case-helpers';

// Real case Konstruksi, 4 bulan: pembangunan IPAL Rp 1.110.000.000 (termasuk PPN 11%), retensi 5% cair setelah BAST II.

/** Jadwal per baris pekerjaan: hari mulai dan selesai, dihitung dari awal project. */
const SCHEDULE: Record<string, [number, number]> = {
  '1.1': [0, 3], '1.2': [0, 6], '2.1': [5, 10], '2.2': [7, 12], '3': [13, 24], '4': [25, 40], '5': [41, 45], '6': [46, 65],
  '7.1': [60, 68], '7.2': [66, 72], '7.3': [72, 78], '7.4': [76, 80], '8': [81, 86], '9': [87, 88], '10': [89, 117], '11': [118, 119],
};
const LEAVES = LEAF_NUMBERS.length;

test('Konstruksi: IPAL 4 bulan dengan keterlambatan, revisi planning, BAST I dan II, dan retensi', async ({ browser, request }, info) => {
  const clock = new ScenarioClock(request, 5);
  const roles = await openRoles(browser, ['marketing', 'ppic', 'teknisKonstruksi', 'finance', 'superAdmin']);
  const { marketing, ppic, teknisKonstruksi: teknis, finance, superAdmin: owner } = roles;
  let order = '';
  let project = '';
  const check = async (numbers: string[]) => {
    await teknis.goto(project);
    await openTab(teknis, 'Tahap');
    for (const number of numbers) {
      await checkLeaf(teknis, number);
    }
  };
  const bill = async (term: string, amount: number) => {
    await expectTerm(finance, order, term, 'Siap Ditagih');
    const invoice = await createInvoice(finance, order, term);
    await expect(infolistEntry(finance, 'Total Invoice')).toHaveText(rupiah(amount));
    await payInvoice(finance, invoice);
    await expectTerm(finance, order, term, 'Lunas');
  };
  const summary = (label: string) => ppic.locator('.sanitra-kpis > div').filter({ hasText: label });
  const lateProjects = () => owner.locator('.fi-wi-stats-overview-stat').filter({ hasText: 'Project Konstruksi Terlambat' }).locator('.fi-wi-stats-overview-stat-value');

  try {
    await test.step('Hari 1: kontrak disetujui, planning diimport dari Excel, uang muka lunas', async () => {
      await clock.goToDay(0);
      const quotation = await createRealQuotation(marketing, {
        client: `RS Mitra Sehat Real Case ${Date.now()}`,
        projectType: PROJECT_TYPES.konstruksi,
        items: [
          { name: 'Pembangunan Sistem IPAL Biofilter', unit: 'Paket', qty: 1, price: 800_000_000 },
          { name: 'Instalasi Mekanikal dan Elektrikal IPAL', unit: 'Paket', qty: 1, price: 200_000_000 },
        ],
        terms: [
          { name: 'Uang Muka', percentage: '20', threshold: '0' },
          { name: 'Progres Struktur', percentage: '30', threshold: '35' },
          { name: 'Serah Terima I', percentage: '45', threshold: '90' },
          { name: 'Retensi', percentage: '5', threshold: '100', retention: true },
        ],
      });
      order = await sendAndApprove(marketing, quotation);
      await expectTotals(marketing, { subtotal: 1_000_000_000, vat: 110_000_000, total: 1_110_000_000 });

      project = await createPlanningProject(ppic, order, { start: clock.day(0), end: clock.day(119) });
      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      const downloading = ppic.waitForEvent('download');
      await ppic.getByRole('menuitem', { name: 'Unduh Excel', exact: true }).click();
      const template = info.outputPath('planning.xlsx');
      await (await downloading).saveAs(template);
      await ppic.keyboard.press('Escape');

      const cells: Record<string, string> = {};
      SEEDED_TREE.forEach(([number], index) => {
        if (SCHEDULE[number]) {
          // Mulai diketik tanggal/bulan/tahun, Selesai tahun-bulan-tanggal: keduanya diterima.
          cells[`D${index + 2}`] = isoDay(clock.day(SCHEDULE[number][0])).split('-').reverse().join('/');
          cells[`E${index + 2}`] = isoDay(clock.day(SCHEDULE[number][1]));
        }
      });
      await ppic.getByRole('button', { name: 'Excel & Salin' }).click();
      await ppic.getByRole('menuitem', { name: 'Import Excel', exact: true }).click();
      const upload = visibleDialog(ppic);
      await expect(upload.locator('.filepond--drop-label')).toBeVisible();
      await upload.locator('input[type="file"]').setInputFiles(xlsxPayload(editXlsx(template, info.outputPath('jadwal.xlsx'), cells)));
      await expect(upload.locator('.filepond--item[data-filepond-item-state="processing-complete"]')).toHaveCount(1, { timeout: 20_000 });
      await submitDialog(ppic, upload, 'Periksa file');
      const preview = visibleDialog(ppic);
      await expect(preview.getByRole('heading', { name: 'Pratinjau import planning' })).toBeVisible();
      await submitDialog(ppic, preview, 'Simpan, ganti isi planning');
      await expect(ppic.getByText('19 baris planning diimport.').last()).toBeVisible();
      await expect(ppic.getByText('Siap difinalisasi')).toBeVisible();
      await finalizePlanning(ppic);

      await bill('Uang Muka', 222_000_000);
    });

    await test.step('Minggu 2: mobilisasi dan persiapan selesai sesuai jadwal', async () => {
      await clock.goToDay(12);
      await check(['1.1', '1.2', '2.1', '2.2']);
      await expectProgress(teknis, 10, 4, LEAVES);
      await owner.goto('/dashboard');
      await expect(lateProjects()).toHaveText('0');
    });

    await test.step('Minggu 5: hujan menahan pekerjaan struktur, project terlambat dan terkendala', async () => {
      await clock.goToDay(33);
      await check(['3']);
      await expectProgress(teknis, 20, 5, LEAVES);
      await ppic.goto(project);
      await expect(summary('Deviasi')).toContainText('Terlambat');
      await expect(summary('Realisasi')).toContainText('20%');
      await owner.goto('/dashboard');
      await expect(lateProjects()).toHaveText('1');

      await openIssue(teknis, project, 'Hujan deras, galian tergenang', 'galian.png');
      await expectStatus(ppic, project, 'Status', 'Terkendala');
      await clock.goToDay(36);
      await resolveIssue(ppic, project, 'Hujan deras, galian tergenang', 'Air dipompa, pekerjaan dilanjutkan.');
    });

    await test.step('Minggu 6: struktur selesai dan ditagih, project kembali sesuai jadwal', async () => {
      await clock.goToDay(40);
      await check(['4']);
      await expectProgress(teknis, 35, 6, LEAVES);
      await owner.goto('/dashboard');
      await expect(lateProjects()).toHaveText('0');
      await bill('Progres Struktur', 333_000_000);
    });

    await test.step('Revisi planning: bobot tahap yang sudah ditagih ditolak, tambahan pekerjaan MEP diterima', async () => {
      await clock.goToDay(43);
      await ppic.goto(`${project}/planning`);
      await ppic.getByRole('button', { name: 'Buat Revisi', exact: true }).click();
      const modal = visibleDialog(ppic);
      await modal.getByRole('textbox', { name: 'Alasan revisi' }).fill('Klien menambah panel kontrol.');
      await submitDialog(ppic, modal, 'Buat revisi');
      await expect(ppic.getByText('Draft · versi 2')).toBeVisible();

      const setWeight = async (number: string, weight: string) => {
        const dialog = await rowAction(ppic, number, 'Ubah');
        await dialog.getByRole('spinbutton', { name: /^Bobot/ }).fill(weight);
        await submitDialog(ppic, dialog, 'Simpan');
        await expect(visibleDialog(ppic)).toHaveCount(0);
        await expect(planningRow(ppic, number)).toContainText(`${weight}%`);
      };
      await setWeight('4', '10');
      await setWeight('5', '10');
      await ppic.getByRole('button', { name: 'Finalisasi', exact: true }).click();
      await visibleDialog(ppic).getByRole('button', { name: /Konfirmasi|Confirm/ }).click();
      await expect(ppic.getByText(/Bobot "Bekisting & Pembesian" sudah ditagih/).first()).toBeVisible();
      await ppic.goto(`${project}/planning`);
      await expect(ppic.getByText('Draft · versi 2')).toBeVisible();

      await setWeight('4', '15');
      await setWeight('5', '5');
      const sub = await rowAction(ppic, '6', 'Sub');
      await sub.getByRole('textbox', { name: 'Nama Sub-pekerjaan' }).fill('Pemipaan dan panel kontrol');
      await submitDialog(ppic, sub, 'Simpan');
      await expect(planningRow(ppic, '6.1')).toContainText('Pemipaan dan panel kontrol');
      await finalizePlanning(ppic);

      await teknis.goto(project);
      await openTab(teknis, 'Tahap');
      await expectProgress(teknis, 35, 6, LEAVES);
      await expect(stageBox(teknis, '4')).toHaveAttribute('aria-checked', 'true');
    });

    await test.step('Bulan 3: MEP, finishing, dan uji coba selesai; BAST I membuka tagihan serah terima', async () => {
      await clock.goToDay(80);
      await check(['5', '6.1', '7.1', '7.2', '7.3', '7.4']);
      await expectProgress(teknis, 75, 12, LEAVES);
      await expectTerm(finance, order, 'Serah Terima I', 'Menunggu');

      await clock.goToDay(88);
      await signedBast(teknis, project, 'BAST I', EMPLOYEES.teknisKonstruksi);
      await check(['8', '9']);
      await expectProgress(teknis, 90, 14, LEAVES);
      await bill('Serah Terima I', 499_500_000);
      await expectTerm(finance, order, 'Retensi', 'Menunggu');
      await expect(finance.getByRole('link', { name: 'Buat Invoice' })).toHaveCount(0);
    });

    await test.step('Bulan 4: masa pemeliharaan berakhir, BAST II, retensi cair, SO selesai', async () => {
      await clock.goToDay(119);
      await check(['10']);
      await expectTerm(finance, order, 'Retensi', 'Menunggu');
      await signedBast(teknis, project, 'BAST II', EMPLOYEES.teknisKonstruksi);
      await check(['11']);
      await expectProgress(teknis, 100, 16, LEAVES);
      await expectStatus(finance, order, 'Status Order', 'Berjalan');
      await bill('Retensi', 55_500_000);
      await expectStatus(ppic, project, 'Status', 'Selesai');
      await expectStatus(finance, order, 'Status Order', 'Selesai');
    });
  } finally {
    await clock.reset();
    await roles.close();
  }
});
