<?php

namespace App\Enums;

enum BastAnswer: string
{
    case Ya = 'ya';
    case Tidak = 'tidak';

    public function label(): string
    {
        return match ($this) {
            self::Ya => 'Ya',
            self::Tidak => 'Tidak',
        };
    }
}
