<?php

namespace App\Services\Bast;

use App\Enums\BastAnswer;
use App\Models\TransBastDt;
use App\Models\TransBastHd;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FillBastItemService
{
    public function __construct(private RecalculateBastStatusService $recalculate) {}

    /** @param array<string, mixed> $data */
    public function execute(TransBastDt $item, array $data): TransBastDt
    {
        $data = Validator::make($data, [
            'answer' => ['nullable', Rule::enum(BastAnswer::class)],
            'notes' => ['nullable', 'string'],
            'photo_path' => ['nullable', 'string', 'max:255'],
        ])->validate();

        return DB::transaction(function () use ($item, $data): TransBastDt {
            $bast = TransBastHd::query()->lockForUpdate()->findOrFail($item->bast_hd_id);
            BastDocument::ensureUnsigned($bast);
            $item = $bast->items()->lockForUpdate()->findOrFail($item->id);
            $photoPath = $item->allow_photo ? ($data['photo_path'] ?? null) : null;
            if ($photoPath !== null && (dirname($photoPath) !== 'documents/bast/'.$bast->id.'/items/'.$item->id
                || ! Storage::disk('local')->exists($photoPath))) {
                throw ValidationException::withMessages(['photo_path' => 'Foto butir tidak valid.']);
            }

            $item->update([
                'answer' => $data['answer'] ?? null,
                'notes' => $data['notes'] ?? null,
                'photo_path' => $photoPath,
            ]);
            $this->recalculate->execute($bast);

            return $item->refresh();
        });
    }
}
