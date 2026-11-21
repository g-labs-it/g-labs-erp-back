<?php

namespace App\Constants;

class ReportConstant
{
    const int MAX_RANGE_DAYS = 366;

    const string MONEY_OUT_EXPENSE = 'expense';
    const string MONEY_OUT_PURCHASE_PAYMENT = 'purchase_payment';
    const string MONEY_OUT_SUPPLIER_BILL_PAYMENT = 'supplier_bill_payment';
    const string MONEY_OUT_PRODUCTION_EXTRA = 'production_extra';

    const array MONEY_OUT_SOURCES = [
        self::MONEY_OUT_EXPENSE => 'Expenses',
        self::MONEY_OUT_PURCHASE_PAYMENT => 'Purchase Payments',
        self::MONEY_OUT_SUPPLIER_BILL_PAYMENT => 'Supplier Bill Payments',
        self::MONEY_OUT_PRODUCTION_EXTRA => 'Production Extra Costs',
    ];
}
