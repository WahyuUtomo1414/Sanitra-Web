<?php

namespace App\Enums\Status;

use App\Enums\StatusType;

enum BastStatus: string
{
    case Draft = 'draft';
    case Complete = 'complete';
    case Signed = 'signed';

    public static function type(): StatusType
    {
        return StatusType::Bast;
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Complete => 'Lengkap',
            self::Signed => 'Ditandatangani',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Complete => 'info',
            self::Signed => 'success',
        };
    }
}
