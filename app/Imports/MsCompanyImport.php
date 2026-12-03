<?php

namespace App\Imports;

use App\Enums\AutoCodePrefix;
use App\Models\MsCompany;
use App\Services\Shared\GenerateCodeService;
use App\Traits\ValidatesImportRow;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MsCompanyImport implements ToCollection, WithCalculatedFormulas, WithHeadingRow, WithMultipleSheets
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

        $columnsError = $this->missingColumnsError($rows, 'company');

        if ($columnsError !== null) {
            $this->errors[] = $columnsError;

            return;
        }

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            if ($this->isBlankRow($row)) {
                continue;
            }

            if ($this->isTemplateExampleRow($row, 'company')) {
                $this->errors[] = "Baris {$rowNum}: baris contoh dari template dilewati. Hapus baris contoh sebelum import.";

                continue;
            }

            $name = trim((string) ($row['nama'] ?? ''));
            $legalName = trim((string) ($row['nama_legal'] ?? ''));
            $email = trim((string) ($row['email'] ?? ''));
            $phone = trim((string) ($row['telepon'] ?? ''));
            $address = trim((string) ($row['alamat'] ?? ''));
            $postalCode = trim((string) ($row['kode_pos'] ?? ''));
            $description = trim((string) ($row['deskripsi'] ?? ''));

            if ($name === '' || $legalName === '' || $email === '' || $phone === '' || $address === '' || $postalCode === '') {
                $this->errors[] = "Baris {$rowNum}: nama, nama legal, email, telepon, alamat, dan kode pos wajib diisi.";

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($postalCode) > 10) {
                $this->errors[] = "Baris {$rowNum}: format email atau panjang kode pos tidak valid.";

                continue;
            }

            if ($email !== '' && MsCompany::where('email', $email)->exists()) {
                $this->errors[] = "Baris {$rowNum}: email '{$email}' sudah digunakan.";

                continue;
            }

            $rowError = $this->firstRowError($rowNum, ['name' => $name, 'legal_name' => $legalName, 'email' => $email, 'phone' => $phone, 'address' => $address, 'postal_code' => $postalCode, 'description' => $description], ['name' => ['max:128'], 'legal_name' => ['max:128'], 'email' => ['max:128'], 'phone' => ['starts_with:0,+', 'min:8', 'max:18'], 'address' => ['max:5000'], 'postal_code' => ['regex:/^[0-9]{5}$/'], 'description' => ['max:5000']], ['name' => 'nama', 'legal_name' => 'nama legal', 'email' => 'email', 'phone' => 'telepon', 'address' => 'alamat', 'postal_code' => 'kode pos', 'description' => 'deskripsi'], ['postal_code.regex' => 'Kode pos harus 5 digit angka.', 'phone.starts_with' => 'Telepon harus diawali 0 atau +. Pastikan kolom Telepon berformat teks agar nol di depan tidak hilang.']);

            if ($rowError !== null) {
                $this->errors[] = $rowError;

                continue;
            }

            $code = $this->codeService->next(AutoCodePrefix::MsCompany);

            MsCompany::create([
                'code' => $code,
                'name' => $name,
                'legal_name' => $legalName,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'postal_code' => $postalCode,
                'parent_id' => 1,
                'description' => $description ?: null,
                'active' => true,
            ]);

            $this->successCount++;
        }
    }
}
