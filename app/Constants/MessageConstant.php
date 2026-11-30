<?php

namespace App\Constants;

class MessageConstant
{
    // General MessageConstant.
    const string GENERAL_RESPONSE_ERROR_MESSAGE = 'Something went wrong!';
    const string NOT_FOUND_RESPONSE_MESSAGE = 'Resource not found.';
    const string PASSWORD_RESET_LINK_SENT_MESSAGE =
        'If an account exists for this email, a password reset link has been sent.';
    const string TENANT_CONTEXT_REQUIRED_MESSAGE = 'Switch to a tenant before managing tenant data.';
}
