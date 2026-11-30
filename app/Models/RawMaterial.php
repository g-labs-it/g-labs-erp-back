<?php

namespace App\Models;

use App\Constants\RawMaterialConstant;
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
    'raw_material_category_id',
    'unit',
    'stock_quantity',
    'average_cost',
    'reorder_level',
    'remarks',
    'is_active',
    'created_by',
    'updated_by',
])]
#[Appends(['is_low_stock'])]
class RawMaterial extends Model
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
            'raw_material_category_id' => 'integer',
            'stock_quantity' => 'decimal:3',
            'average_cost' => 'decimal:4',
            'reorder_level' => 'decimal:3',
            'is_active' => 'integer',
        ];
    }

    /**
     *
     * Summary: Configure raw material code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $numberStart = strlen(RawMaterialConstant::CODE_PREFIX) + 2;

            $lastRawMaterial = static::withTrashed()
                ->where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', RawMaterialConstant::CODE_PREFIX . '-%')
                ->orderByRaw("CAST(SUBSTRING(code, " . $numberStart . ") AS UNSIGNED) DESC")
                ->first();

            if ($lastRawMaterial) {
                $lastNumber = (int)substr($lastRawMaterial->code, strlen(RawMaterialConstant::CODE_PREFIX) + 1);
                $nextNumber = $lastNumber + 1;

            } else {
                $nextNumber = 1;
            }

            $model->code = RawMaterialConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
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
            ->logOnly(['code', 'name', 'raw_material_category_id', 'unit', 'reorder_level', 'remarks', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('raw material');
    }

    /**
     *
     * Summary: Whether the stock is at or below the reorder level
     *
     * @return Attribute
     */
    protected function isLowStock(): Attribute
    {
        return Attribute::get(fn() => $this->reorder_level !== null
            && (float)$this->stock_quantity <= (float)$this->reorder_level);
    }

    /**
     *
     * Summary: Get the tenant this raw material belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the category of this raw material, deleted ones included
     *
     * @return BelongsTo
     */
    public function rawMaterialCategory(): BelongsTo
    {
        return $this->belongsTo(RawMaterialCategory::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the stock movements of this raw material
     *
     * @return HasMany
     */
    public function movements(): HasMany
    {
        return $this->hasMany(RawMaterialMovement::class);
    }

    /**
     *
     * Summary: Get the user who created this raw material
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this raw material
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
