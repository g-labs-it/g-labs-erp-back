<?php

namespace App\Constants;

class PurchaseAttachmentConstant
{
    // Scanned supplier invoices and bills are kept on the private disk, one folder per tenant
    const string DISK = 'local';
    const string DIRECTORY = 'purchase/attachments';

    const int MAX_PER_PURCHASE = 10;
    const int MAX_SIZE_KB = 5120;
    const array MIMES = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
}
