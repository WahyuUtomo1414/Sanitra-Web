<?php

namespace App\Console\Commands;

use App\Services\ServiceContract\ActivateServicePeriodsService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class ActivateServicePeriods extends Command
{
    protected $signature = 'service:activate-periods {--date= : Tanggal acuan Y-m-d (bawaan hari ini)}';

    protected $description = 'Aktifkan periode Support Service yang sudah dimulai dan tandai termin-nya Siap Ditagih';

    public function handle(ActivateServicePeriodsService $activatePeriods): int
    {
        $date = $this->option('date') ? CarbonImmutable::parse((string) $this->option('date')) : now();
        $count = $activatePeriods->execute($date);

        $this->info("{$count} periode layanan diaktifkan.");

        return self::SUCCESS;
    }
}
