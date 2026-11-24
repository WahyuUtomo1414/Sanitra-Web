<?php

namespace App\Mail;

use App\Filament\Resources\TransServiceContracts\TransServiceContractResource;
use App\Models\TransServiceContract;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Pengingat ke Marketing: kontrak Support Service berakhir dalam 3 bulan.
 */
class ServiceContractRenewalMail extends SanitraMail
{
    public function __construct(public readonly TransServiceContract $contract)
    {
        parent::__construct();
        $this->contract->loadMissing('project.client');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Sanitra] Pengingat Perpanjangan Kontrak — '.$this->contract->code.' / '.$this->contract->project?->client?->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.service-contract-renewal',
            with: [
                'company' => $this->company,
                'logoData' => $this->logoData,
                'contract' => $this->contract,
                'actionUrl' => TransServiceContractResource::getUrl('view', ['record' => $this->contract->id]),
            ],
        );
    }
}
