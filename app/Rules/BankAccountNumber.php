<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Nomor rekening: 6–20 digit, boleh dipisah satu spasi, titik, atau tanda hubung (mis. 035-1234-567).
 * Dipakai form Rekening Bank dan import master agar aturannya sama.
 */
class BankAccountNumber implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;

        if (preg_match('/^[0-9]+([ .-][0-9]+)*$/', $value) !== 1) {
            $fail('Nomor Rekening hanya boleh berisi angka, dipisah satu spasi, titik, atau tanda hubung.');

            return;
        }

        $digitCount = strlen(preg_replace('/\D/', '', $value));

        if ($digitCount < 6 || $digitCount > 20) {
            $fail('Nomor Rekening harus berisi 6 sampai 20 digit angka.');
        }
    }
}
