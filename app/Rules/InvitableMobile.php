<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Invitations\CannotInvite;
use App\Models\Organization;
use App\Models\User;
use App\Support\Invitations\Invitees;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The mobile number of an existing account that can be invited to the
 * organization (ORG-06). Run after the `Mobile` format rule.
 */
final class InvitableMobile implements ValidationRule
{
    public function __construct(private readonly Organization $organization) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            app(Invitees::class)->assertInvitable($this->organization, User::findByMobile((string) $value));
        } catch (CannotInvite $exception) {
            $fail($exception->getMessage())->translate($exception->replacements());
        }
    }
}
