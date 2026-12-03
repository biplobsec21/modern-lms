<?php

namespace Database\Factories;

use App\Enums\PlatformRole;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'mobile' => fake()->unique()->regexify('\+8801[4-9][0-9]{8}'),
            'mobile_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Give the user an active membership of an organization (a new one when
     * none is given) and make it the organization they used last. Users have
     * no organization unless a test asks for one.
     */
    public function inOrganization(?Organization $organization = null, SystemRole $role = SystemRole::Owner): static
    {
        return $this->afterCreating(function (User $user) use ($organization, $role): void {
            $organization ??= Organization::factory()->create();

            $organization->addMember($user, $role);
            $user->rememberOrganization($organization);

            // Lets tests write route('dashboard') for the user's organization,
            // as a request inside /{organization}/ would.
            URL::defaults(['organization' => $organization->slug]);
        });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has no email address.
     */
    public function withoutEmail(): static
    {
        return $this->state(fn (array $attributes) => [
            'email' => null,
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model's mobile number has not been verified.
     */
    public function mobileUnverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'mobile_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model must choose a new password at next sign-in.
     */
    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'must_change_password' => true,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * A platform staff member (ROL-12) with confirmed two-factor
     * authentication, as the console requires (ACC-02).
     */
    public function platformStaff(PlatformRole $role = PlatformRole::Support): static
    {
        return $this->withTwoFactor()->afterMaking(function (User $user) use ($role): void {
            $user->forceFill(['platform_role' => $role]);
        });
    }

    public function platformAdministrator(): static
    {
        return $this->platformStaff(PlatformRole::Administrator);
    }
}
