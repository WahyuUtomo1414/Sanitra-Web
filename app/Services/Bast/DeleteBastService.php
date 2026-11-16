<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\TransBast;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeleteBastService
{
    public function execute(TransBast $bast): void
    {
        DB::transaction(function () use ($bast): void {
            $bast = TransBast::query()->with('status')->lockForUpdate()->findOrFail($bast->id);

            if ($bast->status?->code !== BastStatus::Draft->value) {
                throw new DomainException('Hanya BAST Draft yang dapat dihapus.');
            }

            $bast->delete();
        });
    }
}
