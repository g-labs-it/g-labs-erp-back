<?php

namespace App\Constants;

class RawMaterialMovementConstant
{
    const int TYPE_OPENING = 1;
    const int TYPE_STOCK_IN = 2;
    const int TYPE_ADJUSTMENT = 3;
    const int TYPE_PURCHASE = 4;
    const int TYPE_PURCHASE_RETURN = 5;
    const int TYPE_PRODUCTION = 6;
    const int TYPE_PRODUCTION_RETURN = 7;
    const int TYPE_PRODUCTION_UNUSED = 8;

    const array TYPES = [
        self::TYPE_OPENING => 'Opening Stock',
        self::TYPE_STOCK_IN => 'Stock In',
        self::TYPE_ADJUSTMENT => 'Adjustment',
        self::TYPE_PURCHASE => 'Purchase',
        self::TYPE_PURCHASE_RETURN => 'Purchase Return',
        self::TYPE_PRODUCTION => 'Used in Production',
        self::TYPE_PRODUCTION_RETURN => 'Production Cancelled',
        self::TYPE_PRODUCTION_UNUSED => 'Returned Unused',
    ];

    // The types a user may record by hand; the rest come from purchases and production
    const array MANUAL_TYPES = [
        self::TYPE_STOCK_IN,
        self::TYPE_ADJUSTMENT,
    ];
}
