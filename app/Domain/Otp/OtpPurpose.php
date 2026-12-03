<?php

declare(strict_types=1);

namespace App\Domain\Otp;

/**
 * What a one-time passcode proves control of a mobile number for.
 * A passcode issued for one purpose is never accepted for another.
 */
enum OtpPurpose: string
{
    case ResetPassword = 'reset_password';
    case ChangeMobile = 'change_mobile';
}
