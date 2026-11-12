<?php

namespace App\Constants;

class SupplierConstant
{
    const int ACTIVE = 1;
    const int INACTIVE = 0;

    const string CODE_PREFIX = 'SUP';

    // Raw material suppliers sell what purchases buy; manufacturing suppliers make products for the
    // tenant (outsourced production)
    const int TYPE_RAW_MATERIAL = 1;
    const int TYPE_MANUFACTURING = 2;

    const array TYPES = [
        self::TYPE_RAW_MATERIAL => 'Raw Material Supplier',
        self::TYPE_MANUFACTURING => 'Manufacturing Supplier',
    ];
}
