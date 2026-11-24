<?php

namespace App\Notifications;

use App\Mail\ServiceContractRenewalMail;
use App\Models\TransServiceContract;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;

class ServiceContractRenewalNotification extends Notification
{
    public function __construct(public readonly TransServiceContract $contract) {}

    /** @return array<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): Mailable
    {
        return (new ServiceContractRenewalMail($this->contract))->toNotifiable($notifiable, $this);
    }
}
