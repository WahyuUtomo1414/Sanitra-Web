<?php

namespace App\Services\Quotation;

use App\Models\TransSalesQuotationHd;
use App\Services\Shared\PdfDocumentDataService;

class QuotationPdfDataService
{
    public function __construct(
        public QuotationReadinessService $readiness,
        private PdfDocumentDataService $document,
    ) {}

    /** @return array<string, mixed> */
    public function execute(TransSalesQuotationHd $quotation): array
    {
        $this->readiness->ensureReady($quotation);

        $quotation->load(['company.picEmployee', 'client.picEmployee', 'projectType', 'items.item', 'items.unit', 'terms']);

        $money = fn (string|int|float|null $amount): string => $this->document->money($amount);

        return [
            ...$this->document->company($quotation->company),
            'quotation' => $quotation,
            'hasDiscount' => $quotation->items->contains(fn ($item): bool => (float) $item->discount > 0),
            'terms' => $quotation->terms->sortBy('sequence')->values(),
            'totals' => $this->document->totals($quotation->vat_type, $quotation->vat_amount, $quotation->grand_total),
            'grandTotal' => $money($quotation->grand_total),
            'money' => $money,
        ];
    }
}
