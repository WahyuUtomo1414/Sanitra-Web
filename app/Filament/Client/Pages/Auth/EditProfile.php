<?php

namespace App\Filament\Client\Pages\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

/**
 * Profil Portal Client (docs/task/portal-client/09-profil.md): klien mengganti nama dan password sendiri karena
 * password awal diserahkan langsung oleh Marketing/PPIC (P8). Email adalah username dan hanya bisa diubah tim Sanitra.
 */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
            ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()
            ->disabled()
            ->dehydrated(false)
            ->helperText('Email dipakai untuk masuk. Hubungi Marketing atau PPIC Sanitra bila perlu diganti.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        unset($data['email']);
        $passwordChanged = filled($data['password'] ?? null);

        $record = parent::handleRecordUpdate($record, $data);

        activity()
            ->event('portal_profile_updated')
            ->performedOn($record)
            ->causedBy($record)
            ->withProperties(['name' => $record->name, 'password_changed' => $passwordChanged])
            ->log('Akun portal memperbarui profil');

        return $record;
    }
}
