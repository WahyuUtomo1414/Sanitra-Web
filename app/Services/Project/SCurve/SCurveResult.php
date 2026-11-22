<?php

namespace App\Services\Project\SCurve;

/**
 * Hasil perhitungan Kurva S: daftar minggu dan ringkasan minggu berjalan.
 */
final readonly class SCurveResult
{
    /** Ambang deviasi (persen) di bawahnya project dianggap terlambat. Usulan, bukan aturan SRS. */
    public const LATE_THRESHOLD = -5.0;

    /**
     * @param  list<SCurveWeek>  $weeks
     * @param  list<SCurveIssuePeriod>  $issues
     */
    public function __construct(
        public array $weeks,
        public array $issues,
    ) {}

    /**
     * Minggu acuan ringkasan: minggu berjalan, atau minggu terakhir yang sudah dimulai.
     */
    public function referenceWeek(): ?SCurveWeek
    {
        foreach ($this->weeks as $week) {
            if ($week->isCurrent) {
                return $week;
            }
        }

        $started = array_values(array_filter($this->weeks, fn (SCurveWeek $week): bool => $week->actualCumulative !== null));

        return $started === [] ? null : $started[count($started) - 1];
    }

    public function weekCount(): int
    {
        return count($this->weeks);
    }

    public function plannedToDate(): float
    {
        return $this->referenceWeek()?->plannedCumulative ?? 0.0;
    }

    public function actualToDate(): float
    {
        return $this->referenceWeek()?->actualCumulative ?? 0.0;
    }

    public function deviation(): float
    {
        return round($this->actualToDate() - $this->plannedToDate(), 2);
    }

    /** @return array{label: string, color: string} */
    public function deviationStatus(): array
    {
        $deviation = $this->deviation();

        return match (true) {
            $deviation >= 0 => ['label' => 'Lebih cepat / Sesuai', 'color' => 'success'],
            $deviation >= self::LATE_THRESHOLD => ['label' => 'Sedikit terlambat', 'color' => 'warning'],
            default => ['label' => 'Terlambat', 'color' => 'danger'],
        };
    }
}
