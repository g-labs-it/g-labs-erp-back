<?php

namespace App\Constants;

class ProductConstant
{
    const int ACTIVE = 1;
    const int INACTIVE = 0;

    const string CODE_PREFIX = 'PRD';

    const string DEFAULT_UNIT = 'pcs';

    const array UNITS = ['pcs', 'set', 'pair', 'box', 'roll', 'm', 'cm', 'yd', 'kg', 'g', 'l', 'ml'];
}
