<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use Database\Factories\MsClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsClient extends Model
{
    /** @use HasFactory<MsClientFactory> */
    use AuditedBySoftDelete, BlocksDeletingWhenReferenced, HasFactory, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_client';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function picEmployee(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'pic_employee_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(MsDocument::class, 'reference', 'ref_type', 'ref_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(MsClientContact::class, 'client_id');
    }

    /** Akun Portal Client milik klien ini (docs/task/portal-client/04-akun-portal.md). */
    public function portalUsers(): HasMany
    {
        return $this->hasMany(User::class, 'client_id');
    }

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'trans_sales_quotation_hd' => ['client_id'],
            'trans_sales_order_hd' => ['client_id'],
            'trans_project_hd' => ['client_id'],
            'trans_sales_invoice_hd' => ['client_id'],
            'trans_bast' => ['client_id'],
            'users' => ['client_id'],
        ];
    }
}
