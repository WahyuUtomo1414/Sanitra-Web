<?php

namespace App\Enums\Status;

use App\Enums\StatusType;

enum ServicePeriodStatus: string
{
    case Scheduled = 'scheduled';
    case Running = 'running';
    case Closed = 'closed';

    public static function type(): StatusType
    {
        return StatusType::ServicePeriod;
    }

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Running => 'Berjalan',
            self::Closed => 'Ditutup',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'gray',
            self::Running => 'info',
            self::Closed => 'success',
        };
    }
}
