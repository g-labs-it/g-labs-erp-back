<?php

namespace App\Constants;

class DashboardConstant
{
    // Orders and production orders collected (or delivered) within this many days, or overdue,
    // are listed as due soon; the frontend highlights the same rows in red
    const int COLLECTION_ALERT_DAYS = 3;

    // Order statuses in which the shop still has to get the order ready
    const array COLLECTION_ALERT_STATUSES = [
        OrderConstant::STATUS_PENDING,
        OrderConstant::STATUS_CONFIRMED,
        OrderConstant::STATUS_IN_PRODUCTION,
        OrderConstant::STATUS_READY_TO_DISPATCH,
    ];

    // Order statuses counted in the pipeline: everything not yet delivered, cancelled or returned
    const array OPEN_ORDER_STATUSES = [
        OrderConstant::STATUS_PENDING,
        OrderConstant::STATUS_CONFIRMED,
        OrderConstant::STATUS_IN_PRODUCTION,
        OrderConstant::STATUS_READY_TO_DISPATCH,
        OrderConstant::STATUS_DISPATCHED,
    ];

    // Production orders still being made
    const array OPEN_PRODUCTION_STATUSES = [
        ProductionOrderConstant::STATUS_DRAFT,
        ProductionOrderConstant::STATUS_IN_PROGRESS,
    ];

    const int SALES_TREND_DAYS = 30;
    const int LIST_LIMIT = 6;
}
