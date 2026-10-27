<?php

namespace App\Constants;

class ProductConstant
{
    const int ACTIVE = 1;
    const int INACTIVE = 0;

    const string CODE_PREFIX = 'PRD';

    const int TYPE_PURCHASED = 1;
    const int TYPE_MANUFACTURED = 2;

    const array TYPES = [
        self::TYPE_PURCHASED => 'Purchased',
        self::TYPE_MANUFACTURED => 'Manufactured',
    ];

    const string DEFAULT_UNIT = 'pcs';

    const array UNITS = ['pcs', 'set', 'pair', 'box', 'roll', 'm', 'cm', 'kg', 'g', 'l', 'ml'];
}
