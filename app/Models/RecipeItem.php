<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'recipe_id',
    'raw_material_id',
    'quantity',
    'position',
])]
class RecipeItem extends Model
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
            'raw_material_id' => 'integer',
            'quantity' => 'decimal:4',
            'position' => 'integer',
        ];
    }

    /**
     *
     * Summary: Get the recipe this item belongs to
     *
     * @return BelongsTo
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     *
     * Summary: Get the raw material this item uses
     *
     * @return BelongsTo
     */
    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class)->withTrashed();
    }
}
