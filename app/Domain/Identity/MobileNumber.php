<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use Stringable;

/**
 * A mobile number in its one canonical form (E.164, e.g. +8801712345678).
 *
 * Local and international spellings of the same number parse to equal values,
 * so uniqueness and lookup can rely on the stored string.
 */
final readonly class MobileNumber implements Stringable
{
    private function __construct(private string $e164) {}

    /**
     * Parse local or international input into a mobile number.
     *
     * @param  string  $region  ISO 3166-1 alpha-2 region the number must belong to, also used to read local input.
     *
     * @throws InvalidMobileNumber
     */
    public static function parse(string $input, string $region): self
    {
        $region = strtoupper(trim($region));
        $input = trim($input);
        $util = PhoneNumberUtil::getInstance();

        // Only digits, a leading plus and common separators are accepted;
        // libphonenumber would otherwise read letters as vanity digits.
        if ($input === '' || preg_match('/^\+?[\d\s().\-]+$/', $input) !== 1) {
            throw InvalidMobileNumber::notAMobileNumber();
        }

        try {
            $number = $util->parse($input, $region);
        } catch (NumberParseException) {
            throw InvalidMobileNumber::notAMobileNumber();
        }

        if (! $util->isValidNumberForRegion($number, $region)) {
            throw InvalidMobileNumber::notAMobileNumber();
        }

        // Some regions cannot tell mobile from fixed lines by number alone.
        $type = $util->getNumberType($number);

        if ($type !== PhoneNumberType::MOBILE && $type !== PhoneNumberType::FIXED_LINE_OR_MOBILE) {
            throw InvalidMobileNumber::notAMobileNumber();
        }

        return new self($util->format($number, PhoneNumberFormat::E164));
    }

    /**
     * Parse the input, or return null when it is not a valid mobile number.
     */
    public static function tryParse(?string $input, string $region): ?self
    {
        if ($input === null) {
            return null;
        }

        try {
            return self::parse($input, $region);
        } catch (InvalidMobileNumber) {
            return null;
        }
    }

    public function e164(): string
    {
        return $this->e164;
    }

    /**
     * The number with its middle digits hidden (e.g. +8801•••••5678), for
     * showing where a passcode went without repeating the whole number.
     */
    public function masked(): string
    {
        $visibleEnd = 4;
        $visibleStart = max(2, min(5, strlen($this->e164) - $visibleEnd - 4));
        $hidden = max(0, strlen($this->e164) - $visibleStart - $visibleEnd);

        return substr($this->e164, 0, $visibleStart).str_repeat('•', $hidden).substr($this->e164, -$visibleEnd);
    }

    public function equals(self $other): bool
    {
        return $this->e164 === $other->e164;
    }

    public function __toString(): string
    {
        return $this->e164;
    }
}
