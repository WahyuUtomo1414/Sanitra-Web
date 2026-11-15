<?php

namespace App\Services\Bast;

use App\Enums\AutoCodePrefix;
use App\Enums\Status\BastStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\MsBastTemplate;
use App\Models\TransBastHd;
use App\Models\TransProjectHd;
use App\Services\Shared\GenerateCodeService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateBastService
{
    public function __construct(
        private GenerateCodeService $generateCode,
        private RecalculateBastStatusService $recalculate,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(TransProjectHd $project, array $data): TransBastHd
    {
        $header = BastDocument::validateHeader($data);
        $templateId = Validator::make($data, ['template_id' => ['required', 'integer']])->validate()['template_id'];

        return DB::transaction(function () use ($project, $header, $templateId): TransBastHd {
            $project = TransProjectHd::query()->lockForUpdate()->findOrFail($project->id);
            if ($project->status?->code === ProjectStatus::Cancelled->value) {
                throw new DomainException('BAST tidak dapat dibuat untuk project yang dibatalkan.');
            }

            $template = MsBastTemplate::query()->lockForUpdate()->find($templateId);
            if (! $template?->active || ($template->project_type_id !== null
                && (int) $template->project_type_id !== (int) $project->project_type_id)) {
                throw new DomainException('Template BAST tidak berlaku untuk tipe project ini.');
            }

            $items = $template->items()->where('active', true)->with('bastItem')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw new DomainException('Template BAST belum memiliki butir.');
            }
            if ($items->contains(fn ($item): bool => ! $item->bastItem?->active)) {
                throw new DomainException('Template BAST memiliki butir yang tidak aktif.');
            }

            if ($items->duplicates('sequence')->isNotEmpty()) {
                throw new DomainException('Urutan butir template BAST harus unik.');
            }

            BastDocument::ensureActiveEmployee((int) $header['handover_by']);
            $bast = $project->basts()->create([
                ...$header,
                'code' => $this->generateCode->next(AutoCodePrefix::TransBastHd),
                'template_id' => $template->id,
                'client_id' => $project->client_id,
                'status_id' => BastDocument::statusId(BastStatus::Draft),
            ]);

            foreach ($items as $item) {
                $bast->items()->create([
                    'bast_item_id' => $item->bast_item_id,
                    'sequence' => $item->sequence,
                    'question' => $item->bastItem->question,
                    'is_required' => $item->is_required,
                    'allow_photo' => $item->bastItem->allow_photo,
                ]);
            }

            $this->recalculate->execute($bast);

            return $bast->refresh();
        });
    }
}
