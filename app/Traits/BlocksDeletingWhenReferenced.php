<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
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

        // Diisi scope withReferencedFlag() di query tabel: satu query untuk satu halaman, bukan per baris.
        if (array_key_exists('referenced_flag', $this->attributes)) {
            return $this->referencedCache ??= (bool) $this->attributes['referenced_flag'];
        }

        return $this->referencedCache ??= $this->hasReferences();
    }

    /**
     * Tambahkan kolom `referenced_flag` (1 bila master sudah dipakai data lain) ke query tabel Filament.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithReferencedFlag(Builder $query): void
    {
        $table = $this->getTable();
        $keyColumn = $this->qualifyColumn($this->getKeyName());

        if ($query->getQuery()->columns === null) {
            $query->select($table.'.*');
        }

        $checks = collect(static::referencingColumns())->map(fn (array $columns, string $referencingTable): QueryBuilder => DB::table($referencingTable)
            ->selectRaw('1')
            ->where(function (QueryBuilder $where) use ($columns, $referencingTable, $keyColumn): void {
                foreach ($columns as $column) {
                    $where->orWhereColumn($referencingTable.'.'.$column, $keyColumn);
                }
            }));

        $sql = $checks->map(fn (QueryBuilder $check): string => 'exists('.$check->toSql().')')->implode(' or ');
        $bindings = $checks->flatMap(fn (QueryBuilder $check): array => $check->getBindings())->all();

        $query->selectRaw('('.($sql !== '' ? $sql : '0').') as referenced_flag', $bindings);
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
