<?php

namespace App\Exports;

use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Binder default untuk semua export Excel: teks yang diawali "=" ditulis sebagai teks, bukan rumus.
 * Mencegah formula injection, mis. nama klien "=HYPERLINK(...)" yang aktif saat file export dibuka di Excel.
 * Export aplikasi ini tidak ada yang sengaja menulis rumus.
 */
class FormulaSafeValueBinder extends DefaultValueBinder
{
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && str_starts_with($value, '=')) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
