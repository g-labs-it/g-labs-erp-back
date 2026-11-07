<?php

namespace App\Models;

use App\Constants\OrderConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'from_status',
    'to_status',
    'remarks',
    'created_by',
])]
#[Appends(['from_status_label', 'to_status_label'])]
class OrderStatusHistory extends Model
{
    const null UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'from_status' => 'integer',
            'to_status' => 'integer',
        ];
    }

    /**
     *
     * Summary: Human-readable status before the change
     *
     * @return Attribute
     */
    protected function fromStatusLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::STATUSES[$this->from_status] ?? null);
    }

    /**
     *
     * Summary: Human-readable status after the change
     *
     * @return Attribute
     */
    protected function toStatusLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::STATUSES[$this->to_status] ?? null);
    }

    /**
     *
     * Summary: Get the order whose status changed
     *
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     *
     * Summary: Get the user who changed the status
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
