<?php

namespace App\Services\Quotation;

use App\Enums\ProjectCategory;
use App\Models\TransSalesQuotationHd;
use App\Support\Terms\TermPercentage;
use DomainException;

class QuotationReadinessService
{
    public function missingRequirement(TransSalesQuotationHd $quotation): ?string
    {
        if (! $quotation->items()->exists()) {
            return 'Quotation harus memiliki minimal satu item.';
        }

        $terms = $quotation->terms()->get(['percentage', 'progress_threshold']);

        if ($terms->isEmpty() || ! TermPercentage::isComplete($terms->pluck('percentage'))) {
            return 'Total persentase termin harus 100%.';
        }

        if ($quotation->projectType?->category === ProjectCategory::SupportService) {
            if ($terms->count() < TermScheduleRules::MIN_MONTHLY_TERMS) {
                return 'Support Service memerlukan minimal 12 termin bulanan.';
            }

            return null;
        }

        if ($terms->duplicates('progress_threshold')->isNotEmpty()) {
            return 'Threshold progress antartermin tidak boleh sama.';
        }

        return null;
    }

    public function isReady(TransSalesQuotationHd $quotation): bool
    {
        return $this->missingRequirement($quotation) === null;
    }

    public function ensureReady(TransSalesQuotationHd $quotation): void
    {
        $missingRequirement = $this->missingRequirement($quotation);

        if ($missingRequirement !== null) {
            throw new DomainException($missingRequirement);
        }
    }
}
