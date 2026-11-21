<?php

namespace App\Services\Project\SCurve;

use Carbon\CarbonImmutable;

/**
 * Periode project Terkendala (kendala project). Hanya penanda; tidak mengubah angka.
 */
final readonly class SCurveIssuePeriod
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public string $description,
        public ?string $stageName,
        public bool $isOpen,
    ) {}

    public function days(): int
    {
        return (int) $this->start->diffInDays($this->end) + 1;
    }
}
