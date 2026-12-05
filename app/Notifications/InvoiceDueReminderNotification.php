<?php

namespace App\Notifications;

use App\Mail\InvoiceDueReminderMail;
use App\Models\TransSalesInvoiceHd;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class InvoiceDueReminderNotification extends Notification
{
    /**
     * @param  Collection<int, TransSalesInvoiceHd>  $invoices
     */
    public function __construct(public readonly Collection $invoices, public readonly CarbonInterface $today) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): Mailable
    {
        return (new InvoiceDueReminderMail($this->invoices, $this->today))->toNotifiable($notifiable, $this);
    }
}
