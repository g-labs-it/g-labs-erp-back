<?php

namespace App\Constants;

use App\Models\User;

class UserConstant
{
    // Platform roles - users with no tenant_id
    const string SUPER_ADMIN = 'Super-Admin';
    const string ADMIN = 'Admin';

    // Tenant roles - users that belong to a tenant
    const string OWNER = 'Owner';
    const string MANAGER = 'Manager';
    const string STAFF = 'Staff';

    const array PLATFORM_ROLES = [
        self::SUPER_ADMIN,
        self::ADMIN,
    ];

    const array TENANT_ROLES = [
        self::OWNER,
        self::MANAGER,
        self::STAFF,
    ];

    const string STATUS_PENDING = 'PENDING';
    const string STATUS_APPROVED = 'APPROVED';
    const string STATUS_DELETED = 'DELETED';

    /**
     *
     * Summary: Roles the given user may assign to a user of the given tenant - tenant
     * users only get tenant roles, platform users only platform roles, and only a
     * Super-Admin may grant Super-Admin
     *
     * @param User $actor
     * @param int|string|null $tenantId
     * @return array
     */
    public static function assignableRoles(User $actor, int|string|null $tenantId): array
    {
        if ($tenantId) {
            return self::TENANT_ROLES;
        }

        if ($actor->hasRole(self::SUPER_ADMIN)) {
            return self::PLATFORM_ROLES;
        }

        return [self::ADMIN];
    }
}
