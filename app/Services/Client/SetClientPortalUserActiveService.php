<?php

namespace App\Services\Client;

use App\Models\MsClient;
use App\Models\User;

/**
 * Menonaktifkan/mengaktifkan akun portal. Sesi yang masih terbuka ikut ditolak pada request berikutnya karena
 * User::canAccessPanel membaca kolom `active` di setiap request.
 */
class SetClientPortalUserActiveService
{
    public function execute(MsClient $client, User $user, bool $active): User
    {
        ClientPortalUserGuard::assertBelongsTo($client, $user);

        $user->forceFill(['active' => $active])->save();

        activity()
            ->event($active ? 'portal_user_activated' : 'portal_user_deactivated')
            ->performedOn($user)
            ->causedBy(auth()->user())
            ->withProperties(['client_id' => $client->getKey(), 'email' => $user->email])
            ->log($active ? 'Akun portal diaktifkan' : 'Akun portal dinonaktifkan');

        return $user;
    }
}
