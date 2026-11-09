<?php

namespace App\Constants;

class InvoiceConstant
{
    const string CODE_PREFIX = 'INV';

    // Used when the tenant hasn't chosen an invoice colour
    const string DEFAULT_COLOR = '#75C7F0';

    const array CURRENCY_SYMBOLS = [
        'LKR' => 'Rs.',
        'USD' => '$',
    ];
}
