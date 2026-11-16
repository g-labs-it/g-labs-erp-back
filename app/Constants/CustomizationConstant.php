<?php

namespace App\Constants;

class CustomizationConstant
{
    const int ACTIVE = 1;
    const int INACTIVE = 0;

    // How a customization is charged: for every unit of the line (a print on each bag), or once for
    // the line whatever the quantity (a screen or die setup fee)
    const int CHARGE_PER_UNIT = 1;
    const int CHARGE_ONCE = 2;

    const array CHARGE_TYPES = [
        self::CHARGE_PER_UNIT => 'Per Unit',
        self::CHARGE_ONCE => 'Once (Setup)',
    ];

    // Customizations one quotation or order line can carry
    const int MAX_PER_ITEM = 10;
}
