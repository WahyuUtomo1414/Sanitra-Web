<?php

namespace App\Services\Bast;

use App\Enums\Status\BastStatus;
use App\Models\MsEmployee;
use App\Models\MsStatus;
use App\Models\TransBast;
use App\Models\TransProjectHd;
use App\Services\Shared\TransactionDateRule;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Aturan bersama untuk service BAST. */
final class BastDocument
{
    public static function statusId(BastStatus $status): int
    {
        return MsStatus::query()->where('type', BastStatus::type()->value)
            ->where('code', $status->value)->where('active', true)->firstOrFail()->id;
    }

    public static function isSigned(TransBast $bast): bool
    {
        return $bast->status?->code === BastStatus::Signed->value;
    }

    /** BAST dapat diubah, diisi, dan dihapus selama belum ditandatangani (Draft atau Lengkap). */
    public static function ensureNotSigned(TransBast $bast): void
    {
        if (self::isSigned($bast)) {
            throw new DomainException('BAST yang sudah ditandatangani tidak dapat diubah.');
        }
    }

    /** PDF dan unggah dokumen bertanda tangan hanya setelah semua butir wajib terisi. */
    public static function ensureComplete(TransBast $bast, string $message): void
    {
        if ($bast->status?->code === BastStatus::Draft->value) {
            throw new DomainException($message);
        }
    }

    /**
     * Folder foto butir per dokumen; dipakai FileUpload dan pemeriksaan path di service.
     */
    public static function photoDirectory(TransBast $bast): string
    {
        return 'documents/bast/'.$bast->getKey().'/items';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function validate(array $data): array
    {
        return Validator::make($data, [
            'transaction_date' => ['required', 'date'],
            'place' => ['required', 'string', 'max:128'],
            'work_name' => ['required', 'string', 'max:255'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'work_report' => ['nullable', 'string'],
            'handover_by' => ['required', 'integer'],
            'receiver_name' => ['required', 'string', 'max:128'],
            'receiver_position' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string'],
        ], [
            'period_end.after_or_equal' => 'Periode selesai harus sama dengan atau setelah periode mulai.',
        ])->validate();
    }

    /** Tanggal BAST tidak boleh sebelum tanggal project yang diserahterimakan. */
    public static function ensureDateNotBeforeProject(string $date, ?Model $project): void
    {
        if ($project instanceof TransProjectHd) {
            TransactionDateRule::ensureNotBefore($date, $project->transaction_date, 'BAST', 'Project');
        }
    }

    public static function ensureActiveEmployee(int $id): void
    {
        if (! MsEmployee::query()->whereKey($id)->where('active', true)->exists()) {
            throw ValidationException::withMessages(['handover_by' => 'Pihak yang menyerahkan harus karyawan aktif.']);
        }
    }
}
