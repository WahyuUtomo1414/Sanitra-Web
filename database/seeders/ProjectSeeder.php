<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\ProjectCategory;
use App\Models\MsCompany;
use App\Models\MsProjectType;
use App\Models\MsProjectWorkflow;

class ProjectSeeder extends SanitraSeeder
{
    private const OBSOLETE_TYPES = [
        'Instalasi Pengolahan Air Limbah (IPAL)',
        'Perizinan Lingkungan',
        'TPS Limbah B3',
        'Pest Control Gedung',
        'Pengadaan Bahan dan Peralatan IPAL',
        'Kontraktor',
        'Service dan Maintenance',
    ];

    private const TYPES = [
        'Konsultan' => [
            ['Pembentukan Tim', 5, ['Penunjukan PIC dan anggota tim', 'Pembagian tugas tiap anggota', 'Penyusunan jadwal kerja']],
            ['Pengumpulan Data / Pemberkasan', 10, ['Pengumpulan data teknis dari klien', 'Pengumpulan dokumen legal dan perizinan', 'Pemeriksaan kelengkapan berkas']],
            ['Public Hearing', 10, ['Undangan dan sosialisasi kepada masyarakat terdampak', 'Pelaksanaan konsultasi publik', 'Berita acara dan dokumentasi kegiatan']],
            ['Penyusunan Draf', 20, ['Pengolahan data dan hasil survei', 'Penyusunan draf dokumen', 'Penyusunan lampiran pendukung']],
            ['Pemeriksaan Draf', 10, ['Pemeriksaan internal draf dokumen', 'Konfirmasi isi dokumen kepada klien', 'Perbaikan hasil pemeriksaan internal']],
            ['Submit ke Dinas', 10, ['Pengajuan dokumen ke dinas terkait', 'Pencatatan tanda terima pengajuan']],
            ['Pemeriksaan Administrasi', 10, ['Pemeriksaan kelengkapan administrasi oleh dinas', 'Pemenuhan kekurangan berkas']],
            ['Sidang', 10, ['Penjadwalan sidang bersama dinas', 'Pemaparan dokumen di hadapan tim teknis', 'Pencatatan notulen sidang']],
            ['Perbaikan', 10, ['Perbaikan dokumen sesuai notulen sidang', 'Pengajuan ulang hasil perbaikan']],
            ['Selesai / Penyerahan Akhir', 5, ['Penerbitan persetujuan dari dinas', 'Penyerahan dokumen final kepada klien']],
        ],
        // Dari sketsa klien "Work flow konstruksi" (9 November 2026); bobot nilai awal disetujui 21 November 2026.
        // Elemen ke-4 = sub-pekerjaan (bobotnya dibagi rata dari tahap, disimpan 0), lihat docs/task/konstruksi-bertingkat.
        'Konstruksi' => [
            ['Mobilisasi', 5, [], ['Personel', 'Peralatan']],
            ['Persiapan', 5, [], ['Pembuatan bedeng', 'Pembuatan penutup proyek']],
            ['Galian Tanah', 10, []],
            ['Bekisting & Pembesian', 15, []],
            ['Coring', 5, []],
            ['Instalasi MEP', 20, []],
            ['Finishing', 15, [], ['Plester', 'Aci', 'Cat / water proofing', 'Pemasangan manhole']],
            ['Test & Commissioning', 10, []],
            ['BAST I', 5, ['Serah terima pertama']],
            ['Masa Pemeliharaan', 5, []],
            ['BAST II', 5, ['Serah terima akhir']],
        ],
        // Support Service tidak memakai tahap: pekerjaan dijalankan lewat kontrak, periode, dan LKH.
        'Support Service' => [],
    ];

    private const CATEGORIES = [
        'Konsultan' => ProjectCategory::Konsultan,
        'Konstruksi' => ProjectCategory::Konstruksi,
        'Support Service' => ProjectCategory::SupportService,
    ];

    public function run(): void
    {
        $company = MsCompany::findOrFail(1);

        foreach (MsProjectType::withTrashed()->where('company_id', $company->id)->whereIn('name', self::OBSOLETE_TYPES)->get() as $obsoleteType) {
            $obsoleteType->workflows()->withTrashed()->forceDelete();
            $obsoleteType->forceDelete();
        }

        foreach (self::TYPES as $name => $steps) {
            $type = $this->coded(MsProjectType::class, AutoCodePrefix::MsProjectType,
                ['name' => $name, 'company_id' => $company->id],
                ['active' => true]);
            // Alur kerja hanya diisi bila masih kosong: nilai yang sudah ada bisa
            // terkunci (tipe sudah dipakai) atau sudah dipilih Admin.
            if ($type->category === null) {
                $type->update(['category' => self::CATEGORIES[$name]]);
            }

            $sequence = 0;
            foreach ($steps as $step) {
                [$stepName, $weight, $workDetail] = $step;
                $stage = $this->seedWorkflow($type, ++$sequence, null, $stepName, $weight, $workDetail);

                foreach ($step[3] ?? [] as $subStageName) {
                    $this->seedWorkflow($type, ++$sequence, $stage, $subStageName, 0, []);
                }
            }

            MsProjectWorkflow::query()->where('type_id', $type->id)
                ->where('sequence', '>', $sequence)->get()->each->delete();
        }
    }

    /**
     * @param  list<string>  $workDetail
     */
    private function seedWorkflow(MsProjectType $type, int $sequence, ?MsProjectWorkflow $parent, string $name, int $weight, array $workDetail): MsProjectWorkflow
    {
        $workflow = MsProjectWorkflow::withTrashed()
            ->firstOrNew(['type_id' => $type->id, 'sequence' => $sequence]);

        $workflow->fill([
            'parent_id' => $parent?->id,
            'name' => $name,
            'description' => 'Contoh alur kerja; sesuaikan dengan SOP proyek.',
            'work_detail' => $workDetail,
            'progress_weight' => $weight,
            'active' => true,
        ]);
        $workflow->deleted_at = null;
        $workflow->save();

        return $workflow;
    }
}
