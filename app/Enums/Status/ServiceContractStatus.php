<?php

namespace App\Enums\Status;

use App\Enums\StatusType;

enum ServiceContractStatus: string
{
    case Active = 'active';
    case Ended = 'ended';
    case Extended = 'extended';

    public static function type(): StatusType
    {
        return StatusType::ServiceContract;
    }

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Ended => 'Berakhir',
            self::Extended => 'Diperpanjang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Ended => 'gray',
            self::Extended => 'info',
        };
    }
}
