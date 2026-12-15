<?php

namespace App\Filament\Client\Widgets;

use App\Filament\Widgets\WelcomeWidget;

/** Banner sambutan berfoto IPAL di Beranda Portal Client, sama dengan dashboard internal tetapi menyapa nama klien. */
class ClientWelcomeWidget extends WelcomeWidget
{
    /**
     * @return array{greeting: string, name: ?string, role: ?string, date: string}
     */
    protected function getViewData(): array
    {
        $user = filament()->auth()->user();

        return [
            'greeting' => $this->greeting((int) now()->format('G')),
            'name' => $user?->client?->name ?? $user?->name,
            'role' => 'Portal Klien',
            'date' => now()->locale('id')->translatedFormat('l, d F Y'),
        ];
    }
}
