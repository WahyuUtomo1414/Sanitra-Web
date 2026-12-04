<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsBankAccount extends Model
{
    use AuditedBySoftDelete, BlocksDeletingWhenReferenced, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_bank_account';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'trans_sales_invoice_hd' => ['bank_account_id'],
        ];
    }

    /** Label pilihan rekening: nama, bank, dan nomor rekening supaya mudah dibedakan. */
    public function optionLabel(): string
    {
        return $this->name.' · '.$this->bank_name.' '.$this->account_number;
    }
}
