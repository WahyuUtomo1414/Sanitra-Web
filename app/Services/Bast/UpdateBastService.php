<?php

namespace App\Services\Bast;

use App\Enums\BastAnswer;
use App\Models\TransBast;
use App\Models\TransBastDt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Mengubah data BAST dan isian butir (Ya/Tidak, catatan, foto), lalu menghitung ulang status. */
class UpdateBastService
{
    public function __construct(private RecalculateBastStatusService $recalculate) {}

    /** @param array<string, mixed> $data */
    public function execute(TransBast $bast, array $data): TransBast
    {
        $details = BastDocument::validate($data);
        $answers = Validator::make($data, [
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required', 'integer'],
            'items.*.answer' => ['nullable', Rule::enum(BastAnswer::class)],
            'items.*.notes' => ['nullable', 'string'],
            'items.*.photo_path' => ['nullable', 'string', 'max:255'],
        ])->validate()['items'] ?? [];

        return DB::transaction(function () use ($bast, $details, $answers): TransBast {
            $bast = TransBast::query()->with('status')->lockForUpdate()->findOrFail($bast->id);
            BastDocument::ensureNotSigned($bast);
            BastDocument::ensureActiveEmployee((int) $details['handover_by']);
            BastDocument::ensureDateNotBeforeProject($details['transaction_date'], $bast->reference);
            $bast->update($details);

            $items = $bast->items()->get()->keyBy('id');

            foreach ($answers as $answer) {
                $item = $items->get((int) $answer['id']);

                if (! $item instanceof TransBastDt) {
                    throw ValidationException::withMessages(['items' => 'Butir tidak termasuk BAST ini.']);
                }

                $item->update([
                    'answer' => $answer['answer'] ?? null,
                    'notes' => $answer['notes'] ?? null,
                    'photo_path' => $this->photoPath($bast, $item, $answer['photo_path'] ?? null),
                ]);
            }

            $this->recalculate->execute($bast);

            return $bast->refresh();
        });
    }

    /** Foto hanya untuk butir yang mengizinkan foto, dan harus berada di folder foto BAST ini. */
    private function photoPath(TransBast $bast, TransBastDt $item, ?string $path): ?string
    {
        if (! $item->allow_photo || blank($path)) {
            return null;
        }

        if (dirname($path) !== BastDocument::photoDirectory($bast) || ! Storage::disk('local')->exists($path)) {
            throw ValidationException::withMessages(['items' => 'Foto butir "'.$item->question.'" tidak valid.']);
        }

        return $path;
    }
}
