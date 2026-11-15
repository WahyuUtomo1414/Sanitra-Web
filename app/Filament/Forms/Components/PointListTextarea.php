<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Textarea;

/**
 * Textarea untuk kolom JSON berisi daftar poin: satu baris di form menjadi satu poin.
 */
class PointListTextarea
{
    public static function make(string $name): Textarea
    {
        return Textarea::make($name)
            ->rows(4)
            ->helperText('Tulis satu poin per baris.')
            ->formatStateUsing(fn (mixed $state): ?string => self::toText($state))
            ->dehydrateStateUsing(fn (mixed $state): ?array => self::toPoints($state));
    }

    /** @return array<int, string>|null */
    public static function toPoints(mixed $state): ?array
    {
        if (is_string($state)) {
            $state = preg_split('/\r\n|\r|\n/', $state) ?: [];
        }

        if (! is_array($state)) {
            return null;
        }

        $points = array_values(array_filter(
            array_map(fn (mixed $point): string => trim((string) $point), $state),
            fn (string $point): bool => $point !== '',
        ));

        return $points === [] ? null : $points;
    }

    public static function toText(mixed $state): ?string
    {
        return is_array($state) ? implode("\n", $state) : $state;
    }
}
