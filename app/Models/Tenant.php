<?php

namespace App\Models;

use App\Constants\TenantConstant;
use App\Constants\UserConstant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'code',
    'slug',
    'name',
    'email',
    'phone',
    'logo',
    'city',
    'address',
    'subscription_plan',
    'status',
    'remarks',
    'created_by',
    'updated_by',
])]
class Tenant extends Model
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
            'phone' => 'array',
        ];
    }

    /**
     *
     * Summary: Configure tenant code
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $lastTenant = static::withTrashed()
                ->where('code', 'LIKE', TenantConstant::CODE_PREFIX . '-%')
                ->orderByRaw("CAST(SUBSTRING(code, 5) AS UNSIGNED) DESC")
                ->first();

            if ($lastTenant) {
                $lastNumber = (int)substr($lastTenant->code, strlen(TenantConstant::CODE_PREFIX) + 1);
                $nextNumber = $lastNumber + 1;

            } else {
                $nextNumber = 1;
            }

            $model->code = TenantConstant::CODE_PREFIX . '-' .
                str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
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
            ->useLogName('tenant');
    }

    /**
     *
     * Summary: Get the owner user for this tenant
     *
     * @return HasOne
     */
    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', UserConstant::OWNER);
    }

    /**
     *
     * Summary: Get all users that belong to this tenant
     *
     * @return HasMany
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     *
     * Summary: Get the customers of this tenant
     *
     * @return HasMany
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     *
     * Summary: Get the products of this tenant
     *
     * @return HasMany
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     *
     * Summary: Get the orders of this tenant
     *
     * @return HasMany
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     *
     * Summary: Get the settings for this tenant
     *
     * @return HasOne
     */
    public function setting(): HasOne
    {
        return $this->hasOne(TenantSetting::class);
    }

    /**
     *
     * Summary: Get the third-party integrations configured for this tenant
     *
     * @return HasMany
     */
    public function integrations(): HasMany
    {
        return $this->hasMany(TenantIntegration::class);
    }

    /**
     *
     * Summary: Get the user who created this tenant
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this tenant
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
