<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_id',
    'product_variant_id',
    'raw_material_id',
    'product_name',
    'variant_name',
    'sku',
    'unit_cost',
    'quantity',
    'line_total',
    'landed_cost',
    'position',
])]
class PurchaseItem extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_id' => 'integer',
            'product_variant_id' => 'integer',
            'raw_material_id' => 'integer',
            'unit_cost' => 'decimal:2',
            'quantity' => 'decimal:3',
            'line_total' => 'decimal:2',
            'landed_cost' => 'decimal:4',
            'position' => 'integer',
        ];
    }

    /**
     *
     * Summary: Get the purchase this item belongs to
     *
     * @return BelongsTo
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     *
     * Summary: Get the variant that was bought, for a product line
     *
     * @return BelongsTo
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the raw material that was bought, for a raw material line
     *
     * @return BelongsTo
     */
    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class)->withTrashed();
    }
}
