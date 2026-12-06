<?php

namespace App\Services\ServiceContract;

use App\Enums\ServiceChecklistSection;
use App\Enums\ServiceCondition;
use App\Enums\ServiceWorkStatus;
use App\Models\TransServiceDailyHd;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menyimpan isi LKH Draft/Ditolak (boleh belum lengkap). Baris tanpa id dan baris bagian D adalah pekerjaan Lain-lain;
 * baris Lain-lain yang tidak dikirim lagi dihapus.
 */
class SaveDailyReportService
{
    /** Sama dengan batas Textarea panel (kolom TEXT MySQL maksimal 65.535 byte). */
    public const MAX_TEXT_LENGTH = 5000;

    /**
     * @param  array{notes?: string|null, rows?: array<int, array{id?: int|string|null, task_name?: string|null, condition?: string|null,
     *     work_status?: string|null, remarks?: string|null}>}  $data
     */
    public function execute(TransServiceDailyHd $report, array $data): TransServiceDailyHd
    {
        $data = Validator::make($data, [
            'notes' => ['nullable', 'string', 'max:'.self::MAX_TEXT_LENGTH],
            'rows' => ['array'],
            'rows.*.id' => ['nullable', 'integer'],
            'rows.*.task_name' => ['nullable', 'string', 'max:255'],
            'rows.*.condition' => ['nullable', Rule::enum(ServiceCondition::class)],
            'rows.*.work_status' => ['nullable', Rule::enum(ServiceWorkStatus::class)],
            'rows.*.remarks' => ['nullable', 'string', 'max:'.self::MAX_TEXT_LENGTH],
        ], [], [
            'notes' => 'Catatan',
            'rows.*.task_name' => 'Nama pekerjaan lain',
            'rows.*.remarks' => 'Keterangan',
        ])->validate();

        return DB::transaction(function () use ($report, $data): TransServiceDailyHd {
            $report = TransServiceDailyHd::query()->with(['contract', 'period'])->lockForUpdate()->findOrFail($report->id);
            self::ensureEditable($report);

            $existing = $report->details()->get()->keyBy('id');
            $keptExtraIds = [];
            $nextExtraSequence = (int) $existing->where('section', ServiceChecklistSection::D)->max('sequence');

            foreach ($data['rows'] ?? [] as $row) {
                $attributes = [
                    'condition' => $row['condition'] ?? null,
                    'work_status' => $row['work_status'] ?? null,
                    'remarks' => filled($row['remarks'] ?? null) ? trim((string) $row['remarks']) : null,
                ];
                $detail = isset($row['id']) ? $existing->get((int) $row['id']) : null;

                if ($detail !== null) {
                    if ($detail->section === ServiceChecklistSection::D) {
                        $attributes['task_name'] = trim((string) ($row['task_name'] ?? $detail->task_name));
                        $keptExtraIds[] = $detail->id;
                    }
                    $detail->update($attributes);

                    continue;
                }

                $taskName = trim((string) ($row['task_name'] ?? ''));
                if ($taskName === '') {
                    continue;
                }

                $created = $report->details()->create([
                    ...$attributes,
                    'section' => ServiceChecklistSection::D,
                    'group_name' => null,
                    'group_sequence' => 1,
                    'task_name' => $taskName,
                    'sequence' => ++$nextExtraSequence,
                ]);
                $keptExtraIds[] = $created->id;
            }

            $existing->where('section', ServiceChecklistSection::D)
                ->reject(fn ($detail): bool => in_array($detail->id, $keptExtraIds, true))
                ->each->forceDelete();

            $report->update(['notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null]);

            return $report->refresh();
        });
    }

    public static function ensureEditable(TransServiceDailyHd $report): void
    {
        DailyReportGuard::ensureOwner($report, auth()->user());
        DailyReportGuard::ensureServiceRunning($report->contract);
        DailyReportGuard::ensurePeriodRunning($report->period);

        if (! $report->statusEnum()?->isEditable()) {
            throw new DomainException('LKH yang sudah dikirim atau diverifikasi tidak dapat diubah.');
        }

        if (DailyReportGuard::isFillingClosed($report)) {
            throw new DomainException(DailyReportGuard::PAST_DATE_MESSAGE);
        }
    }
}
