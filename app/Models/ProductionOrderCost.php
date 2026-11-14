<?php

namespace App\Models;

use App\Constants\ProductionOrderConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'production_order_id',
    'cost_type_id',
    'type',
    'description',
    'unit_amount',
    'amount',
    'position',
])]
#[Appends(['type_label'])]
class ProductionOrderCost extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_order_id' => 'integer',
            'cost_type_id' => 'integer',
            'type' => 'integer',
            'unit_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    /**
     *
     * Summary: Human-readable kind of cost (per unit or extra)
     *
     * @return Attribute
     */
    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn() => ProductionOrderConstant::COST_KINDS[$this->type ?? ''] ?? null);
    }

    /**
     *
     * Summary: Get the production order this cost belongs to
     *
     * @return BelongsTo
     */
    public function productionOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class);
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
}
