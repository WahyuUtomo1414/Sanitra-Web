import { expect, test } from '@playwright/test';
import { approvedOrder, openTab, rolePage } from '../helpers/project-helpers';
import {
  SEEDED_TREE, CONSTRUCTION_ORDER, addDays, constructionPeriod, createPlanningProject, displayDate, expectProgress, fillEmptyDates,
  finalizePlanning, isoDate, planningRow, rowAction, submitDialog,
} from '../helpers/konstruksi-helpers';

// Planning Konstruksi bertingkat (docs/task/konstruksi-bertingkat paket 03 dan 06). Session `page` = Teknis;
// PPIC (ManagePlanning) menyusun planning.

test.describe('Planning Konstruksi bertingkat', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis'));
  test.describe.configure({ timeout: 300_000 });

  test('draft dari master, tambah/ubah/hapus sub-pekerjaan, isi tanggal, lalu finalisasi', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createPlanningProject(ppic, order.url);

      // Planning Draft v1 menyalin tahap dan sub-pekerjaan master dengan nomor 1 / 1.1.
      await expect(ppic.getByText('Draft · versi 1')).toBeVisible();
      for (const [number, name] of SEEDED_TREE) {
        await expect(planningRow(ppic, number)).toContainText(name);
      }
      await expect(ppic.getByText('11 tahap, 8 sub-pekerjaan')).toBeVisible();
      // Bobot tahap Mobilisasi 5% dibagi rata ke 2 sub-pekerjaan.
      await expect(planningRow(ppic, '1.1')).toContainText('2,5%');
      await expect(planningRow(ppic, '7.1')).toContainText('3,75%');
      await expect(ppic.getByText('Belum bisa difinalisasi')).toBeVisible();
      await expect(ppic.getByText(/belum punya tanggal\./)).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Finalisasi', exact: true })).toHaveCount(0);

      // Tahap tanpa sub mendapat sub pertama: bobotnya pindah ke sub itu.
      let dialog = await rowAction(ppic, '3', 'Sub');
      await expect(dialog.getByRole('heading', { name: 'Tambah sub-pekerjaan: 3 Galian Tanah' })).toBeVisible();
      await dialog.getByRole('textbox', { name: 'Nama Sub-pekerjaan' }).fill('Galian manual');
      await submitDialog(ppic, dialog, 'Simpan');
      await expect(ppic.getByText('Sub-pekerjaan ditambahkan.').last()).toBeVisible();
      await expect(planningRow(ppic, '3.1')).toContainText('Galian manual');
      await expect(planningRow(ppic, '3.1')).toContainText('10%');
      await expect(planningRow(ppic, '3')).toContainText('1 sub-pekerjaan');
      await expect(ppic.getByText('11 tahap, 9 sub-pekerjaan')).toBeVisible();

      // Total bobot ≠ 100: draft tetap tersimpan, daftar masalah menyebut totalnya.
      dialog = await rowAction(ppic, '5', /Ubah/);
      await dialog.getByRole('spinbutton', { name: 'Bobot' }).fill('10');
      await submitDialog(ppic, dialog, /Simpan/);
      await expect(ppic.getByText('Total bobot 105%, harus 100%.')).toBeVisible();
      dialog = await rowAction(ppic, '5', /Ubah/);
      await dialog.getByRole('spinbutton', { name: 'Bobot' }).fill('5');
      await submitDialog(ppic, dialog, /Simpan/);
      await expect(ppic.getByText('Total bobot 105%, harus 100%.')).toHaveCount(0);

      // Hapus sub-pekerjaan terakhir Finishing: sisa 3 sub, bobot dibagi 3.
      dialog = await rowAction(ppic, '7.4', /Hapus/);
      await expect(dialog.getByRole('heading', { name: 'Hapus sub-pekerjaan Pemasangan manhole?' })).toBeVisible();
      await submitDialog(ppic, dialog, /Hapus/);
      await expect(planningRow(ppic, '7.4')).toHaveCount(0);
      await expect(planningRow(ppic, '7.1')).toContainText('5%');

      // Susun jadwal otomatis → siap difinalisasi. Tanggal tahap induk = rentang sub-pekerjaannya.
      await fillEmptyDates(ppic);
      await expect(planningRow(ppic, '1.1')).not.toContainText('Belum diisi');
      await expect(planningRow(ppic, '7')).not.toContainText('Belum diisi');

      // Jadwal otomatis berurutan: Personel (2,5% dari 21 hari) mulai di tanggal mulai project.
      const { start } = constructionPeriod();
      await expect(planningRow(ppic, '1.1')).toContainText(displayDate(start));

      // Gantt: ketik tanggal Selesai sub-pekerjaan langsung di grid jadwal.
      const gantt = ppic.getByLabel('Selesai Personel', { exact: true });
      const response = ppic.waitForResponse((r) => r.url().includes('/livewire') && r.request().method() === 'POST');
      await gantt.fill(isoDate(addDays(start, 2)));
      await gantt.dispatchEvent('change');
      await response;
      await expect(planningRow(ppic, '1.1')).toContainText(displayDate(addDays(start, 2)));

      await finalizePlanning(ppic);
      await expect(ppic).toHaveURL(project);

      // Tahap pelaksanaan terbentuk bertingkat: 15 baris daun (16 − 1 dihapus; Galian Tanah kini lewat 3.1).
      await openTab(ppic, 'Tahap');
      await expectProgress(ppic, 0, 0, 15);
      await expect(planningRow(ppic, '3.1')).toContainText('Galian manual');
      await expect(planningRow(ppic, '7.4')).toHaveCount(0);

      // Planning Final read-only; PPIC hanya bisa membuat revisi.
      await ppic.goto(project + '/planning');
      await expect(ppic.getByText('Final · versi 1')).toBeVisible();
      for (const hidden of ['Tambah Tahap', 'Susun Jadwal Otomatis', 'Finalisasi']) {
        await expect(ppic.getByRole('button', { name: hidden, exact: true })).toHaveCount(0);
      }
      await expect(planningRow(ppic, '1').getByRole('button', { name: 'Sub' })).toHaveCount(0);
      await expect(ppic.getByRole('button', { name: 'Buat Revisi', exact: true })).toBeVisible();

      // Role tanpa ManagePlanning: bisa membuka planning, tanpa tombol kelola.
      for (const viewer of [marketing, page]) {
        await viewer.goto(project + '/planning');
        await expect(planningRow(viewer, '1.1')).toContainText('Personel');
        await expect(viewer.getByRole('button', { name: 'Buat Revisi', exact: true })).toHaveCount(0);
        await expect(viewer.getByRole('button', { name: 'Tambah Tahap', exact: true })).toHaveCount(0);
      }
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('planning Draft belum punya tahap pelaksanaan', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, CONSTRUCTION_ORDER);
      const project = await createPlanningProject(ppic, order.url);

      await ppic.goto(project);
      await openTab(ppic, 'Tahap');
      await expect(ppic.getByText('Belum ada tahap pelaksanaan')).toBeVisible();
      await expect(ppic.getByRole('link', { name: 'Buka Planning' })).toBeVisible();
      await expect(ppic.getByRole('link', { name: 'Kurva S' })).toHaveCount(0);
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });
});
