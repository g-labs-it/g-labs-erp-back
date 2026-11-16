<?php

namespace App\Models;

use App\Constants\CustomizationConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'name',
    'charge_type',
    'price',
    'cost',
    'remarks',
    'is_active',
    'created_by',
    'updated_by',
])]
#[Appends(['charge_type_label'])]
class Customization extends Model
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
            'charge_type' => 'integer',
            'price' => 'decimal:2',
            'cost' => 'decimal:2',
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
            ->logOnly(['name', 'charge_type', 'price', 'cost', 'remarks', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('customization');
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
     * Summary: Get the user who created this customization
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this customization
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
