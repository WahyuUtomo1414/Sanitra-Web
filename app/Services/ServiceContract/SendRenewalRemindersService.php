<?php

namespace App\Services\ServiceContract;

use App\Enums\RoleName;
use App\Enums\Status\ServiceContractStatus;
use App\Models\MsEmployee;
use App\Models\TransServiceContract;
use App\Models\User;
use App\Notifications\ServiceContractRenewalNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengirim pengingat perpanjangan ke semua Marketing sekali per kontrak, mulai tanggal pengingat (3 bulan sebelum berakhir).
 */
class SendRenewalRemindersService
{
    public function execute(?CarbonInterface $today = null): int
    {
        $today ??= now();

        $contracts = TransServiceContract::query()
            ->whereNull('renewal_reminded_at')
            ->whereDate('renewal_reminder_date', '<=', $today)
            ->whereHas('status', fn ($query) => $query
                ->where('type', ServiceContractStatus::type()->value)
                ->where('code', ServiceContractStatus::Active->value))
            ->get();

        if ($contracts->isEmpty()) {
            return 0;
        }

        $recipients = User::role(RoleName::Marketing->value)->with('employee')->get()
            ->pluck('employee')
            ->filter(fn (?MsEmployee $employee): bool => $employee !== null
                && filter_var((string) $employee->email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique(fn (MsEmployee $employee): string => Str::lower($employee->email));

        foreach ($contracts as $contract) {
            if ($recipients->isEmpty()) {
                Log::warning('Pengingat perpanjangan kontrak tidak memiliki email employee Marketing yang valid.', ['contract_id' => $contract->id]);
            }

            foreach ($recipients as $recipient) {
                try {
                    Notification::route('mail', [$recipient->email => $recipient->name])
                        ->notify(new ServiceContractRenewalNotification($contract));
                } catch (Throwable $exception) {
                    report($exception);
                }
            }

            $contract->update(['renewal_reminded_at' => now()]);
        }

        return $contracts->count();
    }
}
