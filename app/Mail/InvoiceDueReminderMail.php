<?php

namespace App\Mail;

use App\Filament\Resources\TransSalesInvoiceHds\TransSalesInvoiceHdResource;
use App\Models\TransSalesInvoiceHd;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/**
 * Ringkasan harian ke Finance: invoice belum lunas yang mendekati atau melewati jatuh tempo.
 */
class InvoiceDueReminderMail extends SanitraMail
{
    /**
     * @param  Collection<int, TransSalesInvoiceHd>  $invoices
     */
    public function __construct(public readonly Collection $invoices, public readonly CarbonInterface $today)
    {
        parent::__construct();
    }

    public function envelope(): Envelope
    {
        $overdue = $this->invoices->filter(fn (TransSalesInvoiceHd $invoice): bool => $invoice->due_date->lt($this->today->copy()->startOfDay()))->count();

        return new Envelope(
            subject: sprintf('[Sanitra] Pengingat Jatuh Tempo — %d invoice belum lunas (%d lewat jatuh tempo)', $this->invoices->count(), $overdue),
        );
    }

    public function content(): Content
    {
        $today = $this->today->copy()->startOfDay();

        return new Content(
            view: 'emails.invoice-due-reminder',
            with: [
                'company' => $this->company,
                'logoData' => $this->logoData,
                'rows' => $this->invoices->map(function (TransSalesInvoiceHd $invoice) use ($today): array {
                    $days = (int) $today->diffInDays($invoice->due_date->copy()->startOfDay(), false);

                    return [
                        'code' => $invoice->code,
                        'url' => TransSalesInvoiceHdResource::getUrl('view', ['record' => $invoice->id]),
                        'client' => $invoice->client?->name,
                        'remaining' => 'Rp '.number_format((float) $invoice->remainingAmount(), 0, ',', '.'),
                        'dueDate' => $invoice->due_date->translatedFormat('d M Y'),
                        'dueLabel' => match (true) {
                            $days < 0 => 'Lewat '.abs($days).' hari',
                            $days === 0 => 'Hari ini',
                            default => $days.' hari lagi',
                        },
                        'overdue' => $days < 0,
                    ];
                })->all(),
                'actionUrl' => TransSalesInvoiceHdResource::getUrl('index'),
            ],
        );
    }
}
