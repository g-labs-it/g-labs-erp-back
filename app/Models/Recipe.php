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
    'product_variant_id',
    'remarks',
    'is_active',
    'created_by',
    'updated_by',
])]
#[Appends(['material_cost', 'other_cost', 'batch_cost', 'unit_cost'])]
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
            ->logOnly(['product_variant_id', 'remarks', 'is_active'])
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
     * Summary: The per-unit steps and costs (labour, cutting, printing...) for one unit. Null until
     * they are loaded
     *
     * @return Attribute
     */
    protected function otherCost(): Attribute
    {
        return Attribute::get(function () {
            if (!$this->relationLoaded('costs')) {
                return null;
            }

            return round($this->costs
                ->where('type', '=', ProductionOrderConstant::COST_PER_UNIT)
                ->sum(fn(RecipeCost $cost) => (float)$cost->amount), 2);
        });
    }

    /**
     *
     * Summary: The steps and costs charged once for a batch (a setup charge, transport), whatever
     * its size, so they are not in the unit cost. Null until they are loaded
     *
     * @return Attribute
     */
    protected function batchCost(): Attribute
    {
        return Attribute::get(function () {
            if (!$this->relationLoaded('costs')) {
                return null;
            }

            return round($this->costs
                ->where('type', '=', ProductionOrderConstant::COST_EXTRA)
                ->sum(fn(RecipeCost $cost) => (float)$cost->amount), 2);
        });
    }

    /**
     *
     * Summary: The estimated cost of one unit: materials plus the per-unit steps and costs (batch
     * charges come on top, spread over the batch). Null until the items and cost lines are loaded
     *
     * @return Attribute
     */
    protected function unitCost(): Attribute
    {
        return Attribute::get(fn() => $this->material_cost === null || $this->other_cost === null
            ? null
            : round($this->material_cost + $this->other_cost, 2));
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
     * Summary: Get the cost lines for one unit, in display order
     *
     * @return HasMany
     */
    public function costs(): HasMany
    {
        return $this->hasMany(RecipeCost::class)->orderBy('position');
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
