<?php

namespace App\Models;

use App\Constants\ProductBatchConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id',
    'product_variant_id',
    'code',
    'origin',
    'production_order_id',
    'purchase_item_id',
    'quantity',
    'quantity_left',
    'unit_cost',
    'received_at',
    'merged_into_id',
    'merged_at',
    'remarks',
    'created_by',
])]
#[Appends(['origin_label', 'status', 'status_label'])]
class ProductBatch extends Model
{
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
            'origin' => 'integer',
            'production_order_id' => 'integer',
            'purchase_item_id' => 'integer',
            'quantity' => 'decimal:3',
            'quantity_left' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'received_at' => 'datetime',
            'merged_into_id' => 'integer',
            'merged_at' => 'datetime',
        ];
    }

    /**
     *
     * Summary: Configure product batch code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $prefixLength = strlen(ProductBatchConstant::CODE_PREFIX) + 1;

            $lastProductBatch = static::where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', ProductBatchConstant::CODE_PREFIX . '-%')
                ->orderByRaw('CAST(SUBSTRING(code, ' . ($prefixLength + 1) . ') AS UNSIGNED) DESC')
                ->first();

            $nextNumber = $lastProductBatch
                ? (int)substr($lastProductBatch->code, $prefixLength) + 1
                : 1;

            $model->code = ProductBatchConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });
    }

    /**
     *
     * Summary: Human-readable origin
     *
     * @return Attribute
     */
    protected function originLabel(): Attribute
    {
        return Attribute::get(fn() => ProductBatchConstant::ORIGINS[$this->origin] ?? null);
    }

    /**
     *
     * Summary: Open (holds stock), empty, or merged into another batch
     *
     * @return Attribute
     */
    protected function status(): Attribute
    {
        return Attribute::get(function () {
            if ($this->merged_into_id !== null) {
                return ProductBatchConstant::STATUS_MERGED;
            }

            return (float)$this->quantity_left > 0
                ? ProductBatchConstant::STATUS_OPEN
                : ProductBatchConstant::STATUS_EMPTY;
        });
    }

    /**
     *
     * Summary: Human-readable status
     *
     * @return Attribute
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn() => ProductBatchConstant::STATUSES[$this->status] ?? null);
    }

    /**
     *
     * Summary: Get the variant this batch holds
     *
     * @return BelongsTo
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the production order that made this batch
     *
     * @return BelongsTo
     */
    public function productionOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the purchase line that brought this batch in
     *
     * @return BelongsTo
     */
    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    /**
     *
     * Summary: Get the batch this one was merged into
     *
     * @return BelongsTo
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class, 'merged_into_id');
    }

    /**
     *
     * Summary: Get the batches merged into this one
     *
     * @return HasMany
     */
    public function mergedBatches(): HasMany
    {
        return $this->hasMany(ProductBatch::class, 'merged_into_id');
    }

    /**
     *
     * Summary: Get the stock movements of this batch
     *
     * @return HasMany
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     *
     * Summary: Get the user who created this batch
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
