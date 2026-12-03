<?php

namespace App\Imports;

use App\Enums\AutoCodePrefix;
use App\Models\MsItemCategory;
use App\Services\Shared\GenerateCodeService;
use App\Traits\ValidatesImportRow;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MsItemCategoryImport implements ToCollection, WithCalculatedFormulas, WithHeadingRow, WithMultipleSheets
{
    use ValidatesImportRow;

    public array $errors = [];

    public int $successCount = 0;

    private GenerateCodeService $codeService;

    public function __construct()
    {
        $this->codeService = app(GenerateCodeService::class);
    }

    public function collection(Collection $rows): void
    {
        $tooManyRowsError = $this->tooManyRowsError($rows);

        if ($tooManyRowsError !== null) {
            $this->errors[] = $tooManyRowsError;

            return;
        }

        $columnsError = $this->missingColumnsError($rows, 'item_category');

        if ($columnsError !== null) {
            $this->errors[] = $columnsError;

            return;
        }

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            if ($this->isBlankRow($row)) {
                continue;
            }

            if ($this->isTemplateExampleRow($row, 'item_category')) {
                $this->errors[] = "Baris {$rowNum}: baris contoh dari template dilewati. Hapus baris contoh sebelum import.";

                continue;
            }

            $name = trim((string) ($row['nama'] ?? ''));
            $description = trim((string) ($row['deskripsi'] ?? ''));

            if ($name === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'nama' wajib diisi.";

                continue;
            }

            if (MsItemCategory::where('name', $name)->exists()) {
                $this->errors[] = "Baris {$rowNum}: kategori item dengan nama '{$name}' sudah ada.";

                continue;
            }

            $rowError = $this->firstRowError($rowNum, ['name' => $name, 'description' => $description], ['name' => ['max:128'], 'description' => ['max:5000']], ['name' => 'nama', 'description' => 'deskripsi']);

            if ($rowError !== null) {
                $this->errors[] = $rowError;

                continue;
            }

            $code = $this->codeService->next(AutoCodePrefix::MsItemCategory);

            MsItemCategory::create([
                'code' => $code,
                'name' => $name,
                'description' => $description ?: null,
                'active' => true,
            ]);

            $this->successCount++;
        }
    }
}
