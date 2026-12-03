<?php

namespace App\Models;

use App\Concerns\HasOrganizations;
use App\Concerns\HasPublicId;
use App\Domain\Identity\InvalidMobileNumber;
use App\Domain\Identity\MobileNumber;
use App\Enums\PlatformRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string $mobile Always stored in E.164 (e.g. +8801712345678)
 * @property Carbon|null $mobile_verified_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $must_change_password
 * @property Carbon|null $first_signed_in_at
 * @property PlatformRole|null $platform_role Set only by an operator command (ROL-12)
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string $public_id
 * @property int|null $current_organization_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Organization|null $currentOrganization
 * @property-read Collection<int, Membership> $organizationMemberships
 */
#[Fillable(['name', 'email', 'mobile', 'password', 'current_organization_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasOrganizations, HasPublicId, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Find the user who owns a mobile number given in local or international form.
     */
    public static function findByMobile(string $input): ?self
    {
        $mobile = MobileNumber::tryParse($input, config()->string('lms.phone_region'));

        if ($mobile === null) {
            return null;
        }

        return static::query()->where('mobile', $mobile->e164())->first();
    }

    /**
     * Store the mobile number in E.164 whatever form it was given in.
     *
     * @return Attribute<string|null, string|null>
     *
     * @throws InvalidMobileNumber
     */
    protected function mobile(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value === null
                ? null
                : MobileNumber::parse($value, config()->string('lms.phone_region'))->e164(),
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'mobile_verified_at' => 'datetime',
            'must_change_password' => 'boolean',
            'first_signed_in_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'platform_role' => PlatformRole::class,
        ];
    }

    /**
     * Whether the person holds any platform role (ROL-12).
     */
    public function isPlatformStaff(): bool
    {
        return $this->platform_role !== null;
    }

    public function isPlatformAdministrator(): bool
    {
        return $this->platform_role === PlatformRole::Administrator;
    }

    /**
     * Whether a second factor is confirmed, as platform staff need (ACC-02).
     * Passkeys alone do not count yet.
     */
    public function hasConfirmedTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Users appear in addresses by public identifier, never by id (TEN-11).
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Users are bound from addresses only under /{organization}/ and only
     * when they have a membership (of any status) of that organization. The
     * membership relation is organization-scoped, so with no organization
     * selected the binding fails closed (TEN-04, TEN-05).
     *
     * @param  Builder<static>|Relation<static, *, *>  $query
     * @return Builder<static>|Relation<static, *, *>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->whereHas('organizationMemberships');
    }
}
