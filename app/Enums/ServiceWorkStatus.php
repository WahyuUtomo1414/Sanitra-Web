<?php

namespace App\Enums;

enum ServiceWorkStatus: string
{
    case Sudah = 'S';
    case Belum = 'B';

    public function label(): string
    {
        return match ($this) {
            self::Sudah => 'Sudah dikerjakan',
            self::Belum => 'Belum dikerjakan',
        };
    }
}
