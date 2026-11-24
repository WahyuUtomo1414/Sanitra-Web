<?php

namespace Database\Seeders;

use App\Enums\ServiceChecklistSection;
use App\Models\MsServiceChecklistHd;
use Illuminate\Database\Seeder;

/**
 * Master daftar pekerjaan IPAL dari template Excel Lembar Kerja Harian Sanitra (9 grup, 25 pekerjaan).
 * Idempoten: grup dikenali dari bagian + nama, pekerjaan dari grup + nama. Data yang sudah ada tidak ditimpa.
 */
class ServiceChecklistSeeder extends Seeder
{
    /**
     * @var array<int, array{section: ServiceChecklistSection, group: string, single: bool, tasks: array<int, string>}>
     */
    private const GROUPS = [
        ['section' => ServiceChecklistSection::A, 'group' => 'Bak Influent', 'single' => false, 'tasks' => [
            'Pembersihan Grease Trap',
            'Pembersihan Screen',
        ]],
        ['section' => ServiceChecklistSection::A, 'group' => 'Bak Equalisasi', 'single' => false, 'tasks' => [
            'Pemeriksaan Kerataan Pengadukan',
            'Pembersihan dari kotoran/sampah',
        ]],
        ['section' => ServiceChecklistSection::A, 'group' => 'Bak Aerasi', 'single' => false, 'tasks' => [
            'Pemeriksaan diffuser dan kerataan aerasi',
            'Pemeriksaan pH',
            'Pemeriksaan warna air',
        ]],
        ['section' => ServiceChecklistSection::A, 'group' => 'Bak Sedimentasi', 'single' => false, 'tasks' => [
            'Pembersihan dari kotoran/sampah',
            'Pemeriksaan air lift (sirkulasi lumpur)',
        ]],
        ['section' => ServiceChecklistSection::A, 'group' => 'Bak Effluent', 'single' => false, 'tasks' => [
            'Pemeriksaan pH',
            'Pemeriksaan Debit',
            'Pengecekan Chemical',
        ]],
        ['section' => ServiceChecklistSection::B, 'group' => 'Blower', 'single' => false, 'tasks' => [
            'Pemeriksaan level oli',
            'Pemeriksaan grease',
            'Pemeriksaan kekencangan V-Belt',
            'Pemeriksaan pulley & baut',
            'Pembersihan slincer & filter',
            'Pemeriksaan kondisi motor',
        ]],
        ['section' => ServiceChecklistSection::B, 'group' => 'Pompa', 'single' => false, 'tasks' => [
            'Pemeriksaan automatic WLC',
            'Pemeriksaan impeler',
            'Pembersihan pompa',
        ]],
        ['section' => ServiceChecklistSection::B, 'group' => 'Panel', 'single' => false, 'tasks' => [
            'Pemeriksaan kondisi panel',
            'Pemeriksaan circuit, wiring & relay',
            'Pengecekan amper & voltage',
        ]],
        ['section' => ServiceChecklistSection::C, 'group' => 'Analisa Lab (Outlet IPAL)', 'single' => true, 'tasks' => [
            'Analisa Lab (Outlet IPAL)',
        ]],
    ];

    /** Petunjuk pengisian untuk pekerjaan yang hasilnya berupa nilai ukur. */
    private const TASK_NOTES = [
        'Pemeriksaan pH' => 'Tulis nilai pH di Keterangan.',
        'Pemeriksaan Debit' => 'Tulis nilai debit di Keterangan.',
        'Analisa Lab (Outlet IPAL)' => 'Tulis hasil analisa lab di Keterangan dan lampirkan foto bila ada.',
    ];

    public function run(): void
    {
        $sequencePerSection = [];

        foreach (self::GROUPS as $definition) {
            $section = $definition['section']->value;
            $sequencePerSection[$section] = ($sequencePerSection[$section] ?? 0) + 1;

            $group = MsServiceChecklistHd::withTrashed()->firstOrCreate(
                ['section' => $section, 'group_name' => $definition['group']],
                ['sequence' => $sequencePerSection[$section], 'is_single_row' => $definition['single'], 'active' => true],
            );

            foreach ($definition['tasks'] as $index => $taskName) {
                $group->details()->withTrashed()->firstOrCreate(
                    ['task_name' => $taskName],
                    ['sequence' => $index + 1, 'notes' => self::TASK_NOTES[$taskName] ?? null, 'active' => true],
                );
            }
        }
    }
}
