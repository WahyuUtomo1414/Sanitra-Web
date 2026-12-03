<?php

namespace App\Imports;

use App\Enums\AutoCodePrefix;
use App\Models\MsBankAccount;
use App\Rules\BankAccountNumber;
use App\Services\Shared\GenerateCodeService;
use App\Traits\ValidatesImportRow;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MsBankAccountImport implements ToCollection, WithCalculatedFormulas, WithHeadingRow, WithMultipleSheets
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

        $columnsError = $this->missingColumnsError($rows, 'bank_account');

        if ($columnsError !== null) {
            $this->errors[] = $columnsError;

            return;
        }

        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;

            if ($this->isBlankRow($row)) {
                continue;
            }

            if ($this->isTemplateExampleRow($row, 'bank_account')) {
                $this->errors[] = "Baris {$rowNum}: baris contoh dari template dilewati. Hapus baris contoh sebelum import.";

                continue;
            }

            $name = trim((string) ($row['nama'] ?? ''));
            $bankName = trim((string) ($row['nama_bank'] ?? ''));
            $accountNumber = trim((string) ($row['nomor_rekening'] ?? ''));
            $accountName = trim((string) ($row['nama_pemilik'] ?? ''));
            $description = trim((string) ($row['deskripsi'] ?? ''));

            if ($name === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'nama' wajib diisi.";

                continue;
            }

            if ($bankName === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'nama_bank' wajib diisi.";

                continue;
            }

            if ($accountNumber === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'nomor_rekening' wajib diisi.";

                continue;
            }

            if ($accountName === '') {
                $this->errors[] = "Baris {$rowNum}: kolom 'nama_pemilik' wajib diisi.";

                continue;
            }

            if (MsBankAccount::where('account_number', $accountNumber)->exists()) {
                $this->errors[] = "Baris {$rowNum}: nomor rekening '{$accountNumber}' sudah digunakan.";

                continue;
            }

            $rowError = $this->firstRowError($rowNum, ['name' => $name, 'bank_name' => $bankName, 'account_number' => $accountNumber, 'account_name' => $accountName, 'description' => $description], ['name' => ['max:128'], 'bank_name' => ['max:128'], 'account_number' => ['max:128', new BankAccountNumber, Rule::unique('ms_bank_account', 'account_number')->whereNull('deleted_at')], 'account_name' => ['max:128'], 'description' => ['max:5000']], ['name' => 'nama', 'bank_name' => 'nama bank', 'account_number' => 'nomor rekening', 'account_name' => 'nama pemilik', 'description' => 'deskripsi']);

            if ($rowError !== null) {
                $this->errors[] = $rowError;

                continue;
            }

            $code = $this->codeService->next(AutoCodePrefix::MsBankAccount);

            MsBankAccount::create([
                'code' => $code,
                'name' => $name,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'account_name' => $accountName,
                'description' => $description ?: null,
                'active' => true,
            ]);

            $this->successCount++;
        }
    }
}
