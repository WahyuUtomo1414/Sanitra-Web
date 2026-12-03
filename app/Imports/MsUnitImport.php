<?php

namespace App\Imports;

use App\Enums\UnitType;
use App\Models\MsUnit;
use App\Traits\ValidatesImportRow;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MsUnitImport implements ToCollection, WithCalculatedFormulas, WithHeadingRow, WithMultipleSheets
{
    use ValidatesImportRow;

    public array $errors = [];

    public int $successCount = 0;

    public function collection(Collection $rows): void
    {
        $validTypes = array_column(UnitType::cases(), 'value');

        $tooManyRowsError = $this->tooManyRowsError($rows);

        if ($tooManyRowsError !== null) {
            $this->errors[] = $tooManyRowsError;

            return;
        }

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            if ($this->isBlankRow($row)) {
                continue;
            }

            $code = trim((string) ($row['kode'] ?? ''));
            $name = trim((string) ($row['nama'] ?? ''));
            $type = trim((string) ($row['tipe'] ?? ''));
            $description = trim((string) ($row['deskripsi'] ?? ''));

            if ($code === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'kode' wajib diisi.";

                continue;
            }

            if ($name === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'nama' wajib diisi.";

                continue;
            }

            if (! in_array($type, $validTypes, true)) {
                $this->errors[] = "Baris {$rowNum}: tipe '{$type}' tidak valid. Gunakan: ".implode(', ', $validTypes).'.';

                continue;
            }

            if (MsUnit::where('code', $code)->exists()) {
                $this->errors[] = "Baris {$rowNum}: kode unit '{$code}' sudah digunakan.";

                continue;
            }

            $rowError = $this->firstRowError($rowNum, ['code' => $code, 'name' => $name, 'description' => $description], ['code' => ['max:50'], 'name' => ['max:128'], 'description' => ['max:5000']], ['code' => 'kode', 'name' => 'nama', 'description' => 'deskripsi']);

            if ($rowError !== null) {
                $this->errors[] = $rowError;

                continue;
            }

            MsUnit::create([
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'description' => $description ?: null,
                'active' => true,
            ]);

            $this->successCount++;
        }
    }
}
