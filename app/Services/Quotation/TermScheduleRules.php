<?php

namespace App\Services\Quotation;

/**
 * Aturan satu skema termin, dipakai Template Termin dan saat template disalin ke quotation:
 * total persentase 100%, threshold progres tidak dobel, dan termin retensi wajib threshold 100%.
 */
class TermScheduleRules
{
    public const RETENTION_THRESHOLD = 100;

    /**
     * Pesan pelanggaran pertama, atau null bila skema valid.
     *
     * @param  iterable<array{term_name?: ?string, percentage?: mixed, progress_threshold?: mixed, is_retention?: mixed}>  $rows
     */
    public function firstError(iterable $rows): ?string
    {
        $rows = collect($rows)->values();

        if ($rows->isEmpty()) {
            return 'Template harus memiliki minimal satu termin.';
        }

        if ((int) $rows->sum(fn (array $row): int => (int) ($row['percentage'] ?? 0)) !== 100) {
            return 'Total persentase termin harus 100%.';
        }

        if ($rows->map(fn (array $row): int => (int) ($row['progress_threshold'] ?? 0))->duplicates()->isNotEmpty()) {
            return 'Threshold progres antartermin tidak boleh sama.';
        }

        $invalidRetention = $rows->first(fn (array $row): bool => (bool) ($row['is_retention'] ?? false)
            && (int) ($row['progress_threshold'] ?? 0) !== self::RETENTION_THRESHOLD);

        if ($invalidRetention !== null) {
            return sprintf('Termin retensi "%s" harus memakai threshold progres 100%%.', $invalidRetention['term_name'] ?? '-');
        }

        return null;
    }
}
