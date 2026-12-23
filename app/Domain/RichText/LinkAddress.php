<?php

declare(strict_types=1);

namespace App\Domain\RichText;

/**
 * Which addresses a link may point to. A web address is http or https with
 * a host; a document link may also be an email address.
 */
final class LinkAddress
{
    public static function isWeb(string $address): bool
    {
        $scheme = strtolower((string) parse_url($address, PHP_URL_SCHEME));
        $host = (string) parse_url($address, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true)
            && $host !== ''
            && filter_var($address, FILTER_VALIDATE_URL) !== false;
    }

    public static function isEmail(string $address): bool
    {
        if (strncasecmp($address, 'mailto:', 7) !== 0) {
            return false;
        }

        return filter_var(substr($address, 7), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isAllowedInDocument(string $address): bool
    {
        return self::isWeb($address) || self::isEmail($address);
    }
}
