<?php

namespace App\Constants;

class OrderPaymentConstant
{
    const int METHOD_CASH = 1;
    const int METHOD_BANK_TRANSFER = 2;
    const int METHOD_CARD = 3;
    const int METHOD_CHEQUE = 4;

    const array METHODS = [
        self::METHOD_CASH => 'Cash',
        self::METHOD_BANK_TRANSFER => 'Bank Transfer',
        self::METHOD_CARD => 'Card',
        self::METHOD_CHEQUE => 'Cheque',
    ];

    const string ADVANCE_DESCRIPTION = 'Advance payment';
}
