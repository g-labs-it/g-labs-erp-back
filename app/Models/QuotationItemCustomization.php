<?php

namespace App\Models;

use App\Constants\CustomizationConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'quotation_item_id',
    'customization_id',
    'name',
    'charge_type',
    'details',
    'quantity',
    'unit_price',
    'unit_cost',
    'amount',
    'position',
])]
#[Appends(['charge_type_label'])]
class QuotationItemCustomization extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quotation_item_id' => 'integer',
            'customization_id' => 'integer',
            'charge_type' => 'integer',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'amount' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    /**
     *
     * Summary: Human-readable charge type
     *
     * @return Attribute
     */
    protected function chargeTypeLabel(): Attribute
    {
        return Attribute::get(fn() => CustomizationConstant::CHARGE_TYPES[$this->charge_type] ?? null);
    }

    /**
     *
     * Summary: Get the quotation line this customization is on
     *
     * @return BelongsTo
     */
    public function quotationItem(): BelongsTo
    {
        return $this->belongsTo(QuotationItem::class);
    }

    /**
     *
     * Summary: Get the customization it was added from, even if it has been deleted
     *
     * @return BelongsTo
     */
    public function customization(): BelongsTo
    {
        return $this->belongsTo(Customization::class)->withTrashed();
    }
}
