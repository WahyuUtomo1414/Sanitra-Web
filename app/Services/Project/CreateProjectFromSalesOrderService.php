<?php

namespace App\Services\Project;

use App\Enums\AutoCodePrefix;
use App\Enums\ProjectCategory;
use App\Enums\RoleName;
use App\Enums\Status\OrderStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\MsEmployee;
use App\Models\MsProjectType;
use App\Models\MsProjectWorkflow;
use App\Models\MsStatus;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use App\Models\User;
use App\Notifications\ProjectCreatedNotification;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use App\Services\Shared\GenerateCodeService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

use function Illuminate\Support\defer;

class CreateProjectFromSalesOrderService
{
    public function __construct(
        public GenerateCodeService $generateCode,
        public CreateProjectStagesService $createStages,
        public CreateProjectPlanningService $createPlanning,
        public CheckTermReadyToBillService $checkTerms,
    ) {}

    /** @param array{pic_employee_id: int|string, project_name: string, start_date: string, end_date: string, notes?: string|null} $data */
    public function execute(TransSalesOrderHd $order, array $data): TransProjectHd
    {
        $data = Validator::make($data, [
            'pic_employee_id' => ['required', 'integer'],
            'project_name' => ['required', 'string', 'max:128'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($order, $data): TransProjectHd {
            $order = TransSalesOrderHd::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status?->code !== OrderStatus::Open->value || $order->project()->exists()) {
                throw new DomainException('Project hanya dapat dibuat sekali dari Sales Order yang sedang berjalan.');
            }

            if (! MsEmployee::query()->whereKey($data['pic_employee_id'])
                ->where('company_id', $order->company_id)->where('active', true)->exists()) {
                throw new DomainException('PIC harus karyawan aktif dari perusahaan penerbit.');
            }

            $isSupportService = MsProjectType::query()->find($order->project_type_id)?->category === ProjectCategory::SupportService;

            $workflows = MsProjectWorkflow::query()
                ->where('type_id', $order->project_type_id)
                ->where('active', true)
                ->orderBy('sequence')
                ->get();

            // Support Service tidak memakai tahap: pekerjaan berjalan lewat kontrak layanan dan periode bulanan.
            if (! $isSupportService && ($workflows->isEmpty() || (int) $workflows->sum('progress_weight') !== 100)) {
                throw new DomainException('Workflow project aktif harus memiliki total bobot 100%.');
            }

            if ($workflows->contains(fn (MsProjectWorkflow $workflow): bool => Str::length($workflow->name) > 128)) {
                throw new DomainException('Nama tahap workflow tidak boleh melebihi 128 karakter.');
            }

            $project = TransProjectHd::query()->create([
                'code' => $this->generateCode->next(AutoCodePrefix::TransProjectHd),
                'transaction_date' => now()->toDateString(),
                'order_hd_id' => $order->id,
                'client_id' => $order->client_id,
                'company_id' => $order->company_id,
                'project_type_id' => $order->project_type_id,
                'pic_employee_id' => $data['pic_employee_id'],
                'project_name' => $data['project_name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'progress_percentage' => 0,
                'notes' => $data['notes'] ?? null,
                'status_id' => MsStatus::query()
                    ->where('type', ProjectStatus::type()->value)
                    ->where('code', ProjectStatus::OnProgress->value)
                    ->where('active', true)
                    ->firstOrFail()->id,
            ]);

            // KS-09: project Konstruksi menunggu planning final sebelum punya tahap.
            // Support Service: tanpa tahap; termin bulanan baru Siap Ditagih saat periode kontrak dimulai.
            if (! $isSupportService) {
                if ($project->isConstruction()) {
                    $this->createPlanning->execute($project, $workflows);
                } else {
                    $this->createStages->execute($project, $workflows);
                }

                $this->checkTerms->execute($order, 0);
            }

            // Email dikirim setelah halaman merespons, lihat NotifyTermReadyToBillService::executeAfterResponse().
            DB::afterCommit(fn () => defer(fn () => $this->notifyProjectCreated($project), always: true));

            return $project;
        });
    }

    private function notifyProjectCreated(TransProjectHd $project): void
    {
        $project->loadMissing(['order', 'picEmployee']);
        $technicalEmployees = User::role([RoleName::Ppic->value, RoleName::Teknis->value])
            ->with(['employee', 'roles'])
            ->get()
            ->filter(fn (User $user): bool => in_array(ProjectCompanyScope::companyIdFor($user), [null, $project->company_id], true))
            ->pluck('employee')
            ->filter(fn (?MsEmployee $employee): bool => $employee !== null
                && filter_var((string) $employee->email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique(fn (MsEmployee $employee): string => Str::lower($employee->email));
        $notification = new ProjectCreatedNotification($project);

        if ($technicalEmployees->isEmpty()) {
            Log::warning('Notifikasi project dibuat tidak memiliki email employee Teknis yang valid.', [
                'project_id' => $project->id,
            ]);
        }

        foreach ($technicalEmployees as $recipient) {
            try {
                Notification::route('mail', [$recipient->email => $recipient->name])->notify($notification);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $picEmail = $project->picEmployee?->email;

        if (
            $picEmail !== null
            && filter_var($picEmail, FILTER_VALIDATE_EMAIL)
            && ! $technicalEmployees->contains(fn (MsEmployee $employee): bool => strcasecmp($employee->email, $picEmail) === 0)
        ) {
            try {
                Notification::route('mail', [$picEmail => $project->picEmployee->name])->notify($notification);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
