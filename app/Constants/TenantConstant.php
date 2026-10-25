<?php

namespace App\Constants;

class TenantConstant
{
    const int ACTIVE = 1;
    const int INACTIVE = 0;
    const string STATUS_ACTIVE = 'ACTIVE';
    const string STATUS_INACTIVE = 'INACTIVE';
    const string STATUS_SUSPENDED = 'SUSPENDED';
    const string STATUS_PENDING = 'PENDING';

    const array STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_SUSPENDED,
        self::STATUS_PENDING,
    ];

    const string SUBSCRIPTION_PLAN_FREE = 'FREE';
    const string SUBSCRIPTION_PLAN_BASIC = 'BASIC';
    const string SUBSCRIPTION_PLAN_PRO = 'PRO';
    const string SUBSCRIPTION_PLAN_ENTERPRISE = 'ENTERPRISE';

    const array SUBSCRIPTION_PLANS = [
        self::SUBSCRIPTION_PLAN_FREE,
        self::SUBSCRIPTION_PLAN_BASIC,
        self::SUBSCRIPTION_PLAN_PRO,
        self::SUBSCRIPTION_PLAN_ENTERPRISE,
    ];

    const string CODE_PREFIX = 'TNT';
}
