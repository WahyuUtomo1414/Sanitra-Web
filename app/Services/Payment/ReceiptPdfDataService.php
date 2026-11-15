<?php

namespace App\Services\Payment;

use App\Enums\Status\PaymentStatus;
use App\Models\TransSalesPayment;
use App\Services\Shared\PdfDocumentDataService;
use App\Support\Formatting\IndonesianMoneyFormatter;
use DomainException;

class ReceiptPdfDataService
{
    public function __construct(private PdfDocumentDataService $document) {}

    /** @return array<string, mixed> */
    public function execute(TransSalesPayment $payment): array
    {
        $payment->load(['status', 'invoice.company.picEmployee', 'invoice.client']);

        if ($payment->status?->code !== PaymentStatus::Confirmed->value) {
            throw new DomainException('Kwitansi hanya tersedia untuk pembayaran yang sudah dikonfirmasi.');
        }

        return [
            ...$this->document->company($payment->invoice?->company),
            'payment' => $payment,
            'invoice' => $payment->invoice,
            'amount' => $this->document->money($payment->amount),
            'amountInWords' => IndonesianMoneyFormatter::terbilang($payment->amount),
        ];
    }
}
