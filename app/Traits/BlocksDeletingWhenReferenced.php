<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Master yang sudah dipakai data lain tidak boleh dihapus (lunak maupun permanen), supaya quotation, SO,
 * project, invoice, dan seterusnya tidak kehilangan rujukan. Data rujukan yang sudah dihapus lunak tetap
 * dihitung. Tombol hapus di Filament dinonaktifkan lewat isReferenced(); event `deleting` menjadi pengaman
 * terakhir (juga untuk hapus massal, yang melaporkan baris gagal).
 *
 * Model pemakai wajib mengisi referencingColumns(): tabel => kolom yang merujuk ke master ini.
 *
 * @mixin Model
 */
trait BlocksDeletingWhenReferenced
{
    /** Hasil isReferenced() per instance: tabel Filament memanggilnya beberapa kali per baris. */
    protected ?bool $referencedCache = null;

    /** @return array<string, list<string>> */
    abstract protected static function referencingColumns(): array;

    public static function bootBlocksDeletingWhenReferenced(): void
    {
        static::deleting(fn (Model $model): ?bool => $model->hasReferencesNow() ? false : null);
    }

    public function isReferenced(): bool
    {
        if (! $this->exists) {
            return false;
        }

        return $this->referencedCache ??= $this->hasReferences();
    }

    private function hasReferences(): bool
    {
        foreach (static::referencingColumns() as $table => $columns) {
            $isUsed = DB::table($table)->where(function ($query) use ($columns): void {
                foreach ($columns as $column) {
                    $query->orWhere($column, $this->getKey());
                }
            })->exists();

            if ($isUsed) {
                return true;
            }
        }

        return false;
    }

    /** Pengecekan segar tanpa cache, untuk event `deleting`. */
    public function hasReferencesNow(): bool
    {
        return $this->exists && $this->hasReferences();
    }
}
