<?php

namespace App\Imports;

use App\Enums\AutoCodePrefix;
use App\Models\MsClient;
use App\Models\MsEmployee;
use App\Services\Shared\GenerateCodeService;
use App\Traits\ValidatesImportRow;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MsClientImport implements ToCollection, WithCalculatedFormulas, WithHeadingRow, WithMultipleSheets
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

        $columnsError = $this->missingColumnsError($rows, 'client');

        if ($columnsError !== null) {
            $this->errors[] = $columnsError;

            return;
        }

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            if ($this->isBlankRow($row)) {
                continue;
            }

            if ($this->isTemplateExampleRow($row, 'client')) {
                $this->errors[] = "Baris {$rowNum}: baris contoh dari template dilewati. Hapus baris contoh sebelum import.";

                continue;
            }

            $name = trim((string) ($row['nama'] ?? ''));
            $email = trim((string) ($row['email'] ?? ''));
            $phone = trim((string) ($row['telepon'] ?? ''));
            $address = trim((string) ($row['alamat'] ?? ''));
            $description = trim((string) ($row['deskripsi'] ?? ''));
            $picCode = trim((string) ($row['kode_pic'] ?? ''));

            if ($name === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'nama' wajib diisi.";

                continue;
            }

            if ($email === '' || $phone === '' || $address === '') {
                $this->errors[] = "Baris {$rowNum}: email, telepon, dan alamat wajib diisi.";

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($name) > 128 || mb_strlen($email) > 128 || mb_strlen($phone) > 18) {
                $this->errors[] = "Baris {$rowNum}: nama, email, atau telepon tidak valid.";

                continue;
            }

            if (MsClient::where('email', $email)->exists()) {
                $this->errors[] = "Baris {$rowNum}: email '{$email}' sudah digunakan.";

                continue;
            }

            $rowError = $this->firstRowError($rowNum, ['name' => $name, 'phone' => $phone, 'address' => $address, 'description' => $description], ['name' => ['max:128', Rule::unique('ms_client', 'name')->whereNull('deleted_at')], 'phone' => ['starts_with:0,+', 'min:8', 'max:18'], 'address' => ['max:255'], 'description' => ['max:5000']], ['name' => 'nama', 'phone' => 'telepon', 'address' => 'alamat', 'description' => 'deskripsi'], ['phone.starts_with' => 'Telepon harus diawali 0 atau +. Pastikan kolom Telepon berformat teks agar nol di depan tidak hilang.']);

            if ($rowError !== null) {
                $this->errors[] = $rowError;

                continue;
            }

            $picEmployeeId = null;
            if ($picCode !== '') {
                $employee = MsEmployee::where('code', $picCode)->first();
                if (! $employee) {
                    $this->errors[] = "Baris {$rowNum}: karyawan PIC dengan kode '{$picCode}' tidak ditemukan.";

                    continue;
                }
                $picEmployeeId = $employee->id;
            }

            $code = $this->codeService->next(AutoCodePrefix::MsClient);

            MsClient::create([
                'code' => $code,
                'name' => $name,
                'email' => $email ?: null,
                'phone' => $phone ?: null,
                'address' => $address,
                'description' => $description ?: null,
                'pic_employee_id' => $picEmployeeId,
                'active' => true,
            ]);

            $this->successCount++;
        }
    }
}
