<?php

namespace App\Services\Client;

use App\Models\MsClient;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Aksi akun portal hanya untuk akun portal milik klien yang sedang dibuka. */
final class ClientPortalUserGuard
{
    public static function assertBelongsTo(MsClient $client, User $user): void
    {
        if ($user->client_id === null || (int) $user->client_id !== (int) $client->getKey() || $user->employee_id !== null) {
            throw ValidationException::withMessages(['user' => 'Akun ini bukan akun portal milik klien ini.']);
        }
    }
}
