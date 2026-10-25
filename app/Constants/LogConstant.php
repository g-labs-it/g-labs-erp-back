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
    ];

    const array SENSITIVE_HEADERS = [
        'authorization',
        'cookie',
        'x-xsrf-token',
    ];
}
