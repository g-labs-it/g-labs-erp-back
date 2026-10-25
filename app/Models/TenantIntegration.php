<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'provider',
    'credentials',
    'settings',
    'is_active',
    'created_by',
    'updated_by',
])]
#[Hidden(['credentials'])]
#[Appends(['configured_credentials'])]
class TenantIntegration extends Model
{
    use LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'credentials' => 'encrypted:array',
            'settings' => 'array',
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
            ->logOnly(['provider', 'settings', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('tenant_integration');
    }

    /**
     *
     * Summary: Names of the credential fields that hold a value, so the UI can show which
     * secrets are saved without ever receiving them
     *
     * @return Attribute
     */
    protected function configuredCredentials(): Attribute
    {
        return Attribute::get(fn() => array_keys(array_filter(
            $this->credentials ?? [],
            fn($value) => $value !== null && $value !== ''
        )));
    }

    /**
     *
     * Summary: Get the tenant this integration belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the user who created this integration
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this integration
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
