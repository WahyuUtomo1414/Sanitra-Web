<?php

namespace App\Enums;

enum ProjectMonitoringLogType: string
{
    case Status = 'status';
    case Override = 'override';
    case Rework = 'rework';
    case Planning = 'planning';

    public function label(): string
    {
        return match ($this) {
            self::Status => 'Perubahan Status',
            self::Override => 'Override',
            self::Rework => 'Pekerjaan Ulang',
            self::Planning => 'Finalisasi Planning',
        };
    }
}
