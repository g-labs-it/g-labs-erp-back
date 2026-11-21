<?php

namespace App\Models;

use App\Constants\SupplierConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'code',
    'name',
    'type',
    'contact_person',
    'phone',
    'phone_other',
    'email',
    'address',
    'city',
    'remarks',
    'is_active',
    'created_by',
    'updated_by',
])]
#[Appends(['type_label'])]
class Supplier extends Model
{
    use SoftDeletes, LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'type' => 'integer',
            'is_active' => 'integer',
        ];
    }

    /**
     *
     * Summary: Configure supplier code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $lastSupplier = static::withTrashed()
                ->where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', SupplierConstant::CODE_PREFIX . '-%')
                ->orderByRaw("CAST(SUBSTRING(code, 5) AS UNSIGNED) DESC")
                ->first();

            if ($lastSupplier) {
                $lastNumber = (int)substr($lastSupplier->code, strlen(SupplierConstant::CODE_PREFIX) + 1);
                $nextNumber = $lastNumber + 1;

            } else {
                $nextNumber = 1;
            }

            $model->code = SupplierConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });
    }

    /**
     *
     * Summary: Configure activity logging options
     *
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('supplier');
    }

    /**
     *
     * Summary: Human-readable supplier type
     *
     * @return Attribute
     */
    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn() => SupplierConstant::TYPES[$this->type ?? ''] ?? null);
    }

    /**
     *
     * Summary: Get the tenant this supplier belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the purchases made from this supplier
     *
     * @return HasMany
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    /**
     *
     * Summary: Get the production steps this supplier does for the tenant
     *
     * @return HasMany
     */
    public function productionOrderCosts(): HasMany
    {
        return $this->hasMany(ProductionOrderCost::class);
    }

    /**
     *
     * Summary: Get the bills made for this supplier's production steps
     *
     * @return HasMany
     */
    public function supplierBills(): HasMany
    {
        return $this->hasMany(SupplierBill::class);
    }

    /**
     *
     * Summary: Get the user who created this supplier
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this supplier
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
