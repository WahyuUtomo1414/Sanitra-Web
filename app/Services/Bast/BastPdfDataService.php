<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\TransBastHd;
use App\Models\TransProjectHd;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BastPdfDataService
{
    /** @return array<string, mixed> */
    public function execute(TransBastHd $bast): array
    {
        return DB::transaction(function () use ($bast): array {
            $bast = TransBastHd::query()->lockForUpdate()->findOrFail($bast->id);
            if (! in_array($bast->status?->code, [BastStatus::Complete->value, BastStatus::Signed->value], true)) {
                throw new DomainException('PDF hanya dapat dicetak setelah BAST lengkap.');
            }

            $bast->load(['reference', 'client', 'template', 'handoverBy', 'items']);
            $project = $bast->reference;
            if (! $project instanceof TransProjectHd) {
                throw new DomainException('Project rujukan BAST tidak tersedia.');
            }

            $company = $project->company;
            $logoData = null;
            if ($company?->logo && Storage::disk('public')->exists($company->logo)) {
                $mime = Storage::disk('public')->mimeType($company->logo) ?: 'image/png';
                $logoData = 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($company->logo));
            }

            return [
                'bast' => $bast,
                'project' => $project,
                'company' => $company,
                'client' => $bast->client,
                'template' => $bast->template,
                'items' => $bast->items,
                'handoverBy' => $bast->handoverBy,
                'logoData' => $logoData,
            ];
        });
    }
}
