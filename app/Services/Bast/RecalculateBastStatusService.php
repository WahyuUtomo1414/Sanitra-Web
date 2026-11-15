<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\TransBastHd;
use Illuminate\Support\Facades\DB;

class RecalculateBastStatusService
{
    public function execute(TransBastHd $bast): BastStatus
    {
        return DB::transaction(function () use ($bast): BastStatus {
            $bast = TransBastHd::query()->lockForUpdate()->findOrFail($bast->id);
            $current = BastStatus::from($bast->status->code);
            if ($current === BastStatus::Signed) {
                return $current;
            }

            $unanswered = $bast->items()->where('is_required', true)->whereNull('answer')->exists();
            $target = $unanswered ? BastStatus::Draft : BastStatus::Complete;
            if ($current !== $target) {
                $bast->update(['status_id' => BastDocument::statusId($target)]);
            }

            return $target;
        });
    }
}
