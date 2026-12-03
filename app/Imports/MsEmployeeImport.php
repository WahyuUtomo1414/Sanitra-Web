<?php

namespace App\Imports;

use App\Enums\AutoCodePrefix;
use App\Enums\EmployeePosition;
use App\Models\MsCompany;
use App\Models\MsEmployee;
use App\Services\Shared\GenerateCodeService;
use App\Traits\ValidatesImportRow;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MsEmployeeImport implements ToCollection, WithCalculatedFormulas, WithHeadingRow, WithMultipleSheets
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

        $columnsError = $this->missingColumnsError($rows, 'employee');

        if ($columnsError !== null) {
            $this->errors[] = $columnsError;

            return;
        }

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            if ($this->isBlankRow($row)) {
                continue;
            }

            if ($this->isTemplateExampleRow($row, 'employee')) {
                $this->errors[] = "Baris {$rowNum}: baris contoh dari template dilewati. Hapus baris contoh sebelum import.";

                continue;
            }

            $name = $this->cellText($row, 'nama');
            $position = $this->cellText($row, 'jabatan');
            $email = $this->cellText($row, 'email');
            $phone = $this->cellText($row, 'telepon');
            $companyCode = $this->cellText($row, 'kode_perusahaan');

            if ($name === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'nama' wajib diisi.";

                continue;
            }

            $position = collect(EmployeePosition::cases())
                ->first(fn (EmployeePosition $case): bool => strcasecmp($case->value, $position) === 0)?->value ?? $position;

            if (EmployeePosition::tryFrom($position) === null) {
                $this->errors[] = "Baris {$rowNum}: jabatan '{$position}' tidak dikenal. Gunakan: ".implode(', ', array_column(EmployeePosition::cases(), 'value')).'.';

                continue;
            }

            if ($email === '' || $phone === '' || $companyCode === '') {
                $this->errors[] = "Baris {$rowNum}: email, telepon, dan kode perusahaan wajib diisi.";

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) > 128 || mb_strlen($email) > 128 || mb_strlen($phone) > 18) {
                $this->errors[] = "Baris {$rowNum}: nama, email, atau telepon tidak valid.";

                continue;
            }

            if (MsEmployee::where('email', $email)->exists()) {
                $this->errors[] = "Baris {$rowNum}: email '{$email}' sudah digunakan.";

                continue;
            }

            $rowError = $this->firstRowError($rowNum, ['name' => $name, 'phone' => $phone], ['name' => ['max:128'], 'phone' => ['starts_with:0,+', 'min:8']], ['name' => 'nama', 'phone' => 'telepon'], ['phone.starts_with' => 'Telepon harus diawali 0 atau +. Pastikan kolom Telepon berformat teks agar nol di depan tidak hilang.']);

            if ($rowError !== null) {
                $this->errors[] = $rowError;

                continue;
            }

            $company = MsCompany::where('code', $companyCode)->first();
            if (! $company) {
                $this->errors[] = "Baris {$rowNum}: perusahaan dengan kode '{$companyCode}' tidak ditemukan.";

                continue;
            }

            $code = $this->codeService->next(AutoCodePrefix::MsEmployee);

            MsEmployee::create([
                'code' => $code,
                'name' => $name,
                'position' => $position,
                'email' => $email,
                'phone' => $phone,
                'company_id' => $company->id,
                'active' => true,
            ]);

            $this->successCount++;
        }
    }
}
