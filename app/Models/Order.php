<?php

namespace App\Models;

use App\Constants\OrderConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'customer_id',
    'code',
    'status',
    'delivery_method',
    'recipient_name',
    'recipient_phone',
    'recipient_phone_other',
    'delivery_address',
    'city',
    'package_weight',
    'courier_waybill',
    'courier_booked_at',
    'delivery_date',
    'payment_method',
    'payment_status',
    'subtotal',
    'discount_type',
    'discount_value',
    'discount',
    'delivery_fee',
    'total',
    'paid_amount',
    'cod_amount',
    'sold_at',
    'remarks',
    'created_by',
    'updated_by',
])]
#[Appends(['status_label', 'delivery_method_label', 'payment_method_label', 'payment_status_label'])]
class Order extends Model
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
            'customer_id' => 'integer',
            'status' => 'integer',
            'delivery_method' => 'integer',
            'package_weight' => 'decimal:3',
            'courier_booked_at' => 'datetime',
            'delivery_date' => 'date:Y-m-d',
            'payment_method' => 'integer',
            'payment_status' => 'integer',
            'subtotal' => 'decimal:2',
            'discount_type' => 'integer',
            'discount_value' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'cod_amount' => 'decimal:2',
            'sold_at' => 'date:Y-m-d',
        ];
    }

    /**
     *
     * Summary: Configure order code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $lastOrder = static::withTrashed()
                ->where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', OrderConstant::CODE_PREFIX . '-%')
                ->orderByRaw("CAST(SUBSTRING(code, 5) AS UNSIGNED) DESC")
                ->first();

            if ($lastOrder) {
                $lastNumber = (int)substr($lastOrder->code, strlen(OrderConstant::CODE_PREFIX) + 1);
                $nextNumber = $lastNumber + 1;

            } else {
                $nextNumber = 1;
            }

            $model->code = OrderConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });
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
            ->useLogName('order');
    }

    /**
     *
     * Summary: Human-readable order status
     *
     * @return Attribute
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::STATUSES[$this->status] ?? null);
    }

    /**
     *
     * Summary: Human-readable delivery method
     *
     * @return Attribute
     */
    protected function deliveryMethodLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::DELIVERY_METHODS[$this->delivery_method] ?? null);
    }

    /**
     *
     * Summary: Human-readable payment method
     *
     * @return Attribute
     */
    protected function paymentMethodLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::PAYMENT_METHODS[$this->payment_method] ?? null);
    }

    /**
     *
     * Summary: Human-readable payment status
     *
     * @return Attribute
     */
    protected function paymentStatusLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::PAYMENT_STATUSES[$this->payment_status] ?? null);
    }

    /**
     *
     * Summary: Get the tenant this order belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the customer who placed this order
     *
     * @return BelongsTo
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the production orders making products for this order, oldest first
     *
     * @return HasMany
     */
    public function productionOrders(): HasMany
    {
        return $this->hasMany(ProductionOrder::class)->orderBy('id');
    }

    /**
     *
     * Summary: Get the items of this order, in display order
     *
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    /**
     *
     * Summary: Get the status changes of this order, oldest first
     *
     * @return HasMany
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    /**
     *
     * Summary: Get the payments received for this order
     *
     * @return HasMany
     */
    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->orderBy('paid_at')->orderBy('id');
    }

    /**
     *
     * Summary: Get the files attached to this order (customer artworks)
     *
     * @return HasMany
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class)->orderBy('id');
    }

    /**
     *
     * Summary: Get the invoice of this order, if one was generated
     *
     * @return HasOne
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     *
     * Summary: Get the quotation this order was made from
     *
     * @return HasOne
     */
    public function quotation(): HasOne
    {
        return $this->hasOne(Quotation::class);
    }

    /**
     *
     * Summary: Get the user who created this order
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this order
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
