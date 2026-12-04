<?php

namespace App\Services\Bast;

use App\Enums\AutoCodePrefix;
use App\Enums\Status\BastStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\TransBast;
use App\Models\TransProjectHd;
use App\Services\Shared\GenerateCodeService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateBastService
{
    public function __construct(private GenerateCodeService $generateCode) {}

    /** @param array<string, mixed> $data */
    public function execute(TransProjectHd $project, array $data): TransBast
    {
        // Support Service memakai Laporan Pemeliharaan bulanan bertanda tangan sebagai bukti pekerjaan.
        if ($project->loadMissing('projectType')->isSupportService()) {
            throw new DomainException('Project Support Service tidak memakai BAST. Bukti pekerjaan berupa Laporan Pemeliharaan per periode.');
        }

        $details = BastDocument::validate($data);
        $stageId = $data['project_dt_id'] ?? null;

        return DB::transaction(function () use ($project, $details, $stageId): TransBast {
            $project = TransProjectHd::query()->with('status')->lockForUpdate()->findOrFail($project->id);

            if ($project->status?->code === ProjectStatus::Cancelled->value) {
                throw new DomainException('BAST tidak dapat dibuat untuk project yang dibatalkan.');
            }

            if ($stageId !== null && ! $project->stages()->whereKey($stageId)->exists()) {
                throw ValidationException::withMessages(['project_dt_id' => 'Tahap tidak termasuk project ini.']);
            }

            BastDocument::ensureActiveEmployee((int) $details['handover_by']);
            BastDocument::ensureDateNotBeforeProject($details['transaction_date'], $project);

            return $project->basts()->create([
                ...$details,
                'code' => $this->generateCode->next(AutoCodePrefix::TransBast),
                'project_dt_id' => $stageId,
                'client_id' => $project->client_id,
                'status_id' => BastDocument::statusId(BastStatus::Draft),
            ]);
        });
    }
}
