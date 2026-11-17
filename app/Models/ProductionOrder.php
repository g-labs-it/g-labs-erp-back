<?php

namespace App\Models;

use App\Constants\ProductionOrderConstant;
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
    'product_variant_id',
    'order_id',
    'status',
    'quantity',
    'received_quantity',
    'planned_date',
    'material_cost',
    'returned_material_cost',
    'other_cost',
    'total_cost',
    'unit_cost',
    'received_cost',
    'loss_cost',
    'started_at',
    'completed_at',
    'remarks',
    'created_by',
    'updated_by',
])]
#[Appends(['status_label'])]
class ProductionOrder extends Model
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
            'product_variant_id' => 'integer',
            'order_id' => 'integer',
            'status' => 'integer',
            'quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
            'planned_date' => 'date:Y-m-d',
            'material_cost' => 'decimal:2',
            'returned_material_cost' => 'decimal:2',
            'other_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'unit_cost' => 'decimal:4',
            'received_cost' => 'decimal:2',
            'loss_cost' => 'decimal:2',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     *
     * Summary: Configure production order code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $prefixLength = strlen(ProductionOrderConstant::CODE_PREFIX) + 1;

            $lastProductionOrder = static::withTrashed()
                ->where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', ProductionOrderConstant::CODE_PREFIX . '-%')
                ->orderByRaw('CAST(SUBSTRING(code, ' . ($prefixLength + 1) . ') AS UNSIGNED) DESC')
                ->first();

            $nextNumber = $lastProductionOrder
                ? (int)substr($lastProductionOrder->code, $prefixLength) + 1
                : 1;

            $model->code = ProductionOrderConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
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
            ->useLogName('production order');
    }

    /**
     *
     * Summary: Human-readable production order status
     *
     * @return Attribute
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn() => ProductionOrderConstant::STATUSES[$this->status ?? ''] ?? null);
    }

    /**
     *
     * Summary: Get the product variant being made
     *
     * @return BelongsTo
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the customer order this batch is made for, if any
     *
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the receipts of finished products, oldest first
     *
     * @return HasMany
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(ProductionReceipt::class)->orderBy('id');
    }

    /**
     *
     * Summary: Get the unused raw materials returned, oldest first
     *
     * @return HasMany
     */
    public function materialReturns(): HasMany
    {
        return $this->hasMany(ProductionMaterialReturn::class)->orderBy('id');
    }

    /**
     *
     * Summary: Get the raw materials this batch uses, in display order
     *
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProductionOrderItem::class)->orderBy('position');
    }

    /**
     *
     * Summary: Get the cost lines and extra costs of this batch, in display order
     *
     * @return HasMany
     */
    public function costs(): HasMany
    {
        return $this->hasMany(ProductionOrderCost::class)->orderBy('position');
    }

    /**
     *
     * Summary: Get the one-off costs of this batch besides its steps, in display order
     *
     * @return HasMany
     */
    public function extraCosts(): HasMany
    {
        return $this->hasMany(ProductionOrderExtraCost::class)->orderBy('position');
    }

    /**
     *
     * Summary: Get the user who created this production order
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this production order
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
