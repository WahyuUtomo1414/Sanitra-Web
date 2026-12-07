<?php

namespace App\Enums;

enum ServiceType: string
{
    case Full = 'full';
    case Half = 'half';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Full Service',
            self::Half => 'Half Service',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Full => 'Layanan setiap hari.',
            self::Half => 'Layanan pada hari tertentu setiap minggu.',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
