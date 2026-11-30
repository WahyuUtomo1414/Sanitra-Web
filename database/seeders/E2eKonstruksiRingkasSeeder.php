<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\ProjectCategory;
use App\Models\MsCompany;
use App\Models\MsProjectType;
use App\Models\MsProjectWorkflow;

/**
 * Tipe project Konstruksi kecil khusus E2E (docs/task/konstruksi-bertingkat/08 "Data uji E2E"). Hanya dijalankan
 * oleh tests/e2e/start-server.sh, tidak lewat DatabaseSeeder, sehingga tidak masuk data lokal atau produksi.
 *
 * 4 tahap, 5 baris dijadwalkan: tahap induk dengan 2 sub, tahap tanpa sub, dan dua tahap BAST.
 */
class E2eKonstruksiRingkasSeeder extends SanitraSeeder
{
    public const TYPE_NAME = 'Konstruksi Ringkas E2E';

    /** @var list<array{0: string, 1: int, 2: list<string>}> */
    private const STAGES = [
        ['Persiapan', 20, ['Personel', 'Peralatan']],
        ['Pekerjaan Utama', 60, []],
        ['BAST I', 10, []],
        ['BAST II', 10, []],
    ];

    public function run(): void
    {
        $type = $this->coded(MsProjectType::class, AutoCodePrefix::MsProjectType,
            ['name' => self::TYPE_NAME, 'company_id' => MsCompany::findOrFail(1)->id],
            ['active' => true, 'category' => ProjectCategory::Konstruksi]);

        $sequence = 0;
        foreach (self::STAGES as [$name, $weight, $subStages]) {
            $stage = $this->workflow($type, ++$sequence, null, $name, $weight);

            foreach ($subStages as $subStage) {
                $this->workflow($type, ++$sequence, $stage, $subStage, 0);
            }
        }
    }

    private function workflow(MsProjectType $type, int $sequence, ?MsProjectWorkflow $parent, string $name, int $weight): MsProjectWorkflow
    {
        return MsProjectWorkflow::query()->updateOrCreate(
            ['type_id' => $type->id, 'sequence' => $sequence],
            ['parent_id' => $parent?->id, 'name' => $name, 'work_detail' => [], 'progress_weight' => $weight, 'active' => true],
        );
    }
}
