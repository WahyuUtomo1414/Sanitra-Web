<?php

namespace App\Services\Invoice;

use App\Enums\Status\PaymentStatus;
use App\Models\TransSalesInvoiceHd;
use App\Services\Shared\PdfDocumentDataService;
use Illuminate\Database\Eloquent\Builder;

class InvoicePdfDataService
{
    public function __construct(private PdfDocumentDataService $document) {}

    /** @return array<string, mixed> */
    public function execute(TransSalesInvoiceHd $invoice): array
    {
        $invoice->load(['company.picEmployee', 'client', 'order', 'project', 'bankAccount', 'items.salesTerm']);

        $grandTotal = (string) $invoice->grand_total;
        $base = bcsub($grandTotal, (string) $invoice->vat_amount, 6);
        $items = $invoice->items->sortBy('sequence')->values();

        // Nilai baris ditampilkan sebagai DPP, supaya jumlah baris sama dengan "DPP AWAL".
        $remaining = $base;
        $rows = $items->map(function ($item, int $index) use ($items, $grandTotal, $base, &$remaining): array {
            $amount = $index === $items->count() - 1 || bccomp($grandTotal, '0', 6) === 0
                ? $remaining
                : bcdiv(bcmul((string) $item->amount, $base, 6), $grandTotal, 0);
            $remaining = bcsub($remaining, $amount, 6);

            return [
                'name' => $item->salesTerm?->term_name ?: $item->description,
                'note' => $item->salesTerm?->notes,
                'qty' => $item->percentage.'%',
                'amount' => $this->document->money($amount),
            ];
        });

        $paid = (string) $invoice->payments()
            ->whereHas('status', fn (Builder $query): Builder => $query
                ->where('type', PaymentStatus::type()->value)
                ->where('code', PaymentStatus::Confirmed->value))
            ->sum('amount');

        return [
            ...$this->document->company($invoice->company),
            'invoice' => $invoice,
            'rows' => $rows,
            'totals' => $this->document->totals($invoice->vat_type, $invoice->vat_amount, $grandTotal),
            'grandTotal' => $this->document->money($grandTotal),
            'outstanding' => $this->document->money(bcsub($grandTotal, $paid, 6)),
        ];
    }
}
