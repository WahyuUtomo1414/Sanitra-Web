<?php

namespace App\Mail;

use App\Models\MsCompany;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

abstract class SanitraMail extends Mailable
{
    protected MsCompany $company;

    protected ?string $logoData = null;

    public function __construct()
    {
        $this->company = MsCompany::query()->oldest()->firstOrFail();

        $logoPath = $this->company->logo;

        if ($logoPath && Storage::disk('public')->exists($logoPath)) {
            $mime = Storage::disk('public')->mimeType($logoPath) ?: 'image/png';
            $this->logoData = 'data:'.$mime.';base64,'.base64_encode(
                Storage::disk('public')->get($logoPath)
            );
        }
    }

    /**
     * Pasang penerima dari rute notifikasi.
     *
     * Kanal mail Laravel tidak mengisi penerima bila `toMail()` mengembalikan Mailable,
     * sehingga tanpa ini email dikirim tanpa header "To" dan ditolak.
     */
    public function toNotifiable(object $notifiable, Notification $notification): static
    {
        $route = $notifiable->routeNotificationFor('mail', $notification);

        foreach (is_array($route) ? $route : array_filter([$route]) as $key => $value) {
            is_string($key) ? $this->to($key, $value) : $this->to($value);
        }

        return $this;
    }
}
