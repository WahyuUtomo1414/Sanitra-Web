<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Models\MsBastItem;
use App\Models\MsBastTemplate;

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
     * Butir per template: teks butir => wajib.
     *
     * @var array<string, array{name: string, title: string, items: array<string, bool>}>
     */
    private const TEMPLATES = [
        'BAST-I' => ['name' => 'BAST I', 'title' => 'Berita Acara Serah Terima Pekerjaan I', 'items' => [
            'Seluruh pekerjaan telah selesai sesuai lingkup pekerjaan.' => true,
            'Unit / peralatan berfungsi normal saat uji coba.' => true,
            'Area kerja telah dibersihkan dari sisa material.' => true,
            'Pelatihan operasional telah diberikan kepada petugas pemilik.' => false,
        ]],
        'BAST-II' => ['name' => 'BAST II', 'title' => 'Berita Acara Serah Terima Pekerjaan II', 'items' => [
            'Masa pemeliharaan telah selesai tanpa kerusakan yang belum diperbaiki.' => true,
            'Unit / peralatan berfungsi normal saat uji coba.' => true,
            'Dokumen pendukung (gambar terpasang, manual operasi) telah diserahkan.' => true,
        ]],
        'BAST-KONSULTAN' => ['name' => 'BAST Pekerjaan Konsultan', 'title' => 'Berita Acara Serah Terima Pekerjaan', 'items' => [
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
            $template = MsBastTemplate::withTrashed()->firstOrCreate(['code' => $code], [
                'name' => $definition['name'],
                'document_title' => $definition['title'],
                'active' => true,
            ]);

            if ($template->details()->withTrashed()->exists()) {
                continue;
            }

            $sequence = 0;
            foreach ($definition['items'] as $question => $required) {
                $template->details()->create([
                    'bast_item_id' => $itemIds[$question],
                    'sequence' => ++$sequence,
                    'is_required' => $required,
                    'active' => true,
                ]);
            }
        }
    }
}
