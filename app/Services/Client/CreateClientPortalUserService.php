<?php

namespace App\Services\Client;

use App\Enums\ProjectCategory;
use App\Enums\RoleName;
use App\Enums\Status\OrderStatus;
use App\Enums\Status\ProjectStatus;
use App\Models\MsClient;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Membuat akun Portal Client (docs/task/portal-client/04-akun-portal.md). Akun hanya untuk klien yang punya SO
 * berstatus Open atau project Konsultan/Konstruksi yang sedang berjalan (P5). Tidak ada email ke klien (P8):
 * password awal diserahkan langsung oleh Marketing/PPIC.
 */
class CreateClientPortalUserService
{
    public function execute(MsClient $client, string $name, string $email, #[SensitiveParameter] string $password): User
    {
        return DB::transaction(function () use ($client, $name, $email, $password): User {
            MsClient::query()->whereKey($client->getKey())->lockForUpdate()->firstOrFail();

            if (! $client->active) {
                throw ValidationException::withMessages(['client' => 'Klien nonaktif tidak bisa diberi akun portal.']);
            }

            if (! self::isEligible($client)) {
                throw ValidationException::withMessages(['client' => 'Akun portal hanya bisa dibuat untuk klien yang punya SO berstatus Berjalan atau project Konsultan/Konstruksi yang sedang berjalan.']);
            }

            $email = mb_strtolower(trim($email));
            if (User::query()->where('email', $email)->exists()) {
                throw ValidationException::withMessages(['email' => 'Email sudah dipakai akun lain.']);
            }

            $user = User::query()->create([
                'name' => trim($name),
                'email' => $email,
                'password' => $password,
                'employee_id' => null,
                'client_id' => $client->getKey(),
                'active' => true,
            ]);
            $user->assignRole(RoleName::Client->value);

            activity()
                ->event('portal_user_created')
                ->performedOn($user)
                ->causedBy(auth()->user())
                ->withProperties(['client_id' => $client->getKey(), 'client' => $client->name, 'email' => $email])
                ->log('Akun portal dibuat');

            return $user;
        });
    }

    /** Syarat P5: SO Open, atau project Konsultan/Konstruksi berstatus Berjalan/Terkendala. */
    public static function isEligible(MsClient $client): bool
    {
        $hasOpenOrder = TransSalesOrderHd::query()
            ->where('client_id', $client->getKey())
            ->whereRelation('status', 'code', OrderStatus::Open->value)
            ->exists();

        return $hasOpenOrder || TransProjectHd::query()
            ->where('client_id', $client->getKey())
            ->whereHas('projectType', fn ($type) => $type->whereIn('category', [ProjectCategory::Konsultan->value, ProjectCategory::Konstruksi->value]))
            ->whereHas('status', fn ($status) => $status
                ->where('type', ProjectStatus::type()->value)
                ->whereIn('code', [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value]))
            ->exists();
    }
}
