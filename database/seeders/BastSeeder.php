<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\ProjectCategory;
use App\Models\MsBastItem;
use App\Models\MsBastTemplate;
use App\Models\MsProjectType;

/**
 * Contoh awal butir dan template BAST. Isi final disiapkan Sanitra lewat master data (Penawaran Tambahan
 * SQ/2026/11/0001). Idempoten: butir dikenali dari teksnya, template dari kodenya; data yang ada tidak ditimpa.
 */
class BastSeeder extends SanitraSeeder
{
    /** @var array<string, array{photo: bool}> */
    private const ITEMS = [
        'Seluruh pekerjaan telah selesai sesuai lingkup pekerjaan.' => ['photo' => false],
        'Unit / peralatan berfungsi normal saat uji coba.' => ['photo' => true],
        'Area kerja telah dibersihkan dari sisa material.' => ['photo' => true],
        'Pelatihan operasional telah diberikan kepada petugas pemilik.' => ['photo' => false],
        'Dokumen pendukung (gambar terpasang, manual operasi) telah diserahkan.' => ['photo' => false],
        'Masa pemeliharaan telah selesai tanpa kerusakan yang belum diperbaiki.' => ['photo' => false],
        'Laporan hasil pekerjaan telah diserahkan dan disetujui pemberi kerja.' => ['photo' => false],
    ];

    /**
     * Butir per template: teks butir => wajib. `type` = nama tipe project di ProjectSeeder; satu tipe boleh
     * punya beberapa template.
     *
     * @var array<string, array{type: string, category: ProjectCategory, name: string, title: string, items: array<string, bool>}>
     */
    private const TEMPLATES = [
        'BAST-I' => ['type' => ProjectSeeder::KONSTRUKSI, 'category' => ProjectCategory::Konstruksi, 'name' => 'BAST I', 'title' => 'Berita Acara Serah Terima Pekerjaan I', 'items' => [
            'Seluruh pekerjaan telah selesai sesuai lingkup pekerjaan.' => true,
            'Unit / peralatan berfungsi normal saat uji coba.' => true,
            'Area kerja telah dibersihkan dari sisa material.' => true,
            'Pelatihan operasional telah diberikan kepada petugas pemilik.' => false,
        ]],
        'BAST-II' => ['type' => ProjectSeeder::KONSTRUKSI, 'category' => ProjectCategory::Konstruksi, 'name' => 'BAST II', 'title' => 'Berita Acara Serah Terima Pekerjaan II', 'items' => [
            'Masa pemeliharaan telah selesai tanpa kerusakan yang belum diperbaiki.' => true,
            'Unit / peralatan berfungsi normal saat uji coba.' => true,
            'Dokumen pendukung (gambar terpasang, manual operasi) telah diserahkan.' => true,
        ]],
        'BAST-KONSULTAN' => ['type' => ProjectSeeder::KONSULTAN, 'category' => ProjectCategory::Konsultan, 'name' => 'BAST Pekerjaan Konsultan', 'title' => 'Berita Acara Serah Terima Pekerjaan', 'items' => [
            'Seluruh pekerjaan telah selesai sesuai lingkup pekerjaan.' => true,
            'Laporan hasil pekerjaan telah diserahkan dan disetujui pemberi kerja.' => true,
        ]],
    ];

    public function run(): void
    {
        $itemIds = collect(self::ITEMS)->map(fn (array $item, string $question): int => $this->coded(
            MsBastItem::class, AutoCodePrefix::MsBastItem, ['question' => $question], ['allow_photo' => $item['photo'], 'active' => true],
        )->id);

        foreach (self::TEMPLATES as $code => $definition) {
            $projectTypeId = $this->projectTypeId($definition['type'], $definition['category']);
            $template = MsBastTemplate::withTrashed()->firstOrCreate(['code' => $code], [
                'name' => $definition['name'],
                'project_type_id' => $projectTypeId,
                'document_title' => $definition['title'],
                'active' => true,
            ]);

            // Template lama tanpa tipe tidak lagi ditawarkan; lengkapi tipenya tanpa menimpa isian lain.
            if ($template->project_type_id === null && $projectTypeId !== null) {
                $template->update(['project_type_id' => $projectTypeId]);
            }

            if ($template->details()->withTrashed()->exists()) {
                continue;
            }

            $sequence = 0;
            foreach ($definition['items'] as $question => $required) {
                $template->details()->create([
                    'bast_item_id' => $itemIds[$question],
                    'sequence' => ++$sequence,
                    'is_required' => $required,
                    'allow_photo' => self::ITEMS[$question]['photo'],
                    'active' => true,
                ]);
            }
        }
    }

    /** Tipe project menurut nama di ProjectSeeder, atau tipe aktif pertama dengan kategori yang sama. */
    private function projectTypeId(string $name, ProjectCategory $category): ?int
    {
        return MsProjectType::query()->where('name', $name)->value('id')
            ?? MsProjectType::query()->where('active', true)->where('category', $category->value)->orderBy('id')->value('id');
    }
}
