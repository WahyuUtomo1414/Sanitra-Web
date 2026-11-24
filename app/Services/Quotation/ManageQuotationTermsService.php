<?php

namespace App\Services\Quotation;

use App\Enums\ProjectCategory;
use App\Enums\Status\QuotationStatus;
use App\Enums\Status\TermStatus;
use App\Models\MsStatus;
use App\Models\TransSalesQuotationHd;
use App\Models\TransSalesTerm;
use App\Support\Terms\TermPercentage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManageQuotationTermsService
{
    public function __construct(public RecalculateQuotationService $recalculate) {}

    /** @param array<string, mixed> $data */
    public function save(TransSalesQuotationHd $quotation, array $data, ?TransSalesTerm $term = null): TransSalesTerm
    {
        $data = Validator::make($data, [
            'term_name' => ['required', 'string', 'max:128'],
            'percentage' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,100'],
            'progress_threshold' => ['required', 'integer', 'between:0,100'],
            'is_retention' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ])->validate();

        $data['is_retention'] = (bool) ($data['is_retention'] ?? false);

        if ($data['is_retention'] && (int) $data['progress_threshold'] !== TermScheduleRules::RETENTION_THRESHOLD) {
            throw ValidationException::withMessages(['progress_threshold' => 'Termin retensi harus memakai threshold progres 100%.']);
        }

        return DB::transaction(function () use ($quotation, $data, $term): TransSalesTerm {
            $quotation = $this->editableQuotation($quotation);

            if ($term && $term->quotation_hd_id !== $quotation->id) {
                throw ValidationException::withMessages(['term_name' => 'Termin tidak termasuk quotation ini.']);
            }

            $sequence = $term?->sequence ?? ((int) $quotation->terms()->max('sequence') + 1);
            $siblings = $quotation->terms()->when($term, fn ($query) => $query->whereKeyNot($term->id));
            $isMonthly = $quotation->projectType?->category === ProjectCategory::SupportService;

            // Support Service: termin bulanan ditagih saat periode aktif (tanggal 1), bukan oleh progres.
            if ($isMonthly) {
                $data['progress_threshold'] = 0;
                $data['is_retention'] = false;
            }

            if (! $isMonthly && (clone $siblings)->where('progress_threshold', $data['progress_threshold'])->exists()) {
                throw ValidationException::withMessages(['progress_threshold' => 'Threshold progress sudah dipakai termin lain.']);
            }

            if (TermPercentage::exceedsTotal([...$siblings->pluck('percentage')->all(), $data['percentage']])) {
                throw ValidationException::withMessages(['percentage' => 'Total persentase termin tidak boleh melebihi 100%.']);
            }

            $attributes = [
                'sequence' => $sequence,
                'term_name' => $data['term_name'],
                'percentage' => $data['percentage'],
                'progress_threshold' => $data['progress_threshold'],
                'is_retention' => $data['is_retention'],
                'notes' => $data['notes'] ?? null,
            ];

            if ($term) {
                $term->update($attributes);
                $this->recalculate->termAmounts($quotation);

                return $term;
            }

            $deletedTerm = $quotation->terms()->withTrashed()
                ->where('sequence', $sequence)->whereNotNull('deleted_at')->first();

            if ($deletedTerm) {
                $deletedTerm->restore();
                $deletedTerm->update([
                    ...$attributes,
                    'status_id' => MsStatus::query()->where('type', TermStatus::type()->value)
                        ->where('code', TermStatus::Draft->value)->where('active', true)->firstOrFail()->id,
                ]);
                $this->recalculate->termAmounts($quotation);

                return $deletedTerm;
            }

            $createdTerm = $quotation->terms()->create([
                ...$attributes,
                'status_id' => MsStatus::query()->where('type', TermStatus::type()->value)
                    ->where('code', TermStatus::Draft->value)->where('active', true)->firstOrFail()->id,
            ]);
            $this->recalculate->termAmounts($quotation);

            return $createdTerm;
        });
    }

    public function delete(TransSalesQuotationHd $quotation, TransSalesTerm $term): bool
    {
        return DB::transaction(function () use ($quotation, $term): bool {
            $quotation = $this->editableQuotation($quotation);

            if ($term->quotation_hd_id !== $quotation->id) {
                throw ValidationException::withMessages(['term_name' => 'Termin tidak termasuk quotation ini.']);
            }

            $deleted = $term->delete();
            $this->recalculate->termAmounts($quotation);

            return $deleted;
        });
    }

    private function editableQuotation(TransSalesQuotationHd $quotation): TransSalesQuotationHd
    {
        $quotation = TransSalesQuotationHd::query()->lockForUpdate()->findOrFail($quotation->id);

        if ($quotation->status?->code !== QuotationStatus::Draft->value) {
            throw ValidationException::withMessages(['term_name' => 'Termin hanya dapat diubah saat quotation Draft.']);
        }

        return $quotation;
    }
}
