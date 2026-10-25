<?php

namespace App\Helpers;

use App\Constants\MessageConstant;
use Exception;
use Illuminate\Support\Facades\Auth;

class TenantContextHelper
{
    /**
     *
     * Summary: Resolve the tenant the authenticated user is working in - tenant staff get
     * their own tenant, platform staff the tenant they switched to
     *
     * @return int
     * @throws Exception
     */
    public static function requireTenantId(): int
    {
        $tenantId = Auth::user()?->effectiveTenantId();

        if (!$tenantId) {
            throw new Exception(MessageConstant::TENANT_CONTEXT_REQUIRED_MESSAGE, 422);
        }

        return $tenantId;
    }
}
