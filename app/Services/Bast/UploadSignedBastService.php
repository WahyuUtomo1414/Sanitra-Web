<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\TransBast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UploadSignedBastService
{
    public function execute(TransBast $bast, string $signedFilePath): TransBast
    {
        return DB::transaction(function () use ($bast, $signedFilePath): TransBast {
            $bast = TransBast::query()->with('status')->lockForUpdate()->findOrFail($bast->id);
            BastDocument::ensureNotSigned($bast);
            BastDocument::ensureComplete($bast, 'Dokumen bertanda tangan hanya dapat diunggah setelah semua butir wajib terisi.');

            if (dirname($signedFilePath) !== 'documents/bast/'.$bast->id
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
