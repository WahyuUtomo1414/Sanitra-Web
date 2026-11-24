<?php

namespace App\Services\ServiceContract;

use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Models\TransServicePeriod;
use App\Services\Project\CompleteProjectService;
use App\Services\Project\ProjectMutation;
use App\Services\Project\RecalculateProjectProgressService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menutup periode setelah Laporan Pemeliharaan bertanda tangan diunggah. Termin sudah ditagih di awal periode,
 * jadi penutupan hanya mengunci LKH periode itu dan menghitung ulang progres project.
 */
class CloseServicePeriodService
{
    public function __construct(
        public RecalculateProjectProgressService $recalculateProgress,
        public CompleteProjectService $completeProject,
    ) {}

    public static function storageDirectory(TransServicePeriod $period): string
    {
        return 'documents/service-period/'.$period->id;
    }

    /** @param  array{customer_signer_name?: string|null, customer_signer_position?: string|null, notes?: string|null}  $data */
    public function execute(TransServicePeriod $period, string $signedFilePath, array $data = []): TransServicePeriod
    {
        $data = Validator::make($data, [
            'customer_signer_name' => ['nullable', 'string', 'max:128'],
            'customer_signer_position' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string'],
        ])->validate();

        $period = DB::transaction(function () use ($period, $signedFilePath, $data): TransServicePeriod {
            $period = TransServicePeriod::query()->with(['status', 'contract.project'])->lockForUpdate()->findOrFail($period->id);

            if ($period->statusEnum() !== ServicePeriodStatus::Running) {
                throw new DomainException('Hanya periode yang sedang berjalan yang dapat ditutup.');
            }

            if ($period->end_date->gte(now()->startOfDay())) {
                throw new DomainException('Periode baru dapat ditutup setelah bulan '.$period->label().' berakhir.');
            }

            $previousOpen = TransServicePeriod::query()->where('contract_id', $period->contract_id)
                ->where('period_no', '<', $period->period_no)
                ->whereHas('status', fn ($query) => $query
                    ->where('type', ServicePeriodStatus::type()->value)
                    ->where('code', '!=', ServicePeriodStatus::Closed->value))
                ->exists();
            if ($previousOpen) {
                throw new DomainException('Tutup periode sebelumnya terlebih dahulu.');
            }

            if (dirname($signedFilePath) !== self::storageDirectory($period) || ! Storage::disk('local')->exists($signedFilePath)) {
                throw ValidationException::withMessages(['signed_file_path' => 'Laporan Pemeliharaan bertanda tangan wajib diunggah.']);
            }

            $period->update([
                'signed_file_path' => $signedFilePath,
                'customer_signer_name' => $data['customer_signer_name'] ?? null,
                'customer_signer_position' => $data['customer_signer_position'] ?? null,
                'notes' => $data['notes'] ?? $period->notes,
                'closed_by' => auth()->id(),
                'closed_at' => now(),
                'status_id' => ProjectMutation::statusId(ServicePeriodStatus::type()->value, ServicePeriodStatus::Closed->value),
            ]);

            $contract = $period->contract;
            if ($contract->closedPeriodCount() >= $contract->period_count) {
                $contract->update(['status_id' => ProjectMutation::statusId(ServiceContractStatus::type()->value, ServiceContractStatus::Ended->value)]);
            }

            $this->recalculateProgress->execute($contract->project);
            $this->completeProject->execute($contract->project);

            return $period->refresh();
        });

        return $period;
    }
}
