<?php

namespace App\Enums\Status;

use App\Enums\StatusType;

/**
 * Tidak ada status Diperpanjang: perpanjangan memakai quotation, Sales Order, project, dan kontrak baru
 * (keputusan pemilik project 10 dan 16 Desember 2026).
 */
enum ServiceContractStatus: string
{
    case Active = 'active';
    case Ended = 'ended';

    public static function type(): StatusType
    {
        return StatusType::ServiceContract;
    }

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Ended => 'Berakhir',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Ended => 'gray',
        };
    }
}
