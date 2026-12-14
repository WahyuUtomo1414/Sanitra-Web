<?php

namespace App\Services\Client;

use App\Models\MsClient;
use App\Models\User;
use SensitiveParameter;

/** Marketing/PPIC mengisi password baru akun portal (P8: tanpa email). Nilai password tidak dicatat di log. */
class ResetClientPortalPasswordService
{
    public function execute(MsClient $client, User $user, #[SensitiveParameter] string $password): User
    {
        ClientPortalUserGuard::assertBelongsTo($client, $user);

        $user->forceFill(['password' => $password, 'remember_token' => null])->save();

        activity()
            ->event('portal_password_reset')
            ->performedOn($user)
            ->causedBy(auth()->user())
            ->withProperties(['client_id' => $client->getKey(), 'email' => $user->email])
            ->log('Password akun portal direset');

        return $user;
    }
}
