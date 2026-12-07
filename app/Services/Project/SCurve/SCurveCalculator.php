<?php

namespace App\Services\Project\SCurve;

use Carbon\CarbonImmutable;

/**
 * Perhitungan Kurva S murni tanpa database, mengikuti bisnis-type/konstruksi.md §4.
 *
 * - Minggu ke-n: start + 7(n−1) sampai start + 7n − 1, dipotong di akhir rentang.
 * - Rentang diperpanjang sampai max(selesai project, checked_at terakhir, hari ini bila berjalan).
 * - Rencana dibagi rata per hari tahap; kumulatif per akhir minggu; ≥ selesai project = 100.
 * - Realisasi = Σ bobot tahap dengan checked_at ≤ akhir minggu, hanya untuk minggu yang sudah dimulai (per hari ini,
 *   atau per checked_at terakhir bila lebih lambat: tanggal selesai masa depan hanya mungkin di mode uji).
 *
 * Contoh §4: project 1–28 Juli, tahap A 40 (1–14) dan B 60 (8–28) → rencana kumulatif
 * M1 = 40×7/14 = 20; M2 = 40 + 60×7/21 = 60; M3 = 40 + 60×14/21 = 80; M4 = 100.
 */
class SCurveCalculator
{
    private const SCALE = 6;

    /**
     * @param  list<array{weight: int|float, start: CarbonImmutable, end: CarbonImmutable}>  $plannedStages
     * @param  list<array{weight: int|float, checked_at: CarbonImmutable}>  $actualStages
     * @param  list<SCurveIssuePeriod>  $issues
     */
    public function calculate(
        CarbonImmutable $projectStart,
        CarbonImmutable $projectEnd,
        array $plannedStages,
        array $actualStages,
        CarbonImmutable $today,
        bool $isRunning,
        array $issues = [],
    ): SCurveResult {
        $projectStart = $projectStart->startOfDay();
        $projectEnd = $projectEnd->startOfDay();
        $today = $today->startOfDay();

        $rangeEnd = $projectEnd;
        $actualUntil = $today;
        foreach ($actualStages as $actual) {
            $rangeEnd = $rangeEnd->max($actual['checked_at']->startOfDay());
            $actualUntil = $actualUntil->max($actual['checked_at']->startOfDay());
        }
        if ($isRunning) {
            $rangeEnd = $rangeEnd->max($today);
        }

        $totalDays = (int) $projectStart->diffInDays($rangeEnd) + 1;
        $weekCount = max(1, (int) ceil($totalDays / 7));

        $weeks = [];
        $previousPlanned = 0.0;
        $previousActual = 0.0;

        for ($number = 1; $number <= $weekCount; $number++) {
            $start = $projectStart->addDays(7 * ($number - 1));
            $end = $projectStart->addDays(7 * $number - 1)->min($rangeEnd);

            $plannedCumulative = $end->greaterThanOrEqualTo($projectEnd)
                ? 100.0
                : round((float) $this->plannedCumulative($plannedStages, $end), 2);

            $actualCumulative = null;
            if ($start->lessThanOrEqualTo($actualUntil)) {
                $actualCumulative = round((float) array_sum(array_map(
                    fn (array $actual): float => $actual['checked_at']->startOfDay()->lessThanOrEqualTo($end) ? (float) $actual['weight'] : 0.0,
                    $actualStages,
                )), 2);
            }

            $weeks[] = new SCurveWeek(
                number: $number,
                start: $start,
                end: $end,
                plannedWeekly: round($plannedCumulative - $previousPlanned, 2),
                plannedCumulative: $plannedCumulative,
                actualWeekly: $actualCumulative === null ? null : round($actualCumulative - $previousActual, 2),
                actualCumulative: $actualCumulative,
                deviation: $actualCumulative === null ? null : round($actualCumulative - $plannedCumulative, 2),
                isCurrent: $today->betweenIncluded($start, $end),
                hasIssue: $this->overlapsIssue($issues, $start, $end),
            );

            $previousPlanned = $plannedCumulative;
            $previousActual = $actualCumulative ?? $previousActual;
        }

        return new SCurveResult($weeks, $issues);
    }

    /**
     * Σ w × hari_terlewati / d pada akhir minggu, dengan bcmath skala 6.
     *
     * @param  list<array{weight: int|float, start: CarbonImmutable, end: CarbonImmutable}>  $plannedStages
     */
    private function plannedCumulative(array $plannedStages, CarbonImmutable $weekEnd): string
    {
        $total = '0';

        foreach ($plannedStages as $stage) {
            $stageStart = $stage['start']->startOfDay();
            $duration = (int) $stageStart->diffInDays($stage['end']->startOfDay()) + 1;

            if ($duration <= 0 || $weekEnd->lessThan($stageStart)) {
                continue;
            }

            $passed = min($duration, (int) $stageStart->diffInDays($weekEnd) + 1);
            $total = bcadd($total, bcdiv(bcmul(sprintf('%.10F', $stage['weight']), (string) $passed, self::SCALE), (string) $duration, self::SCALE), self::SCALE);
        }

        return $total;
    }

    /** @param list<SCurveIssuePeriod> $issues */
    private function overlapsIssue(array $issues, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        foreach ($issues as $issue) {
            if ($issue->start->lessThanOrEqualTo($end) && $issue->end->greaterThanOrEqualTo($start)) {
                return true;
            }
        }

        return false;
    }
}
