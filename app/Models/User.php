<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'active_tenant_id',
    'name',
    'email',
    'phone',
    'address',
    'password',
    'profile_picture',
    'status',
    'role',
    'created_by',
    'updated_by',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes, LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'active_tenant_id' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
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
            ->useLogName('user_management');
    }

    /**
     *
     * Summary: Get the tenant this user belongs to (null for platform staff)
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the tenant this platform-staff user is currently acting as
     *
     * @return BelongsTo
     */
    public function activeTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'active_tenant_id');
    }

    /**
     *
     * Summary: Determine whether this user is platform staff (not tied to any tenant)
     *
     * @return bool
     */
    public function isPlatformStaff(): bool
    {
        return $this->tenant_id === null;
    }

    /**
     *
     * Summary: Resolve the tenant this user is scoped to - their own tenant_id for
     * tenant staff, or the tenant they've switched to for platform staff
     *
     * @return int|null
     */
    public function effectiveTenantId(): null|int
    {
        return $this->tenant_id ?? $this->active_tenant_id;
    }
}
