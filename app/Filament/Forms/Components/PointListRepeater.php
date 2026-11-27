<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/**
 * Repeater sederhana untuk kolom JSON berisi daftar poin: satu input per poin, bisa ditambah, dihapus, dan diurutkan.
 */
class PointListRepeater
{
    public static function make(string $name): Repeater
    {
        return Repeater::make($name)
            ->simple(TextInput::make('point')->placeholder('Tulis poin pekerjaan')->trim()->maxLength(255)->required())
            ->defaultItems(0)
            ->addActionLabel('Tambah Poin');
    }
}
