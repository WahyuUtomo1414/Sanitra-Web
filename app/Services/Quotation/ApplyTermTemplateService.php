<?php

namespace App\Services\Quotation;

use App\Enums\ProjectCategory;
use App\Enums\Status\QuotationStatus;
use App\Enums\Status\TermStatus;
use App\Models\MsStatus;
use App\Models\MsTermDt;
use App\Models\MsTermHd;
use App\Models\TransSalesQuotationHd;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyalin baris Template Termin menjadi skema termin quotation Draft. Termin lama diganti.
 * Salinan tidak tertaut ke template, jadi perubahan template tidak memengaruhi quotation ini.
 */
class ApplyTermTemplateService
{
    public function __construct(
        public RecalculateQuotationService $recalculate,
        public TermScheduleRules $rules,
    ) {}

    public function execute(TransSalesQuotationHd $quotation, MsTermHd $template): int
    {
        return DB::transaction(function () use ($quotation, $template): int {
            $quotation = TransSalesQuotationHd::query()->with('projectType')->lockForUpdate()->findOrFail($quotation->id);

            if ($quotation->status?->code !== QuotationStatus::Draft->value) {
                throw ValidationException::withMessages(['template' => 'Template termin hanya dapat dipakai saat quotation Draft.']);
            }

            $isUsable = MsTermHd::query()->whereKey($template->id)
                ->usableFor($quotation->projectType?->category)->exists();

            if (! $isUsable) {
                throw ValidationException::withMessages(['template' => 'Template termin tidak aktif atau tidak sesuai alur kerja tipe project.']);
            }

            $isMonthly = $quotation->projectType?->category === ProjectCategory::SupportService;
            $details = $template->details()->get();
            $error = $this->rules->firstError($details->map(fn (MsTermDt $detail): array => $detail->only([
                'term_name', 'percentage', 'progress_threshold', 'is_retention',
            ])), $isMonthly);

            if ($error !== null) {
                throw ValidationException::withMessages(['template' => $error]);
            }

            $draftStatusId = MsStatus::query()->where('type', TermStatus::type()->value)
                ->where('code', TermStatus::Draft->value)->where('active', true)->firstOrFail()->id;

            // Unique quotation_hd_id + sequence mencakup baris yang dihapus lunak, jadi baris lama dengan urutan sama dipakai ulang.
            $existingTerms = $quotation->terms()->withTrashed()->get()->keyBy('sequence');

            foreach ($details->values() as $index => $detail) {
                $sequence = $index + 1;
                $attributes = [
                    'term_name' => $detail->term_name,
                    'percentage' => $detail->percentage,
                    'progress_threshold' => $isMonthly ? 0 : $detail->progress_threshold,
                    'is_retention' => $isMonthly ? false : $detail->is_retention,
                    'notes' => $detail->notes,
                    'status_id' => $draftStatusId,
                ];

                $term = $existingTerms->get($sequence);

                if ($term === null) {
                    $quotation->terms()->create(['sequence' => $sequence, ...$attributes]);

                    continue;
                }

                if ($term->trashed()) {
                    $term->restore();
                }

                $term->update($attributes);
            }

            $quotation->terms()->where('sequence', '>', $details->count())->get()->each->delete();

            $this->recalculate->termAmounts($quotation);

            return $details->count();
        });
    }
}
