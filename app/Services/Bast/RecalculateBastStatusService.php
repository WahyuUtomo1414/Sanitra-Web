<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\TransBast;

/**
 * Status dihitung sistem: Lengkap bila semua butir wajib terjawab, selain itu Draft. BAST tanpa butir wajib
 * (termasuk BAST lama tanpa template) langsung Lengkap. BAST Ditandatangani tidak disentuh.
 * Dipanggil di dalam transaksi service pemanggil.
 */
class RecalculateBastStatusService
{
    public function execute(TransBast $bast): BastStatus
    {
        $current = BastStatus::from($bast->status()->value('code'));

        if ($current === BastStatus::Signed) {
            return $current;
        }

        $target = $bast->items()->where('is_required', true)->whereNull('answer')->exists()
            ? BastStatus::Draft
            : BastStatus::Complete;

        if ($current !== $target) {
            $bast->update(['status_id' => BastDocument::statusId($target)]);
        }

        return $target;
    }
}
