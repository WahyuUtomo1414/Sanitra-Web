<?php

namespace App\Enums;

/**
 * Kategori perilaku tipe project. Logika aplikasi bercabang lewat kategori ini, bukan nama tipe.
 */
enum ProjectCategory: string
{
    case Konsultan = 'konsultan';
    case Konstruksi = 'konstruksi';
    case SupportService = 'support_service';

    public function label(): string
    {
        return match ($this) {
            self::Konsultan => 'Konsultan',
            self::Konstruksi => 'Konstruksi',
            self::SupportService => 'Support Service',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $category): array => [$category->value => $category->label()])->all();
    }
}
