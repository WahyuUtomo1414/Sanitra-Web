import { expect, test } from '@playwright/test';
import { approvedOrder, openTab, rolePage } from '../helpers/project-helpers';
import {
  COMPACT_ORDER, addDays, constructionPeriod, createPlanningProject, displayDate, dragBar, drawSchedule, expectProgress,
  finalizePlanning, ganttAction, ganttRow, planningRow, reorderRow, showPlanningView, submitDialog,
} from '../helpers/konstruksi-helpers';

// Planning Konstruksi: tabel + Gantt dalam satu card (docs/task/konstruksi-bertingkat paket 03, 06, 08).
// Memakai tipe kecil "Konstruksi Ringkas E2E" (4 tahap, 5 baris dijadwalkan) agar semua kasus tercakup dengan
// sedikit data. Session `page` = Teknis; PPIC (ManagePlanning) menyusun planning.

test.describe('Planning Konstruksi bertingkat', () => {
  test.beforeEach(({}, info) => test.skip(info.project.name !== 'chromium-teknis-konstruksi'));
  test.describe.configure({ timeout: 300_000 });

  test('Gantt: sorot baris, kelola lewat menu ⋯, seret tanggal, lalu finalisasi', async ({ page, browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, COMPACT_ORDER);
      const project = await createPlanningProject(ppic, order.url);
      const { start } = constructionPeriod();

      // Draft dari master, tanpa tanggal: tidak ada isi tanggal otomatis (08 §8.6).
      await expect(ppic.getByText('Draft · versi 1')).toBeVisible();
      for (const [number, name] of [['1', 'Persiapan'], ['1.1', 'Personel'], ['1.2', 'Peralatan'], ['2', 'Pekerjaan Utama'], ['3', 'BAST I'], ['4', 'BAST II']]) {
        await expect(ganttRow(ppic, number)).toContainText(name);
      }
      await expect(ganttRow(ppic, '1.1')).toContainText('10%');
      await expect(ppic.getByText('4 tahap, 2 sub-pekerjaan')).toBeVisible();
      await expect(ppic.getByText('5 pekerjaan belum dijadwalkan')).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Susun Jadwal Otomatis' })).toHaveCount(0);
      await expect(ppic.getByText('Belum bisa difinalisasi')).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Finalisasi', exact: true })).toHaveCount(0);

      // Klik nama tahap menyorot barisnya sampai ujung kanan grafik; klik lagi mematikan.
      await ganttRow(ppic, '1.1').getByRole('button', { name: 'Personel', exact: true }).click();
      await expect(ganttRow(ppic, '1.1')).toHaveClass(/is-selected/);
      await ganttRow(ppic, '1.1').getByRole('button', { name: 'Personel', exact: true }).click();
      await expect(ganttRow(ppic, '1.1')).not.toHaveClass(/is-selected/);

      // Menu ⋯: tahap tanpa sub mendapat sub pertama (bobot pindah ke sub), lalu sub kedua dihapus lagi.
      let dialog = await ganttAction(ppic, '2', 'Tambah sub-pekerjaan');
      await expect(dialog.getByRole('heading', { name: 'Tambah sub-pekerjaan: 2 Pekerjaan Utama' })).toBeVisible();
      await dialog.getByRole('textbox', { name: 'Nama Sub-pekerjaan' }).fill('Galian');
      await submitDialog(ppic, dialog, 'Simpan');
      await expect(ganttRow(ppic, '2.1')).toContainText('Galian');
      await expect(ganttRow(ppic, '2.1')).toContainText('60%');
      dialog = await ganttAction(ppic, '2', 'Tambah sub-pekerjaan');
      await dialog.getByRole('textbox', { name: 'Nama Sub-pekerjaan' }).fill('Sementara');
      await submitDialog(ppic, dialog, 'Simpan');
      await expect(ganttRow(ppic, '2.1')).toContainText('30%');
      dialog = await ganttAction(ppic, '2.2', 'Hapus');
      await expect(dialog.getByRole('heading', { name: 'Hapus sub-pekerjaan Sementara?' })).toBeVisible();
      await submitDialog(ppic, dialog, /Hapus/);
      await expect(ganttRow(ppic, '2.2')).toHaveCount(0);
      await expect(ppic.getByText('4 tahap, 3 sub-pekerjaan')).toBeVisible();

      // Isi tanggal dengan klik lalu seret di baris kosong. Tanggal tahap induk = rentang sub-pekerjaannya.
      await drawSchedule(ppic, '1.1', 0, 2);
      await expect(ganttRow(ppic, '1.1')).toContainText('3 hari');
      await drawSchedule(ppic, '1.2', 3, 4);
      await drawSchedule(ppic, '2.1', 5, 9);
      await drawSchedule(ppic, '3', 10, 10);
      await expect(ppic.getByText('1 pekerjaan belum dijadwalkan')).toBeVisible();

      // Geser badan bar, tarik ujung kiri, dan tarik ujung kanan.
      await dragBar(ppic, '2.1', 'move', 1);
      await dragBar(ppic, '1.2', 'start', -1);
      await dragBar(ppic, '1.1', 'end', 1);
      await expect(ganttRow(ppic, '1.1')).toContainText('4 hari');
      await expect(ganttRow(ppic, '1.2')).toContainText('3 hari');

      // Pindah urutan sub-pekerjaan: seret nama ke atas saudaranya, lalu seret bar ke bawah (kembali ke urutan semula).
      await reorderRow(ppic, '1.2', '1.1', 'before', 'name');
      await expect(ganttRow(ppic, '1.1')).toContainText('Peralatan');
      await expect(ganttRow(ppic, '1.1')).toContainText('3 hari');
      await expect(ganttRow(ppic, '1.2')).toContainText('Personel');
      await reorderRow(ppic, '1.1', '1.2', 'after', 'bar');
      await expect(ganttRow(ppic, '1.1')).toContainText('Personel');
      await expect(ganttRow(ppic, '1.2')).toContainText('Peralatan');
      await expect(ganttRow(ppic, '1.1')).toContainText('4 hari');

      // Isi tanggal lewat modal Ubah (date picker Filament, bukan kalender bawaan browser).
      dialog = await ganttAction(ppic, '4', 'Ubah tahap');
      await expect(dialog.getByRole('heading', { name: /Ubah Tahap 4 · BAST II/ })).toBeVisible();
      await dialog.getByRole('textbox', { name: 'Catatan' }).fill('Serah terima akhir');
      await submitDialog(ppic, dialog, /Simpan/);
      await drawSchedule(ppic, '4', 11, 11);

      // Semua terjadwal → siap difinalisasi. Cek tanggal hasil seret di tampilan Tabel.
      await expect(ppic.getByText('Siap difinalisasi')).toBeVisible();
      await showPlanningView(ppic, 'Tabel');
      await expect(planningRow(ppic, '1.1')).toContainText(displayDate(start));
      await expect(planningRow(ppic, '1.1')).toContainText(displayDate(addDays(start, 3)));
      await expect(planningRow(ppic, '1.2')).toContainText(displayDate(addDays(start, 2)));
      await expect(planningRow(ppic, '2.1')).toContainText(displayDate(addDays(start, 6)));
      await expect(planningRow(ppic, '2.1')).toContainText(displayDate(addDays(start, 10)));
      await expect(planningRow(ppic, '4')).toContainText('Serah terima akhir');
      await showPlanningView(ppic, 'Gantt');

      await finalizePlanning(ppic);
      await expect(ppic).toHaveURL(project);

      // Tahap pelaksanaan: 5 baris daun (1.1, 1.2, 2.1, 3, 4).
      await openTab(ppic, 'Tahap');
      await expectProgress(ppic, 0, 0, 5);

      // Planning Final mode baca: tanpa tambah tahap, menu ⋯, dan seret; PPIC hanya bisa membuat revisi.
      await ppic.goto(project + '/planning');
      await expect(ppic.getByText('Final · versi 1')).toBeVisible();
      await expect(ppic.getByRole('button', { name: 'Tahap', exact: true })).toHaveCount(0);
      await expect(ppic.locator('.sanitra-gantt-dots')).toHaveCount(0);
      await expect(ppic.locator('.sanitra-gantt-bar.is-draggable')).toHaveCount(0);
      await expect(ppic.getByRole('button', { name: 'Finalisasi', exact: true })).toHaveCount(0);
      await expect(ppic.getByRole('button', { name: 'Buat Revisi', exact: true })).toBeVisible();

      // Role tanpa ManagePlanning: bisa membuka planning, tanpa tombol kelola.
      for (const viewer of [marketing, page]) {
        await viewer.goto(project + '/planning');
        await expect(ganttRow(viewer, '1.1')).toContainText('Personel');
        await expect(viewer.getByRole('button', { name: 'Buat Revisi', exact: true })).toHaveCount(0);
        await expect(viewer.locator('.sanitra-gantt-dots')).toHaveCount(0);
      }
    } finally {
      await Promise.all([marketing, ppic].map((role) => role.context().close()));
    }
  });

  test('planning Draft belum punya tahap pelaksanaan', async ({ browser }) => {
    const marketing = await rolePage(browser, 'marketing');
    const ppic = await rolePage(browser, 'ppic');

    try {
      const order = await approvedOrder(marketing, COMPACT_ORDER);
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
