<?php

namespace App\Services\Quotation;

use App\Support\Terms\TermPercentage;

/**
 * Aturan satu skema termin, dipakai Template Termin dan saat template disalin ke quotation:
 * total persentase 100%, threshold progres tidak dobel, dan termin retensi wajib threshold 100%.
 */
class TermScheduleRules
{
    public const RETENTION_THRESHOLD = 100;

    /** Support Service: kontrak minimal 12 bulan, satu termin per bulan. */
    public const MIN_MONTHLY_TERMS = 12;

    /**
     * Pesan pelanggaran pertama, atau null bila skema valid.
     *
     * @param  iterable<array{term_name?: ?string, percentage?: mixed, progress_threshold?: mixed, is_retention?: mixed}>  $rows
     */
    public function firstError(iterable $rows, bool $isMonthly = false): ?string
    {
        $rows = collect($rows)->values();

        if ($rows->isEmpty()) {
            return 'Template harus memiliki minimal satu termin.';
        }

        if (! TermPercentage::isComplete($rows->map(fn (array $row): mixed => $row['percentage'] ?? 0))) {
            return 'Total persentase termin harus 100%.';
        }

        if ($isMonthly) {
            // Termin bulanan Support Service: ditagih per periode, threshold tidak dipakai dan tidak ada retensi.
            if ($rows->count() < self::MIN_MONTHLY_TERMS) {
                return 'Support Service memerlukan minimal 12 termin bulanan.';
            }

            return null;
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
