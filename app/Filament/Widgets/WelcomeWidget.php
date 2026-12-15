<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use Filament\Widgets\Widget;

class WelcomeWidget extends Widget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.welcome-widget';

    protected static ?int $sort = -3;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array{greeting: string, name: ?string, role: ?string, date: string}
     */
    protected function getViewData(): array
    {
        $user = filament()->auth()->user();
        $role = $user?->getRoleNames()->first();

        return [
            'greeting' => $this->greeting((int) now()->format('G')),
            'name' => $user?->name,
            'role' => $role === RoleName::SuperAdmin->value ? 'Super Admin' : $role,
            'date' => now()->locale('id')->translatedFormat('l, d F Y'),
        ];
    }

    protected function greeting(int $hour): string
    {
        return match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
