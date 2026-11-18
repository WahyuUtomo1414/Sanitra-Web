<?php

namespace App\Traits;

use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Menampilkan error dari service sebagai notifikasi di modal aksi dan halaman Filament.
 *
 * Kunci pesan ValidationException dari service tidak cocok dengan path field Filament
 * (misalnya "handover_by" vs "data.handover_by"), sehingga tanpa ini form tetap terbuka
 * tanpa pesan apa pun.
 */
trait NotifiesServiceErrors
{
    protected function runServiceAction(Action $action, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (DomainException|ValidationException $exception) {
            $this->notifyServiceError($exception);
            $action->halt();
        }

        return null;
    }

    /**
     * Untuk halaman Create/Edit/Page: tampilkan notifikasi, lalu pemanggil menghentikan proses sendiri.
     */
    protected function notifyServiceError(DomainException|ValidationException $exception): void
    {
        $message = $exception instanceof ValidationException
            ? (string) Arr::first(Arr::flatten($exception->errors()))
            : $exception->getMessage();

        Notification::make()->title($message)->danger()->send();
    }
}
