<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template import master. Semua sel ditulis sebagai teks (StringValueBinder) supaya contoh seperti nomor
 * rekening atau kode pos tidak berubah jadi angka.
 */
class MasterDataTemplateExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithHeadings, WithStyles
{
    private array $headings;

    private array $exampleRow;

    /** Kolom berformat teks agar Excel tidak membuang nol di depan (telepon, nomor rekening, kode pos). */
    private const TEXT_COLUMNS = ['Telepon', 'Kode Pos', 'Nomor Rekening'];

    /** Baris yang diberi format teks, cukup untuk batas import 500 baris. */
    private const FORMATTED_ROW_LIMIT = 501;

    public function __construct(array $headings, array $exampleRow)
    {
        $this->headings = $headings;
        $this->exampleRow = $exampleRow;
    }

    /** @return list<string> */
    public function exampleRow(): array
    {
        return $this->exampleRow;
    }

    public function array(): array
    {
        return [$this->exampleRow];
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function styles(Worksheet $sheet): array
    {
        foreach ($this->headings as $index => $heading) {
            if (in_array($heading, self::TEXT_COLUMNS, true)) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->getStyle("{$column}2:{$column}".self::FORMATTED_ROW_LIMIT)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            }
        }

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    /**
     * @param  string  $entity  One of: company, employee, client, item_category, item, bank_account
     */
    public static function forEntity(string $entity): self
    {
        return match ($entity) {
            'company' => new self(
                ['Nama', 'Nama Legal', 'Email', 'Telepon', 'Alamat', 'Kode Pos', 'Deskripsi'],
                ['PT Contoh Jaya', 'PT Contoh Jaya Tbk', 'contoh@email.com', '08123456789', 'Jl. Contoh No. 1, Jakarta', '12345', 'Deskripsi opsional'],
            ),
            'employee' => new self(
                ['Nama', 'Jabatan', 'Email', 'Telepon', 'Kode Perusahaan'],
                ['Budi Santoso', 'Marketing', 'budi@email.com', '08123456789', 'COM0001'],
            ),
            'client' => new self(
                ['Nama', 'Email', 'Telepon', 'Alamat', 'Deskripsi', 'Kode PIC'],
                ['Client Contoh', 'client@email.com', '08123456789', 'Jl. Contoh No. 1', 'Deskripsi opsional', 'EMP0001'],
            ),
            'item_category' => new self(
                ['Nama', 'Deskripsi'],
                ['Peralatan', 'Deskripsi opsional'],
            ),
            'item' => new self(
                ['Nama', 'Deskripsi', 'Kategori', 'Kode Unit Dasar'],
                ['Jasa Survei IPAL', 'Deskripsi opsional', 'Jasa IPAL', 'HARI'],
            ),
            'bank_account' => new self(
                ['Nama', 'Nama Bank', 'Nomor Rekening', 'Nama Pemilik', 'Deskripsi'],
                ['Rekening Utama', 'BCA', '1234567890', 'PT Contoh', 'Deskripsi opsional'],
            ),
            default => throw new \InvalidArgumentException("Entity '{$entity}' tidak dikenali."),
        };
    }
}
