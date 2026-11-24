<?php

namespace App\Enums;

enum ServiceCondition: string
{
    case Normal = 'N';
    case Kurang = 'K';
    case Rusak = 'R';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Kurang => 'Kurang',
            self::Rusak => 'Rusak',
        };
    }

    public function needsRemarks(): bool
    {
        return $this !== self::Normal;
    }
}
