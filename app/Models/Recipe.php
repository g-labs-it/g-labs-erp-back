<?php

namespace App\Models;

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
    'product_variant_id',
    'labour_cost',
    'remarks',
    'is_active',
    'created_by',
    'updated_by',
])]
#[Appends(['material_cost', 'unit_cost'])]
class Recipe extends Model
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
            'labour_cost' => 'decimal:2',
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
            ->logOnly(['product_variant_id', 'labour_cost', 'remarks', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('recipe');
    }

    /**
     *
     * Summary: What the raw materials for one unit cost today, at their average costs. Null until
     * the items and their raw materials are loaded
     *
     * @return Attribute
     */
    protected function materialCost(): Attribute
    {
        return Attribute::get(function () {
            if (!$this->relationLoaded('items')) {
                return null;
            }

            return round($this->items->sum(
                fn(RecipeItem $item) => (float)$item->quantity * (float)($item->rawMaterial?->average_cost ?? 0)
            ), 2);
        });
    }

    /**
     *
     * Summary: The estimated cost of one unit: materials plus labour. Null until the items are loaded
     *
     * @return Attribute
     */
    protected function unitCost(): Attribute
    {
        return Attribute::get(fn() => $this->material_cost === null
            ? null
            : round($this->material_cost + (float)$this->labour_cost, 2));
    }

    /**
     *
     * Summary: Get the tenant this recipe belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the product variant this recipe makes
     *
     * @return BelongsTo
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the raw materials that go into one unit
     *
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(RecipeItem::class)->orderBy('position');
    }

    /**
     *
     * Summary: Get the user who created this recipe
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this recipe
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
