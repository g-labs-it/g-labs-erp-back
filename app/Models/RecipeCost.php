<?php

namespace App\Models;

use App\Constants\ProductionOrderConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'recipe_id',
    'cost_type_id',
    'type',
    'supplier_id',
    'amount',
    'position',
])]
#[Appends(['type_label'])]
class RecipeCost extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recipe_id' => 'integer',
            'cost_type_id' => 'integer',
            'type' => 'integer',
            'supplier_id' => 'integer',
            'amount' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    /**
     *
     * Summary: Get the recipe this cost line belongs to
     *
     * @return BelongsTo
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     *
     * Summary: Get the kind of cost (labour, cutting...)
     *
     * @return BelongsTo
     */
    public function costType(): BelongsTo
    {
        return $this->belongsTo(CostType::class)->withTrashed();
    }

    /**
     *
     * Summary: Per unit or for the batch (ProductionOrderConstant::COST_KINDS)
     *
     * @return Attribute
     */
    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn() => ProductionOrderConstant::COST_KINDS[$this->type ?? ''] ?? null);
    }

    /**
     *
     * Summary: Get the supplier who usually does this step (none: in-house)
     *
     * @return BelongsTo
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }
}
