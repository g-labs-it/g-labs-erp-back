<?php

namespace App\Helpers;

class PhoneNumberHelper
{
    /**
     *
     * Summary: Normalize a Sri Lankan phone number to the local 10-digit format (0771234567).
     * Accepts what people actually type or paste: spaces, dashes, brackets, a missing leading
     * 0 (771234567) or the international form (+94 77 123 4567, 0094771234567). Anything else
     * is returned with only its separators removed, so validation can reject it
     *
     * @param string|null $phone
     * @return string|null
     */
    public static function normalize(string|null $phone): string|null
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-().]/', '', trim($phone));

        if ($digits === '') {
            return null;
        }

        if (preg_match('/^(?:\+|00)?94(\d{9})$/', $digits, $matches)) {
            return '0' . $matches[1];
        }

        if (preg_match('/^\d{9}$/', $digits) && $digits[0] !== '0') {
            return '0' . $digits;
        }

        return $digits;
    }

    /**
     *
     * Summary: Convert a local 10-digit number (0771234567) to the international form without a
     * plus (94771234567), as SMS gateways and the WhatsApp Cloud API expect
     *
     * @param string $phone
     * @return string
     */
    public static function toInternational(string $phone): string
    {
        return '94' . substr($phone, 1);
    }
}
