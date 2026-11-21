<?php

namespace App\Enums\Status;

use App\Enums\StatusType;

enum PlanningStatus: string
{
    case Draft = 'draft';
    case Final = 'final';

    public static function type(): StatusType
    {
        return StatusType::Planning;
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Final => 'Final',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Final => 'success',
        };
    }
}
