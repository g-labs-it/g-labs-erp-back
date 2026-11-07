<?php

namespace App\Constants;

class StockMovementConstant
{
    const int TYPE_OPENING = 1;
    const int TYPE_STOCK_IN = 2;
    const int TYPE_ADJUSTMENT = 3;
    const int TYPE_SALE = 4;
    const int TYPE_SALE_RETURN = 5;
    const int TYPE_PURCHASE = 6;

    const array TYPES = [
        self::TYPE_OPENING => 'Opening Stock',
        self::TYPE_STOCK_IN => 'Stock In',
        self::TYPE_ADJUSTMENT => 'Adjustment',
        self::TYPE_SALE => 'Sale',
        self::TYPE_SALE_RETURN => 'Sale Return',
        self::TYPE_PURCHASE => 'Purchase',
    ];

    const array MANUAL_TYPES = [
        self::TYPE_STOCK_IN,
        self::TYPE_ADJUSTMENT,
    ];
}
