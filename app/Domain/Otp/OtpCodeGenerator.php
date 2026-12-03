<?php

declare(strict_types=1);

namespace App\Domain\Otp;

use InvalidArgumentException;

/**
 * Generates numeric passcodes from the system's secure random source.
 */
class OtpCodeGenerator
{
    /**
     * @return string A code of exactly $length digits; leading zeros are kept.
     */
    public function generate(int $length): string
    {
        if ($length < 4 || $length > 10) {
            throw new InvalidArgumentException('A passcode must have between 4 and 10 digits.');
        }

        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= random_int(0, 9);
        }

        return $code;
    }
}
