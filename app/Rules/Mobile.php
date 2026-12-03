<?php

namespace App\Rules;

use App\Domain\Identity\MobileNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class Mobile implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (static::normalize($value) === null) {
            $fail('Enter a valid mobile number.')->translate();
        }
    }

    /**
     * Get the stored (E.164) form of a submitted mobile number, or null when
     * it is not a valid mobile number for the configured region.
     *
     * Form Requests use this to normalize input before uniqueness checks.
     */
    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        return MobileNumber::tryParse($value, config()->string('lms.phone_region'))?->e164();
    }
}
