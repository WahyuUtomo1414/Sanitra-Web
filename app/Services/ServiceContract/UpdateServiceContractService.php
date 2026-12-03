<?php

namespace App\Services\ServiceContract;

use App\Enums\ServiceType;
use App\Enums\Status\ServicePeriodStatus;
use App\Models\TransServiceContract;
use App\Services\Shared\TransactionDateRule;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Lokasi, hari layanan Half Service, supervisor, dan catatan selalu boleh diubah.
 * Tanggal dan jenis layanan hanya boleh diubah selama semua periode masih Terjadwal (periode dibuat ulang).
 */
class UpdateServiceContractService
{
    /** @param  array<string, mixed>  $data */
    public function execute(TransServiceContract $contract, array $data): TransServiceContract
    {
        $data = Validator::make($data, [
            'transaction_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'service_type' => ['required', Rule::enum(ServiceType::class)],
            'service_days' => ['nullable', 'array'],
            'service_days.*' => ['integer', 'between:1,7'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'],
            'supervisor_employee_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string'],
        ])->validate();

        $type = ServiceType::from($data['service_type']);
        $data['service_days'] = CreateServiceContractService::normalizeServiceDays($type, $data['service_days'] ?? null);

        return DB::transaction(function () use ($contract, $data, $type): TransServiceContract {
            $contract = TransServiceContract::query()->with('project.order')->lockForUpdate()->findOrFail($contract->id);
            $start = CarbonImmutable::parse($data['start_date']);
            $end = CarbonImmutable::parse($data['end_date']);

            $scheduleChanged = ! $start->isSameDay($contract->start_date)
                || ! $end->isSameDay($contract->end_date)
                || $type !== $contract->service_type;

            if ($scheduleChanged && $this->hasStartedPeriod($contract)) {
                throw new DomainException('Tanggal dan jenis layanan tidak dapat diubah karena periode layanan sudah berjalan.');
            }

            CreateServiceContractService::ensureSupervisor($data['supervisor_employee_id'] ?? null, $contract->supervisor_employee_id);

            TransactionDateRule::ensureNotBefore($data['transaction_date'], $contract->project?->transaction_date, 'Kontrak', 'Project');

            $months = ServicePeriodPlanner::validateDates(CarbonImmutable::parse($data['transaction_date']), $start, $end);

            $contract->update([
                'transaction_date' => $data['transaction_date'],
                'location' => $data['location'],
                'service_type' => $type,
                'service_days' => $data['service_days'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'period_count' => $months,
                'supervisor_employee_id' => $data['supervisor_employee_id'] ?? null,
                'renewal_reminder_date' => ServicePeriodPlanner::renewalReminderDate($end)->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            if ($scheduleChanged) {
                $contract->periods()->get()->each->forceDelete();
                ServicePeriodPlanner::createPeriods($contract);
            }

            return $contract->refresh();
        });
    }

    private function hasStartedPeriod(TransServiceContract $contract): bool
    {
        return $contract->periods()->whereHas('status', fn ($query) => $query
            ->where('type', ServicePeriodStatus::type()->value)
            ->where('code', '!=', ServicePeriodStatus::Scheduled->value))->exists();
    }
}
