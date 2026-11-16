<?php

namespace App\Models;

use App\Constants\OrderConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'quotation_id',
    'product_variant_id',
    'product_name',
    'variant_name',
    'sku',
    'price_type',
    'unit_price',
    'quantity',
    'customization_total',
    'discount_type',
    'discount_value',
    'discount',
    'line_total',
    'remarks',
    'position',
])]
#[Appends(['price_type_label'])]
class QuotationItem extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quotation_id' => 'integer',
            'product_variant_id' => 'integer',
            'price_type' => 'integer',
            'unit_price' => 'decimal:2',
            'quantity' => 'decimal:3',
            'customization_total' => 'decimal:2',
            'discount_type' => 'integer',
            'discount_value' => 'decimal:2',
            'discount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    /**
     *
     * Summary: Human-readable price type
     *
     * @return Attribute
     */
    protected function priceTypeLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::PRICE_TYPES[$this->price_type] ?? null);
    }

    /**
     *
     * Summary: Get the quotation this item belongs to
     *
     * @return BelongsTo
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /**
     *
     * Summary: Get the variant that was quoted
     *
     * @return BelongsTo
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the customizations (printing, extras) on this line
     *
     * @return HasMany
     */
    public function customizations(): HasMany
    {
        return $this->hasMany(QuotationItemCustomization::class)->orderBy('position');
    }
}
