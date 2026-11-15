<?php

namespace App\Services\Bast;

use App\Models\TransBastHd;
use Illuminate\Support\Facades\DB;

class UpdateBastHeaderService
{
    /** @param array<string, mixed> $data */
    public function execute(TransBastHd $bast, array $data): TransBastHd
    {
        $header = BastDocument::validateHeader($data);

        return DB::transaction(function () use ($bast, $header): TransBastHd {
            $bast = TransBastHd::query()->lockForUpdate()->findOrFail($bast->id);
            BastDocument::ensureUnsigned($bast);
            BastDocument::ensureActiveEmployee((int) $header['handover_by']);
            $bast->update($header);

            return $bast;
        });
    }
}
