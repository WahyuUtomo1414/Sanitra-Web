<?php

namespace App\Services\Bast;

use App\Models\TransBast;
use DomainException;
use Illuminate\Support\Facades\DB;

class DeleteBastService
{
    public function execute(TransBast $bast): void
    {
        DB::transaction(function () use ($bast): void {
            $bast = TransBast::query()->with('status')->lockForUpdate()->findOrFail($bast->id);

            if (BastDocument::isSigned($bast)) {
                throw new DomainException('BAST yang sudah ditandatangani tidak dapat dihapus.');
            }

            $bast->delete();
        });
    }
}
