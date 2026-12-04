<?php

namespace App\Constants;

class ProductBatchConstant
{
    const string CODE_PREFIX = 'B';

    const int ORIGIN_OPENING = 1;
    const int ORIGIN_STOCK_IN = 2;
    const int ORIGIN_ADJUSTMENT = 3;
    const int ORIGIN_SALE_RETURN = 4;
    const int ORIGIN_PURCHASE = 5;
    const int ORIGIN_PRODUCTION = 6;
    const int ORIGIN_MERGE = 7;

    const array ORIGINS = [
        self::ORIGIN_OPENING => 'Opening Stock',
        self::ORIGIN_STOCK_IN => 'Stock In',
        self::ORIGIN_ADJUSTMENT => 'Adjustment',
        self::ORIGIN_SALE_RETURN => 'Sale Return',
        self::ORIGIN_PURCHASE => 'Purchase',
        self::ORIGIN_PRODUCTION => 'Production',
        self::ORIGIN_MERGE => 'Merged',
    ];

    // The kind of batch a stock-in movement of each type starts when it has no batch to go into
    const array ORIGIN_FOR_TYPE = [
        StockMovementConstant::TYPE_OPENING => self::ORIGIN_OPENING,
        StockMovementConstant::TYPE_STOCK_IN => self::ORIGIN_STOCK_IN,
        StockMovementConstant::TYPE_ADJUSTMENT => self::ORIGIN_ADJUSTMENT,
        StockMovementConstant::TYPE_SALE_RETURN => self::ORIGIN_SALE_RETURN,
        StockMovementConstant::TYPE_PURCHASE => self::ORIGIN_PURCHASE,
        StockMovementConstant::TYPE_PRODUCTION => self::ORIGIN_PRODUCTION,
        StockMovementConstant::TYPE_BATCH_MERGE => self::ORIGIN_MERGE,
    ];

    // Movements that take their batch's cost, so they are re-costed with it when the batch's source
    // changes what it put in (another production receipt, or one deleted)
    const array BATCH_COSTED_TYPES = [
        StockMovementConstant::TYPE_SALE,
        StockMovementConstant::TYPE_SALE_RETURN,
        StockMovementConstant::TYPE_ADJUSTMENT,
    ];

    const string STATUS_OPEN = 'open';
    const string STATUS_EMPTY = 'empty';
    const string STATUS_MERGED = 'merged';

    const array STATUSES = [
        self::STATUS_OPEN => 'In Stock',
        self::STATUS_EMPTY => 'Empty',
        self::STATUS_MERGED => 'Merged',
    ];

    const int MAX_MERGE = 20;
}
