<?php

namespace App\Models;

use App\Constants\OrderPaymentConstant;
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
    'order_id',
    'amount',
    'payment_method',
    'reference',
    'description',
    'paid_at',
    'created_by',
    'updated_by',
])]
#[Appends(['payment_method_label'])]
class OrderPayment extends Model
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
            'order_id' => 'integer',
            'amount' => 'decimal:2',
            'payment_method' => 'integer',
            'paid_at' => 'date:Y-m-d',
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
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('order payment');
    }

    /**
     *
     * Summary: Human-readable payment method
     *
     * @return Attribute
     */
    protected function paymentMethodLabel(): Attribute
    {
        return Attribute::get(fn() => OrderPaymentConstant::METHODS[$this->payment_method] ?? null);
    }

    /**
     *
     * Summary: Get the order this payment is for
     *
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     *
     * Summary: Get the user who recorded this payment
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
