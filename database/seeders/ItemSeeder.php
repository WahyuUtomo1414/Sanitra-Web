<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\ProjectCategory;
use App\Enums\UnitType;
use App\Models\MsItem;
use App\Models\MsItemCategory;
use App\Models\MsItemUnit;
use App\Models\MsUnit;

class ItemSeeder extends SanitraSeeder
{
    /** Kategori item dan alur kerja (ProjectCategory) tempat item kategori itu dipakai. */
    private const CATEGORIES = [
        'Jasa IPAL' => ProjectCategory::Konsultan,
        'Jasa Konstruksi IPAL' => ProjectCategory::Konstruksi,
        'Layanan Maintenance IPAL' => ProjectCategory::SupportService,
    ];

    private const UNITS = [
        ['JAM', 'Jam', UnitType::Waktu],
        ['HARI', 'Hari', UnitType::Waktu],
        ['BLN', 'Bulan', UnitType::Waktu],
        ['UNIT', 'Unit', UnitType::Barang],
        ['LTR', 'Liter', UnitType::Barang],
        ['KG', 'Kilogram', UnitType::Barang],
        ['PKT', 'Paket', UnitType::Barang],
    ];

    /** Katalog contoh sederhana: tiga item per alur kerja, dua untuk Support Service (kontrak 1 dan 2 tahun). */
    private const ITEMS = [
        ['Jasa Survei IPAL', 'Jasa IPAL', 'HARI'],
        ['Jasa Desain Teknis IPAL', 'Jasa IPAL', 'PKT'],
        ['Jasa Pengurusan Izin Lingkungan', 'Jasa IPAL', 'PKT'],
        ['Pembangunan Sistem IPAL Biofilter', 'Jasa Konstruksi IPAL', 'PKT'],
        ['Pembangunan Bendung dan Saluran Air Limbah', 'Jasa Konstruksi IPAL', 'PKT'],
        ['Instalasi Mekanikal dan Elektrikal IPAL', 'Jasa Konstruksi IPAL', 'PKT'],
        ['Maintenance dan Monitoring IPAL 1 Tahun', 'Layanan Maintenance IPAL', 'PKT'],
        ['Maintenance dan Monitoring IPAL 2 Tahun', 'Layanan Maintenance IPAL', 'PKT'],
    ];

    public function run(): void
    {
        $categories = $this->seedCategories();
        $units = $this->seedUnits();
        $this->seedItems($categories, $units);
    }

    /** @return array<string, MsItemCategory> */
    private function seedCategories(): array
    {
        $categories = [];

        foreach (array_keys(self::CATEGORIES) as $name) {
            $categories[$name] = $this->coded(MsItemCategory::class, AutoCodePrefix::MsItemCategory,
                ['name' => $name],
                ['description' => 'Kategori berdasarkan layanan dan produk yang ditampilkan Sanitra.', 'active' => true]);
        }

        return $categories;
    }

    /** @return array<string, MsUnit> */
    private function seedUnits(): array
    {
        $units = [];

        foreach (self::UNITS as [$code, $name, $type]) {
            $units[$code] = $this->uncoded(MsUnit::class,
                ['code' => $code],
                ['name' => $name, 'type' => $type->value, 'active' => true]);
        }

        return $units;
    }

    /**
     * @param  array<string, MsItemCategory>  $categories
     * @param  array<string, MsUnit>  $units
     */
    private function seedItems(array $categories, array $units): void
    {
        foreach (self::ITEMS as [$name, $categoryName, $unitCode]) {
            $item = $this->coded(MsItem::class, AutoCodePrefix::MsItem,
                ['name' => $name, 'item_category_id' => $categories[$categoryName]->id],
                [
                    'project_category' => self::CATEGORIES[$categoryName]->value,
                    'description' => 'Contoh katalog berdasarkan layanan Sanitra; bukan SKU atau harga resmi.',
                    'active' => true,
                ]);

            $this->uncoded(MsItemUnit::class,
                ['item_id' => $item->id, 'unit_id' => $units[$unitCode]->id],
                ['is_base' => true, 'conversion' => 1, 'active' => true]);
        }
    }
}
