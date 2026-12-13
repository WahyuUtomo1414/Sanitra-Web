<?php

namespace App\Enums;

/** Jawaban butir pemeriksaan BAST (SRS v2.0 §3.9.3). */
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

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $answer): array => [$answer->value => $answer->label()])->all();
    }
}
