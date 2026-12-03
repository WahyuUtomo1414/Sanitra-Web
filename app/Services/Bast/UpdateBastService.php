<?php

namespace App\Services\Bast;

use App\Models\TransBast;
use Illuminate\Support\Facades\DB;

class UpdateBastService
{
    /** @param array<string, mixed> $data */
    public function execute(TransBast $bast, array $data): TransBast
    {
        $details = BastDocument::validate($data);

        return DB::transaction(function () use ($bast, $details): TransBast {
            $bast = TransBast::query()->with('status')->lockForUpdate()->findOrFail($bast->id);
            BastDocument::ensureDraft($bast);
            BastDocument::ensureActiveEmployee((int) $details['handover_by']);
            BastDocument::ensureDateNotBeforeProject($details['transaction_date'], $bast->reference);
            $bast->update($details);

            return $bast;
        });
    }
}
