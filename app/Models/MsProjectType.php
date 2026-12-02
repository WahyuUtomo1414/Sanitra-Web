<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use DomainException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsProjectType extends Model
{
    use AuditedBySoftDelete, BlocksDeletingWhenReferenced, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_project_type';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'category' => ProjectCategory::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $type): void {
            $wasFilled = $type->getRawOriginal('category') !== null;

            if ($wasFilled && $type->isDirty('category') && $type->isCategoryLocked()) {
                throw new DomainException('Alur kerja tipe project tidak dapat diubah karena tipe sudah dipakai quotation atau project.');
            }
        });
    }

    /**
     * Label tipe untuk layar internal. Nama saja bila alur kerja kosong atau labelnya
     * sama dengan nama tipe ("Konsultan"); selain itu "{nama} ({alur kerja})",
     * misalnya "IPAL Pabrik (Konstruksi)", agar mesin alur tipe tersebut terlihat.
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(function (): string {
            $name = (string) $this->name;
            $category = $this->category?->label();

            if ($category === null || mb_strtolower(trim($name)) === mb_strtolower(trim($category))) {
                return $name;
            }

            return $name.' ('.$category.')';
        });
    }

    public function isConstruction(): bool
    {
        return $this->category === ProjectCategory::Konstruksi;
    }

    /**
     * Alur kerja dikunci begitu tipe dipakai, termasuk data yang sudah dihapus lunak,
     * agar project yang sedang berjalan tidak berganti mesin di tengah jalan.
     * Tipe lama yang alurnya masih kosong tetap boleh diisi sekali.
     */
    public function isCategoryLocked(): bool
    {
        if (! $this->exists || $this->getRawOriginal('category') === null) {
            return false;
        }

        return $this->quotations()->withTrashed()->exists()
            || $this->projects()->withTrashed()->exists();
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(TransSalesQuotationHd::class, 'project_type_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(TransProjectHd::class, 'project_type_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(MsCompany::class, 'company_id');
    }

    public function workflows(): HasMany
    {
        return $this->hasMany(MsProjectWorkflow::class, 'type_id');
    }

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'trans_sales_quotation_hd' => ['project_type_id'],
            'trans_sales_order_hd' => ['project_type_id'],
            'trans_project_hd' => ['project_type_id'],
        ];
    }
}
