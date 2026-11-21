<?php

namespace App\Constants;

class SupplierBillConstant
{
    const string CODE_PREFIX = 'MB';

    const int STATUS_ACTIVE = 1;
    const int STATUS_CANCELLED = 2;

    const array STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    const int MAX_LINES = 200;
}
