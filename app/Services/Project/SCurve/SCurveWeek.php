<?php

namespace App\Services\Project\SCurve;

use Carbon\CarbonImmutable;

/**
 * Satu baris minggu Kurva S. Angka dalam persen bobot (0–100), dua desimal.
 * Realisasi dan deviasi null untuk minggu yang belum dimulai.
 */
final readonly class SCurveWeek
{
    public function __construct(
        public int $number,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public float $plannedWeekly,
        public float $plannedCumulative,
        public ?float $actualWeekly,
        public ?float $actualCumulative,
        public ?float $deviation,
        public bool $isCurrent,
        public bool $hasIssue,
    ) {}

    public function label(): string
    {
        return 'M'.$this->number;
    }

    public function period(): string
    {
        return $this->start->isSameMonth($this->end)
            ? $this->start->format('d').'–'.$this->end->locale('id')->translatedFormat('d M')
            : $this->start->locale('id')->translatedFormat('d M').' – '.$this->end->locale('id')->translatedFormat('d M');
    }
}
