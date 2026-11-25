<?php

namespace App\Traits;

use Illuminate\Support\Carbon;

/**
 * Untuk halaman Ubah master HD/DT: bila yang berubah hanya baris detail (repeater), header ikut di-touch
 * supaya "Diubah Oleh/Pada" tercatat. Record wajib punya relasi `details()` dengan model SoftDeletes.
 */
trait TouchesHeaderAfterDetailSave
{
    protected ?Carbon $detailSaveStartedAt = null;

    protected function beforeSave(): void
    {
        $this->detailSaveStartedAt = now()->startOfSecond();
    }

    protected function afterSave(): void
    {
        if ($this->record->wasChanged() || $this->detailSaveStartedAt === null) {
            return;
        }

        $detailsChanged = $this->record->details()->withTrashed()
            ->where('updated_at', '>=', $this->detailSaveStartedAt)
            ->exists();

        if ($detailsChanged) {
            $this->record->touch();
        }
    }
}
