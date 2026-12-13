<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Jenis BAST. Dengan Pemeriksaan mengikuti SRS v2.0 §3.9 (template + butir Ya/Tidak); Langsung adalah
 * BAST sederhana tanpa template dan butir yang langsung Lengkap. Jenis tidak disimpan di kolom sendiri:
 * BAST tanpa template (termasuk BAST lama) adalah Langsung.
 */
enum BastKind: string implements HasColor, HasLabel
{
    case Inspection = 'inspection';
    case Direct = 'direct';

    public static function of(?int $templateId): self
    {
        return $templateId === null ? self::Direct : self::Inspection;
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return $this->color();
    }

    public function label(): string
    {
        return match ($this) {
            self::Inspection => 'Dengan Pemeriksaan',
            self::Direct => 'Langsung',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Inspection => 'Pakai template, butir diisi Ya/Tidak',
            self::Direct => 'Tanpa butir, langsung Lengkap',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Inspection => 'primary',
            self::Direct => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $kind): array => [$kind->value => $kind->label()])->all();
    }

    /** @return array<string, string> */
    public static function descriptions(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $kind): array => [$kind->value => $kind->description()])->all();
    }
}
