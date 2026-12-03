<?php

declare(strict_types=1);

namespace App\Domain\Organizations;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * An organization's contact phone in E.164 (ORG-02). Unlike a sign-in
 * number it may be any valid type, an office line included, and in any
 * country; local input is read in the platform's region.
 */
final class ContactPhone
{
    public static function normalize(mixed $input, string $region): ?string
    {
        if (! is_string($input)) {
            return null;
        }

        $input = trim($input);

        // Letters would otherwise be read as vanity digits.
        if ($input === '' || preg_match('/^\+?[\d\s().\-]+$/', $input) !== 1) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($input, strtoupper($region));
        } catch (NumberParseException) {
            return null;
        }

        return $util->isValidNumber($number) ? $util->format($number, PhoneNumberFormat::E164) : null;
    }
}
