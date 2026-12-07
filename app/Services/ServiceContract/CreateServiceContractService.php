<?php

namespace App\Services\ServiceContract;

use App\Enums\AutoCodePrefix;
use App\Enums\EmployeePosition;
use App\Enums\ServiceType;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Models\MsEmployee;
use App\Models\TransProjectHd;
use App\Models\TransServiceContract;
use App\Services\Project\ProjectMutation;
use App\Services\Shared\GenerateCodeService;
use App\Services\Shared\TransactionDateRule;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Membuat kontrak layanan Support Service beserta operator dan semua periode bulanannya.
 */
class CreateServiceContractService
{
    public function __construct(
        public GenerateCodeService $generateCode,
        public ActivateServicePeriodsService $activatePeriods,
    ) {}

    /**
     * @param  array{transaction_date: string, location: string, service_type: string, service_days?: array<int, int|string>|null,
     *     start_date: string, end_date: string, supervisor_employee_id?: int|string|null, notes?: string|null,
     *     operators: array<int, array{employee_id: int|string, is_primary?: bool|null}>}  $data
     */
    public function execute(TransProjectHd $project, array $data): TransServiceContract
    {
        $data = self::validate($data);

        $contract = DB::transaction(function () use ($project, $data): TransServiceContract {
            [, $project] = ProjectMutation::lockProject($project);
            $project->loadMissing(['projectType', 'status']);

            if (! $project->isSupportService()) {
                throw new DomainException('Kontrak layanan hanya untuk project Support Service.');
            }

            if ($project->status?->code !== ProjectStatus::OnProgress->value) {
                throw new DomainException('Kontrak layanan hanya dapat dibuat untuk project yang sedang berjalan.');
            }

            if ($project->serviceContract()->withTrashed()->exists()) {
                throw new DomainException('Project ini sudah memiliki kontrak layanan.');
            }

            TransactionDateRule::ensureNotBefore($data['transaction_date'], $project->transaction_date, 'Kontrak', 'Project');

            $start = CarbonImmutable::parse($data['start_date']);
            $end = CarbonImmutable::parse($data['end_date']);
            $months = ServicePeriodPlanner::validateDates(CarbonImmutable::parse($data['transaction_date']), $start, $end);

            self::ensureEmployees($project, $data);

            $contract = $project->serviceContract()->create([
                'code' => $this->generateCode->next(AutoCodePrefix::TransServiceContract),
                'transaction_date' => $data['transaction_date'],
                'location' => $data['location'],
                'service_type' => $data['service_type'],
                'service_days' => $data['service_days'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'period_count' => $months,
                'supervisor_employee_id' => $data['supervisor_employee_id'] ?? null,
                'renewal_reminder_date' => ServicePeriodPlanner::renewalReminderDate($end)->toDateString(),
                'notes' => $data['notes'] ?? null,
                'status_id' => ProjectMutation::statusId(ServiceContractStatus::type()->value, ServiceContractStatus::Active->value),
            ]);
            $contract->setRelation('project', $project);

            foreach ($data['operators'] as $operator) {
                $contract->operators()->create([
                    'employee_id' => $operator['employee_id'],
                    'is_primary' => (bool) ($operator['is_primary'] ?? false),
                    'start_date' => $start->toDateString(),
                ]);
            }

            ServicePeriodPlanner::createPeriods($contract);

            return $contract;
        });

        // Periode bulan berjalan langsung aktif (dan ditagih) bila pelaksanaan sudah dimulai.
        $this->activatePeriods->execute(contract: $contract);

        return $contract->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function validate(array $data): array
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
            'operators' => ['required', 'array', 'min:1'],
            'operators.*.employee_id' => ['required', 'integer'],
            'operators.*.is_primary' => ['nullable', 'boolean'],
        ], [
            'operators.required' => 'Minimal satu operator lapangan wajib diisi.',
            'operators.min' => 'Minimal satu operator lapangan wajib diisi.',
        ])->validate();

        $data['service_days'] = self::normalizeServiceDays(ServiceType::from($data['service_type']), $data['service_days'] ?? null);

        $primaryCount = collect($data['operators'])->filter(fn (array $operator): bool => (bool) ($operator['is_primary'] ?? false))->count();
        if ($primaryCount !== 1) {
            throw ValidationException::withMessages(['operators' => 'Pilih tepat satu operator utama.']);
        }

        if (collect($data['operators'])->pluck('employee_id')->map(fn ($id): int => (int) $id)->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['operators' => 'Operator yang sama tidak boleh dipilih dua kali.']);
        }

        return $data;
    }

    /**
     * Half Service wajib memilih minimal 1 hari layanan; Full Service tidak menyimpan hari.
     *
     * @param  array<int, int|string>|null  $days
     * @return array<int, int>|null
     */
    public static function normalizeServiceDays(ServiceType $type, ?array $days): ?array
    {
        if ($type === ServiceType::Full) {
            return null;
        }

        $days = collect($days ?? [])->map(fn ($day): int => (int) $day)->unique()->sort()->values()->all();

        if (count($days) < 1) {
            throw ValidationException::withMessages(['service_days' => 'Half Service wajib memilih minimal 1 hari layanan.']);
        }

        return $days;
    }

    /** @param  array<string, mixed>  $data */
    private static function ensureEmployees(TransProjectHd $project, array $data): void
    {
        $operatorIds = collect($data['operators'])->pluck('employee_id')->map(fn ($id): int => (int) $id)->unique();
        $validOperators = MsEmployee::query()->whereKey($operatorIds->all())->activeWithPosition(EmployeePosition::Operator)->count();

        if ($validOperators !== $operatorIds->count()) {
            throw ValidationException::withMessages(['operators' => 'Operator harus karyawan aktif berjabatan Operator.']);
        }

        self::ensureSupervisor($data['supervisor_employee_id'] ?? null);
    }

    /** Supervisor (opsional) harus karyawan aktif berjabatan Supervisor; $currentId boleh dipertahankan saat ubah kontrak. */
    public static function ensureSupervisor(int|string|null $supervisorId, int|string|null $currentId = null): void
    {
        if (blank($supervisorId) || (filled($currentId) && (int) $supervisorId === (int) $currentId)) {
            return;
        }

        if (! MsEmployee::query()->whereKey($supervisorId)->activeWithPosition(EmployeePosition::Supervisor)->exists()) {
            throw ValidationException::withMessages(['supervisor_employee_id' => 'Supervisor harus karyawan aktif berjabatan Supervisor.']);
        }
    }
}
