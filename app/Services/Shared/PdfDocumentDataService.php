<?php

namespace App\Services\Shared;

use App\Enums\VatType;
use App\Models\MsCompany;
use Illuminate\Support\Facades\Storage;

/**
 * Data bersama untuk dokumen PDF penjualan (quotation, invoice, kwitansi):
 * kop perusahaan, penanda tangan, dan rincian pajak.
 */
class PdfDocumentDataService
{
    /** @return array{company: ?MsCompany, logoData: ?string, signerName: ?string, signerTitle: ?string} */
    public function company(?MsCompany $company): array
    {
        $logoData = null;
        $logoPath = $company?->logo;

        if ($logoPath && Storage::disk('public')->exists($logoPath)) {
            $mime = Storage::disk('public')->mimeType($logoPath) ?: 'image/png';
            $logoData = 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($logoPath));
        }

        $signer = $company?->picEmployee;

        return [
            'company' => $company,
            'logoData' => $logoData,
            'signerName' => $signer?->name,
            'signerTitle' => $signer?->position,
        ];
    }

    /**
     * Baris ringkasan pajak. DPP dihitung dari total dikurangi PPN, sehingga berlaku
     * untuk PPN Include maupun Exclude.
     *
     * @return array<int, array{label: string, amount: string, strong: bool}>
     */
    public function totals(VatType|string|null $vatType, string|int|float|null $vatAmount, string|int|float|null $grandTotal): array
    {
        $vatType = $vatType instanceof VatType ? $vatType : VatType::tryFrom((string) $vatType);
        $grandTotal = (string) ($grandTotal ?? '0');
        $vatAmount = (string) ($vatAmount ?? '0');

        if ($vatType === null || $vatType === VatType::None) {
            return [['label' => 'TOTAL', 'amount' => $this->money($grandTotal), 'strong' => true]];
        }

        $base = bcsub($grandTotal, $vatAmount, 6);
        $rate = (string) config('sanitra.vat_rate');
        $lines = [['label' => 'DPP AWAL', 'amount' => $this->money($base), 'strong' => false]];

        if (bccomp($rate, '0.11', 6) === 0) {
            $lines[] = ['label' => 'DPP NILAI LAIN : 11/12*DPP Awal', 'amount' => $this->money(bcdiv(bcmul($base, '11', 6), '12', 6)), 'strong' => false];
            $lines[] = ['label' => 'PPN  12.0%', 'amount' => $this->money($vatAmount), 'strong' => true];
        } else {
            $percent = rtrim(rtrim(bcmul($rate, '100', 2), '0'), '.');
            $lines[] = ['label' => 'PPN  '.$percent.'%', 'amount' => $this->money($vatAmount), 'strong' => true];
        }

        $lines[] = ['label' => 'TOTAL', 'amount' => $this->money($grandTotal), 'strong' => true];

        return $lines;
    }

    /** Format angka gaya dokumen: 12.654.000,00 */
    public function money(string|int|float|null $amount): string
    {
        return number_format(round((float) $amount), 2, ',', '.');
    }
}
