<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\MsEmployee;
use App\Models\MsStatus;
use App\Models\TransBastHd;
use DomainException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class BastDocument
{
    public static function statusId(BastStatus $status): int
    {
        return MsStatus::query()->where('type', BastStatus::type()->value)
            ->where('code', $status->value)->where('active', true)->firstOrFail()->id;
    }

    public static function ensureUnsigned(TransBastHd $bast): void
    {
        if ($bast->status?->code === BastStatus::Signed->value) {
            throw new DomainException('BAST yang sudah ditandatangani tidak dapat diubah.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function validateHeader(array $data): array
    {
        return Validator::make($data, [
            'transaction_date' => ['required', 'date'],
            'handover_by' => ['required', 'integer'],
            'receiver_name' => ['required', 'string', 'max:128'],
            'receiver_position' => ['required', 'string', 'max:128'],
            'notes' => ['nullable', 'string'],
        ])->validate();
    }

    public static function ensureActiveEmployee(int $id): void
    {
        if (! MsEmployee::query()->whereKey($id)->where('active', true)->exists()) {
            throw ValidationException::withMessages(['handover_by' => 'Pihak yang menyerahkan harus karyawan aktif.']);
        }
    }
}
