<?php

namespace App\Console\Commands;

use App\Services\ServiceContract\SendRenewalRemindersService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendServiceRenewalReminders extends Command
{
    protected $signature = 'service:renewal-reminders {--date= : Tanggal acuan Y-m-d (bawaan hari ini)}';

    protected $description = 'Kirim pengingat perpanjangan kontrak Support Service ke Marketing (3 bulan sebelum berakhir)';

    public function handle(SendRenewalRemindersService $sendReminders): int
    {
        $date = $this->option('date') ? CarbonImmutable::parse((string) $this->option('date')) : now();
        $count = $sendReminders->execute($date);

        $this->info("Pengingat dikirim untuk {$count} kontrak.");

        return self::SUCCESS;
    }
}
