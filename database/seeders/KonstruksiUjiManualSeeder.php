<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\ProjectCategory;
use App\Models\MsCompany;
use App\Models\MsProjectType;
use App\Models\MsProjectWorkflow;

/**
 * Tipe project Konstruksi kecil untuk uji manual di browser: 5 tahap induk, 3 di antaranya punya 3-5 sub-pekerjaan.
 * Dijalankan manual (`php artisan db:seed --class=KonstruksiUjiManualSeeder`), tidak lewat DatabaseSeeder.
 * Aman dijalankan ulang (updateOrCreate).
 */
class KonstruksiUjiManualSeeder extends SanitraSeeder
{
    public const TYPE_NAME = 'Konstruksi Uji Manual';

    /** @var list<array{0: string, 1: int, 2: list<string>}> */
    private const STAGES = [
        ['Persiapan', 20, ['Personel', 'Peralatan', 'Pembuatan bedeng', 'Pembuatan penutup proyek']],
        ['Pekerjaan Struktur', 30, ['Galian tanah', 'Pondasi', 'Bekisting', 'Pembesian', 'Pengecoran']],
        ['Pekerjaan Finishing', 30, ['Plester', 'Aci', 'Cat']],
        ['Test & Commissioning', 10, []],
        ['BAST', 10, []],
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
