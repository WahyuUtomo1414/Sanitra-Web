<?php

namespace App\Enums;

/**
 * Bagian daftar pekerjaan IPAL, mengikuti template Lembar Kerja Harian Sanitra.
 */
enum ServiceChecklistSection: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    public function label(): string
    {
        return match ($this) {
            self::A => 'Pemeliharaan Bak',
            self::B => 'Pemeliharaan Peralatan',
            self::C => 'Analisa Lab (Outlet IPAL)',
            self::D => 'Lain-lain',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $section): array => [$section->value => $section->value.'. '.$section->label()])->all();
    }
}
