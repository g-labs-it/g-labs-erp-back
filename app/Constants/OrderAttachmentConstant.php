<?php

namespace App\Constants;

class OrderAttachmentConstant
{
    // Customer artworks are kept on the private disk, one folder per tenant
    const string DISK = 'local';
    const string DIRECTORY = 'order/attachments';

    const int MAX_PER_ORDER = 20;
    const int MAX_PER_UPLOAD = 10;
    const int MAX_SIZE_KB = 20480;

    // Checked against the file name, since design files (AI, PSD, CDR) have no reliable MIME type
    const array EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'ai', 'psd', 'eps', 'cdr', 'svg', 'zip'];

    // Only these (detected from the content) are opened in the browser; anything else, SVG
    // included since it can carry scripts, is always sent as a download
    const array VIEWABLE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
}
