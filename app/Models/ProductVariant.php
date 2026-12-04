<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'product_id',
    'sku',
    'name',
    'image',
    'selling_price',
    'wholesale_price',
    'compare_at_price',
    'average_cost',
    'stock_quantity',
    'position',
    'is_active',
    'created_by',
    'updated_by',
])]
#[Appends(['image_url'])]
class ProductVariant extends Model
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
            'product_id' => 'integer',
            'selling_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'average_cost' => 'decimal:4',
            'stock_quantity' => 'decimal:3',
            'position' => 'integer',
            'is_active' => 'integer',
        ];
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
            ->logOnly([
                'sku',
                'name',
                'image',
                'selling_price',
                'wholesale_price',
                'compare_at_price',
                'is_active',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('product variant');
    }

    /**
     *
     * Summary: Public URL of the variant image
     *
     * @return Attribute
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn() => $this->image ? Storage::disk('public')->url($this->image) : null);
    }

    /**
     *
     * Summary: Get the product this variant belongs to
     *
     * @return BelongsTo
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     *
     * Summary: Get the option values that make up this variant (e.g. Black, Small)
     *
     * @return BelongsToMany
     */
    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductOptionValue::class,
            'product_variant_option_value',
            'product_variant_id',
            'product_option_value_id'
        );
    }

    /**
     *
     * Summary: Get the stock movements of this variant
     *
     * @return HasMany
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     *
     * Summary: Get the batches of this variant
     *
     * @return HasMany
     */
    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    /**
     *
     * Summary: Get the user who created this variant
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this variant
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
