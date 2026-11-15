<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\TransBastHd;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeleteBastService
{
    public function execute(TransBastHd $bast): void
    {
        DB::transaction(function () use ($bast): void {
            $bast = TransBastHd::query()->lockForUpdate()->findOrFail($bast->id);
            if ($bast->status?->code !== BastStatus::Draft->value) {
                throw new DomainException('Hanya BAST Draft yang dapat dihapus.');
            }

            foreach ($bast->items()->lockForUpdate()->get() as $item) {
                $item->delete();
            }

            $bast->delete();
        });
    }
}
