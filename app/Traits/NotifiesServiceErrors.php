<?php

namespace App\Traits;

use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Menampilkan error dari service sebagai notifikasi di modal aksi Filament.
 *
 * Kunci pesan ValidationException dari service tidak cocok dengan field modal,
 * sehingga tanpa ini modal tetap terbuka tanpa pesan apa pun.
 */
trait NotifiesServiceErrors
{
    protected function runServiceAction(Action $action, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (DomainException|ValidationException $exception) {
            $message = $exception instanceof ValidationException
                ? (string) Arr::first(Arr::flatten($exception->errors()))
                : $exception->getMessage();

            Notification::make()->title($message)->danger()->send();
            $action->halt();
        }

        return null;
    }
}
