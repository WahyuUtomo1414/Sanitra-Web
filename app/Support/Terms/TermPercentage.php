<?php

namespace App\Support\Terms;

/**
 * Perbandingan persentase termin (desimal 2 digit). Dihitung dalam basis seperseratus agar 11 × 8,33 + 8,37 tepat 100.
 */
final class TermPercentage
{
    public const TOTAL = 100;

    public static function toHundredths(float|int|string|null $percentage): int
    {
        return (int) round(((float) $percentage) * 100);
    }

    /** @param  iterable<float|int|string|null>  $percentages */
    public static function sumHundredths(iterable $percentages): int
    {
        $total = 0;

        foreach ($percentages as $percentage) {
            $total += self::toHundredths($percentage);
        }

        return $total;
    }

    /** Format Indonesia tanpa nol berlebih: 40 → "40%", 8.33 → "8,33%", 12.5 → "12,5%". */
    public static function format(float|int|string|null $percentage): string
    {
        $number = number_format((float) $percentage, 2, ',', '.');

        return rtrim(rtrim($number, '0'), ',').'%';
    }

    /** @param  iterable<float|int|string|null>  $percentages */
    public static function isComplete(iterable $percentages): bool
    {
        return self::sumHundredths($percentages) === self::TOTAL * 100;
    }

    /** @param  iterable<float|int|string|null>  $percentages */
    public static function exceedsTotal(iterable $percentages): bool
    {
        return self::sumHundredths($percentages) > self::TOTAL * 100;
    }
}
