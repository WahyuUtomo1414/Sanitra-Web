<?php

namespace App\Services\Invoice;

use App\Enums\RoleName;
use App\Enums\Status\InvoiceStatus;
use App\Models\MsEmployee;
use App\Models\TransSalesInvoiceHd;
use App\Models\User;
use App\Notifications\InvoiceDueReminderNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pengecekan harian (SRS 3.12): satu email ringkasan ke Finance berisi invoice Unpaid yang jatuh tempo dalam
 * {@see self::DAYS_BEFORE_DUE} hari ke depan atau sudah lewat jatuh tempo. Tidak dikirim bila daftarnya kosong.
 */
class SendInvoiceDueRemindersService
{
    public const DAYS_BEFORE_DUE = 3;

    public function execute(?CarbonInterface $today = null): int
    {
        $today ??= now();

        $invoices = TransSalesInvoiceHd::query()
            ->whereRelation('status', 'code', InvoiceStatus::Unpaid->value)
            ->whereDate('due_date', '<=', $today->copy()->addDays(self::DAYS_BEFORE_DUE))
            ->with(['client', 'status'])
            ->orderBy('due_date')
            ->get();

        if ($invoices->isEmpty()) {
            return 0;
        }

        $recipients = User::role(RoleName::Finance->value)->with('employee')->get()
            ->pluck('employee')
            ->filter(fn (?MsEmployee $employee): bool => $employee !== null
                && filter_var((string) $employee->email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique(fn (MsEmployee $employee): string => Str::lower($employee->email));

        if ($recipients->isEmpty()) {
            Log::warning('Pengingat jatuh tempo invoice tidak memiliki email employee Finance yang valid.', ['invoice_count' => $invoices->count()]);
        }

        foreach ($recipients as $recipient) {
            try {
                Notification::route('mail', [$recipient->email => $recipient->name])
                    ->notify(new InvoiceDueReminderNotification($invoices, $today));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $invoices->count();
    }
}
