<?php

namespace App\Traits;

use Illuminate\Support\Facades\Validator;

/**
 * Validasi satu baris import master memakai aturan yang sama dengan form-nya, supaya nilai yang ditolak form
 * (terlalu panjang, nama dobel, format salah) tidak lolos lewat Excel atau memicu error database.
 */
trait ValidatesImportRow
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $attributes
     * @param  array<string, string>  $messages
     */
    protected function firstRowError(int $rowNum, array $data, array $rules, array $attributes = [], array $messages = []): ?string
    {
        $validator = Validator::make($data, $rules, $messages + ['unique' => ":Attribute ':input' sudah dipakai."], $attributes);

        return $validator->fails() ? "Baris {$rowNum}: ".$validator->errors()->first() : null;
    }
}
