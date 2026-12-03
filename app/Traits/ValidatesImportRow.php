<?php

namespace App\Traits;

use App\Exports\MasterDataTemplateExport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Validasi baris import master memakai aturan yang sama dengan form-nya, supaya nilai yang ditolak form
 * (terlalu panjang, nama dobel, format salah) tidak lolos lewat Excel atau memicu error database.
 */
trait ValidatesImportRow
{
    /** Batas baris data per file; file yang lebih besar ditolak utuh, bukan dipotong diam-diam. */
    private const MAX_ROWS = 500;

    /** Kolom template yang boleh tidak ada di file. */
    private const OPTIONAL_COLUMNS = ['deskripsi', 'kode_pic'];

    /**
     * Kolom 'name' selalu wajib mengandung huruf: sel tanggal, angka, atau TRUE/FALSE di kolom nama terbaca
     * sebagai angka (mis. 46359) dan tidak boleh tersimpan sebagai nama.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $attributes
     * @param  array<string, string>  $messages
     */
    protected function firstRowError(int $rowNum, array $data, array $rules, array $attributes = [], array $messages = []): ?string
    {
        if (array_key_exists('name', $data)) {
            $rules['name'] = [...(array) ($rules['name'] ?? []), 'regex:/\pL/u'];
            $messages += ['name.regex' => 'Nama harus mengandung huruf. Periksa sel yang berisi tanggal, angka, atau TRUE/FALSE.'];
        }

        $validator = Validator::make($data, $rules, $messages + ['unique' => ":Attribute ':input' sudah dipakai."], $attributes);

        return $validator->fails() ? "Baris {$rowNum}: ".$validator->errors()->first() : null;
    }

    /**
     * Hanya sheet pertama yang dibaca; sheet lain (mis. catatan) diabaikan.
     *
     * @return array<int, static>
     */
    public function sheets(): array
    {
        return [0 => $this];
    }

    protected function tooManyRowsError(Collection $rows): ?string
    {
        $rowCount = $rows->reject(fn (mixed $row): bool => $this->isBlankRow($row))->count();

        return $rowCount > self::MAX_ROWS
            ? 'File berisi '.$rowCount.' baris data, maksimal '.self::MAX_ROWS.' baris per import. Pecah file lalu import bertahap. Tidak ada data yang disimpan.'
            : null;
    }

    /** Judul kolom wajib yang tidak ada di file (mis. judul diubah atau template lama), dilaporkan sekali. */
    protected function missingColumnsError(Collection $rows, string $entity): ?string
    {
        $firstRow = $rows->first();

        if ($firstRow === null) {
            return null;
        }

        $requiredColumns = array_diff($this->templateColumnKeys($entity), self::OPTIONAL_COLUMNS);
        $missingColumns = array_diff($requiredColumns, array_keys(collect($firstRow)->all()));

        return $missingColumns === []
            ? null
            : 'Kolom wajib tidak ditemukan: '.implode(', ', $missingColumns).'. Unduh template terbaru dan jangan ubah judul kolom.';
    }

    /** Isi sel sebagai teks; selain alamat dan deskripsi, spasi dan ganti baris berlebih dirapikan jadi satu spasi. */
    protected function cellText(Collection|array $row, string $column): string
    {
        $value = trim((string) (collect($row)->get($column) ?? ''));

        return in_array($column, ['alamat', 'deskripsi'], true) ? $value : (string) preg_replace('/\s+/u', ' ', $value);
    }

    /** Baris yang semua selnya kosong dilewati tanpa dianggap gagal (nomor baris tetap sesuai Excel). */
    protected function isBlankRow(Collection|array $row): bool
    {
        return collect($row)->every(fn (mixed $value): bool => trim((string) $value) === '');
    }

    /** Baris contoh bawaan template yang lupa dihapus tidak ikut diimport. */
    protected function isTemplateExampleRow(Collection|array $row, string $entity): bool
    {
        $row = collect($row);
        $example = MasterDataTemplateExport::forEntity($entity)->exampleRow();

        foreach ($this->templateColumnKeys($entity) as $index => $key) {
            if (trim((string) $row->get($key)) !== $example[$index]) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> Judul kolom template dalam format kunci baris import (slug, mis. nomor_rekening). */
    private function templateColumnKeys(string $entity): array
    {
        return array_map(
            fn (string $heading): string => Str::slug($heading, '_'),
            MasterDataTemplateExport::forEntity($entity)->headings(),
        );
    }
}
