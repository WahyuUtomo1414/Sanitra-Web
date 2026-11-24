<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\ProjectCategory;
use App\Models\MsTermHd;
use App\Services\Shared\GenerateCodeService;
use Illuminate\Database\Seeder;

/**
 * Template Termin awal: 2 Konsultan dan 2 Konstruksi (docs/task/termin/README.md §6).
 * Idempoten berdasarkan nama template; template yang sudah ada tidak diubah.
 */
class TermSeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, category: ProjectCategory, notes: string, details: array<int, array{0: string, 1: int, 2: int, 3: bool}>}>
     */
    private const TEMPLATES = [
        [
            'name' => 'Konsultan DP 30 / Pelunasan 70',
            'category' => ProjectCategory::Konsultan,
            'notes' => 'Uang muka saat project dimulai, pelunasan setelah pekerjaan selesai.',
            'details' => [
                ['Uang Muka', 30, 0, false],
                ['Pelunasan', 70, 100, false],
            ],
        ],
        [
            'name' => 'Konsultan DP 30 / Progres 40 / Pelunasan 30',
            'category' => ProjectCategory::Konsultan,
            'notes' => 'Uang muka, termin progres di 50%, pelunasan setelah selesai.',
            'details' => [
                ['Uang Muka', 30, 0, false],
                ['Progres', 40, 50, false],
                ['Pelunasan', 30, 100, false],
            ],
        ],
        [
            'name' => 'Konstruksi DP 20 / 40 / 35 / Retensi 5',
            'category' => ProjectCategory::Konstruksi,
            'notes' => 'Retensi 5% ditagih setelah BAST II (progres 100%).',
            'details' => [
                ['Uang Muka', 20, 0, false],
                ['Progres 1', 40, 50, false],
                ['Progres 2', 35, 90, false],
                ['Retensi', 5, 100, true],
            ],
        ],
        [
            'name' => 'Konstruksi DP 30 / 65 / Retensi 5',
            'category' => ProjectCategory::Konstruksi,
            'notes' => 'Retensi 5% ditagih setelah BAST II (progres 100%).',
            'details' => [
                ['Uang Muka', 30, 0, false],
                ['Progres', 65, 90, false],
                ['Retensi', 5, 100, true],
            ],
        ],
    ];

    public function run(GenerateCodeService $generateCode): void
    {
        foreach (self::TEMPLATES as $definition) {
            if (MsTermHd::withTrashed()->where('name', $definition['name'])->exists()) {
                continue;
            }

            $template = MsTermHd::create([
                'code' => $generateCode->next(AutoCodePrefix::MsTerm),
                'name' => $definition['name'],
                'category' => $definition['category'],
                'notes' => $definition['notes'],
                'active' => true,
            ]);

            foreach ($definition['details'] as $index => [$termName, $percentage, $threshold, $isRetention]) {
                $template->details()->create([
                    'sequence' => $index + 1,
                    'term_name' => $termName,
                    'percentage' => $percentage,
                    'progress_threshold' => $threshold,
                    'is_retention' => $isRetention,
                ]);
            }
        }
    }
}
