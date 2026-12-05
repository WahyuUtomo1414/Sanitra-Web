<?php

namespace App\Console\Commands;

use App\Services\Invoice\SendInvoiceDueRemindersService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendInvoiceDueReminders extends Command
{
    protected $signature = 'invoice:due-reminders {--date= : Tanggal acuan Y-m-d (bawaan hari ini)}';

    protected $description = 'Kirim ringkasan invoice belum lunas yang mendekati atau melewati jatuh tempo ke Finance';

    public function handle(SendInvoiceDueRemindersService $sendReminders): int
    {
        $date = $this->option('date') ? CarbonImmutable::parse((string) $this->option('date')) : now();
        $count = $sendReminders->execute($date);

        $this->info("Pengingat jatuh tempo dikirim untuk {$count} invoice.");

        return self::SUCCESS;
    }
}
