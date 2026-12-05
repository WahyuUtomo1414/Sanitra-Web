<?php

namespace App\Exports;

use pxlrbt\FilamentExcel\Exports\ExcelExport;

/**
 * Export "Unduh Excel" dari tabel Filament.
 *
 * Sejak Filament 5.10, formatter kolom ->date()/->dateTime() meminta parameter `?Model $relatedRecord`. filament-excel
 * v4.1.0 tidak mengirimkannya, sehingga container mencoba membuat Model abstrak dan unduhan gagal (error 500).
 * Kelas ini menambahkan nilai bawaan yang sama dengan perbaikan resmi di filament-excel v4.1.2; setelah paket itu
 * dinaikkan, pemakaian kelas ini bisa dikembalikan ke ExcelExport bawaan.
 */
class FilamentTableExcelExport extends ExcelExport
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public function evaluate(mixed $value, array $parameters = []): mixed
    {
        return parent::evaluate($value, ['relatedRecord' => null, ...$parameters]);
    }
}
