<?php

namespace App\Support\Formatting;

class IndonesianMoneyFormatter
{
    public static function formatNumber(int|float|string|null $amount): string
    {
        return number_format((float) $amount, 0, ',', '.');
    }

    public static function formatRupiah(int|float|string|null $amount): string
    {
        return 'Rp '.self::formatNumber($amount);
    }

    public static function formatInput(int|float|string|null $amount): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        $value = (string) $amount;

        if (preg_match('/\.\d{6}$/', $value)) {
            $value = substr($value, 0, strrpos($value, '.'));
        }

        return preg_replace('/\D/', '', $value) ?: '0';
    }

    public static function parseInput(int|float|string|null $amount): string
    {
        $value = (string) $amount;

        if (preg_match('/\.\d{6}$/', $value)) {
            $value = substr($value, 0, strrpos($value, '.'));
        }

        return preg_replace('/\D/', '', $value) ?: '0';
    }

    /** Nominal dalam huruf untuk kwitansi, misalnya "DUA BELAS JUTA RUPIAH". */
    public static function terbilang(int|float|string|null $amount): string
    {
        $value = (int) round((float) $amount);

        return mb_strtoupper(trim(($value === 0 ? 'nol' : self::spell($value)).' rupiah'));
    }

    private static function spell(int $value): string
    {
        $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        return trim(match (true) {
            $value < 12 => $words[$value],
            $value < 20 => self::spell($value - 10).' belas',
            $value < 100 => self::spell(intdiv($value, 10)).' puluh '.self::spell($value % 10),
            $value < 200 => 'seratus '.self::spell($value - 100),
            $value < 1000 => self::spell(intdiv($value, 100)).' ratus '.self::spell($value % 100),
            $value < 2000 => 'seribu '.self::spell($value - 1000),
            $value < 1_000_000 => self::spell(intdiv($value, 1000)).' ribu '.self::spell($value % 1000),
            $value < 1_000_000_000 => self::spell(intdiv($value, 1_000_000)).' juta '.self::spell($value % 1_000_000),
            $value < 1_000_000_000_000 => self::spell(intdiv($value, 1_000_000_000)).' miliar '.self::spell($value % 1_000_000_000),
            default => self::spell(intdiv($value, 1_000_000_000_000)).' triliun '.self::spell($value % 1_000_000_000_000),
        });
    }
}
