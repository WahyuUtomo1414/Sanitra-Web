<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\TransBastHd;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UploadSignedBastService
{
    public function execute(TransBastHd $bast, string $signedFilePath): TransBastHd
    {
        return DB::transaction(function () use ($bast, $signedFilePath): TransBastHd {
            $bast = TransBastHd::query()->lockForUpdate()->findOrFail($bast->id);
            if ($bast->status?->code !== BastStatus::Complete->value) {
                throw new DomainException('Dokumen bertanda tangan hanya dapat diunggah setelah BAST lengkap.');
            }

            if (dirname($signedFilePath) !== 'documents/bast/'.$bast->id.'/signed'
                || ! Storage::disk('local')->exists($signedFilePath)) {
                throw ValidationException::withMessages(['signed_file_path' => 'File dokumen bertanda tangan wajib diunggah.']);
            }

            $bast->update([
                'signed_file_path' => $signedFilePath,
                'status_id' => BastDocument::statusId(BastStatus::Signed),
            ]);

            return $bast->refresh();
        });
    }
}
