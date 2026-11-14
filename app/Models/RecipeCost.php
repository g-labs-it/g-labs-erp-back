<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'recipe_id',
    'cost_type_id',
    'amount',
    'position',
])]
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
}
