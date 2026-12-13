<?php

namespace App\Services\Bast;

use App\Enums\AutoCodePrefix;
use App\Enums\BastKind;
use App\Enums\Status\BastStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\MsBastTemplate;
use App\Models\MsBastTemplateDt;
use App\Models\TransBast;
use App\Models\TransProjectHd;
use App\Services\Shared\GenerateCodeService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateBastService
{
    public function __construct(
        private GenerateCodeService $generateCode,
        private RecalculateBastStatusService $recalculate,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(TransProjectHd $project, array $data): TransBast
    {
        // Support Service memakai Laporan Pemeliharaan bulanan bertanda tangan sebagai bukti pekerjaan.
        if ($project->loadMissing('projectType')->isSupportService()) {
            throw new DomainException('Project Support Service tidak memakai BAST. Bukti pekerjaan berupa Laporan Pemeliharaan per periode.');
        }

        $details = BastDocument::validate($data);
        $reference = Validator::make($data, [
            'kind' => ['nullable', Rule::enum(BastKind::class)],
            'project_dt_id' => ['required', 'integer'],
            'template_id' => [Rule::requiredIf(($data['kind'] ?? null) !== BastKind::Direct->value), 'nullable', 'integer'],
        ], [
            'project_dt_id.required' => 'Tahap pekerjaan wajib dipilih.',
            'template_id.required' => 'Template BAST wajib dipilih.',
        ])->validate();
        // Tanpa jenis dianggap Dengan Pemeriksaan (perilaku SRS v2.0).
        $kind = BastKind::tryFrom((string) ($reference['kind'] ?? '')) ?? BastKind::Inspection;
        $templateId = $kind === BastKind::Inspection ? (int) $reference['template_id'] : null;
        $stageId = (int) $reference['project_dt_id'];

        return DB::transaction(function () use ($project, $details, $templateId, $stageId): TransBast {
            $project = TransProjectHd::query()->with('status')->lockForUpdate()->findOrFail($project->id);

            if ($project->status?->code === ProjectStatus::Cancelled->value) {
                throw new DomainException('BAST tidak dapat dibuat untuk project yang dibatalkan.');
            }

            // BAST per tahap besar (mis. BAST I); sub-pekerjaan Konstruksi tidak diterima.
            if (! $project->stages()->whereKey($stageId)->whereNull('parent_id')->exists()) {
                throw ValidationException::withMessages(['project_dt_id' => 'Tahap tidak termasuk project ini.']);
            }

            $template = $templateId === null ? null : MsBastTemplate::query()->usableFor($project->project_type_id)->find($templateId);

            if ($templateId !== null && $template === null) {
                throw ValidationException::withMessages(['template_id' => 'Template BAST tidak aktif atau tidak berlaku untuk tipe project ini.']);
            }

            $templateItems = $template?->details()->where('active', true)->with('bastItem')->get() ?? collect();

            if ($template !== null && $templateItems->isEmpty()) {
                throw ValidationException::withMessages(['template_id' => 'Template BAST belum memiliki butir.']);
            }

            BastDocument::ensureActiveEmployee((int) $details['handover_by']);
            BastDocument::ensureDateNotBeforeProject($details['transaction_date'], $project);

            /** @var TransBast $bast */
            $bast = $project->basts()->create([
                ...$details,
                'code' => $this->generateCode->next(AutoCodePrefix::TransBast),
                'project_dt_id' => $stageId,
                'template_id' => $template?->id,
                'document_title' => $template?->document_title,
                'client_id' => $project->client_id,
                'status_id' => BastDocument::statusId(BastStatus::Draft),
            ]);

            // BAST Langsung tidak punya butir sehingga langsung Lengkap. Butir disalin, jadi perubahan template sesudahnya tidak mengubah dokumen yang sudah ada.
            $templateItems->values()->each(fn (MsBastTemplateDt $templateItem, int $index) => $bast->items()->create([
                'bast_item_id' => $templateItem->bast_item_id,
                'sequence' => $index + 1,
                'question' => $templateItem->bastItem->question,
                'is_required' => $templateItem->is_required,
                'allow_photo' => $templateItem->bastItem->allow_photo,
            ]));

            $this->recalculate->execute($bast);

            return $bast->refresh();
        });
    }
}
