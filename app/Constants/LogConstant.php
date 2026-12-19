<?php

namespace App\Constants;

class LogConstant
{
    const array SENSITIVE_FIELDS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'credentials',
        'hub_verify_token',
    ];

    const array SENSITIVE_HEADERS = [
        'authorization',
        'cookie',
        'x-xsrf-token',
        'x-hub-signature-256',
    ];

    const array UNLOGGED_INPUT_PATHS = [
        'api/v1/whatsapp/webhook',
    ];
}
