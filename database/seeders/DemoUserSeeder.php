<?php

namespace Database\Seeders;

use App\Domain\Identity\MobileNumber;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Enums\PlatformRole;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\MemberRoles;
use App\Support\Demo\DemoMode;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Creates the demo organization and one user per persona in config/demo.php,
 * and gives every demo organization two sample periods (ORG-14). A persona
 * with a platform role gets that role and no organization membership
 * (ROL-12); one left over from an older seed is removed.
 * Safe to run repeatedly: it resets names, roles, the shared password and
 * the sample periods' dates.
 * Does nothing unless demo mode is on (which it never is in production).
 */
class DemoUserSeeder extends Seeder
{
    /**
     * Sample periods of every demo organization, by name.
     *
     * @var array<string, array{starts_on: string, ends_on: string, grades_close_on: string}>
     */
    private const array PERIODS = [
        '2027 Intake 1' => ['starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', 'grades_close_on' => '2027-07-15'],
        '2027 Intake 2' => ['starts_on' => '2027-07-01', 'ends_on' => '2027-12-31', 'grades_close_on' => '2028-01-15'],
    ];

    public function run(DemoMode $demo): void
    {
        if (! $demo->enabled()) {
            $this->command?->warn('Demo mode is off (DEMO_MODE): no demo users created.');

            return;
        }

        $password = config('demo.password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set DEMO_USER_PASSWORD before seeding demo users.');
        }

        /** @var array<string, array{name: string, mobile: string, role?: string, platform_role?: string, also_member_of?: array<string, string>}> $personas */
        $personas = config('demo.personas');
        $region = (string) config('lms.phone_region');

        /** @var list<array{name: string, slug: string}> $definitions */
        $definitions = [config('demo.organization'), ...config('demo.other_organizations', [])];

        // Seeding provisions several organizations at once: the one approved
        // cross-organization path is used for it.
        Tenancy::acrossOrganizations(fn () => DB::transaction(function () use ($personas, $region, $password, $definitions): void {
            $organizations = collect($definitions)->mapWithKeys(fn (array $definition): array => [
                $definition['slug'] => $this->organization($definition['name'], $definition['slug']),
            ]);

            $home = $organizations->first();

            $organizations->each(fn (Organization $organization) => $this->periods($organization));

            foreach ($personas as $persona) {
                $mobile = MobileNumber::parse($persona['mobile'], $region)->e164();

                $platformRole = isset($persona['platform_role']) ? PlatformRole::from($persona['platform_role']) : null;

                $user = User::query()->firstOrNew(['mobile' => $mobile]);
                $user->forceFill([
                    'name' => $persona['name'],
                    'mobile' => $mobile,
                    'password' => $password,
                    'mobile_verified_at' => $user->mobile_verified_at ?? now(),
                    'must_change_password' => false,
                    'platform_role' => $platformRole,
                    'current_organization_id' => $platformRole === null ? $home->id : null,
                ])->save();

                if ($platformRole !== null) {
                    $organizations->each(fn (Organization $organization) => $this->leave($organization, $user));

                    continue;
                }

                $this->membership($home, $user, $persona['role'] ?? throw new RuntimeException('A demo persona needs a role or a platform_role.'));

                foreach ($persona['also_member_of'] ?? [] as $slug => $role) {
                    $this->membership($organizations->get($slug), $user, $role);
                }
            }
        }));
    }

    private function organization(string $name, string $slug): Organization
    {
        $organization = Organization::withTrashed()->firstOrNew(['slug' => $slug]);

        $organization->forceFill([
            'name' => $name,
            'status' => OrganizationStatus::Active,
            'deleted_at' => null,
        ])->save();

        return $organization;
    }

    private function periods(Organization $organization): void
    {
        foreach (self::PERIODS as $name => $days) {
            AcademicPeriod::query()->updateOrCreate(
                ['organization_id' => $organization->id, 'name' => $name],
                $days,
            );
        }
    }

    /**
     * Remove a platform persona's membership left over from an older seed.
     * Demo data only, so no audit entry is written.
     */
    private function leave(Organization $organization, User $user): void
    {
        app(MemberRoles::class)->revokeAll($organization, $user);

        Membership::query()
            ->where('organization_id', $organization->id)
            ->where('user_id', $user->id)
            ->delete();
    }

    private function membership(?Organization $organization, User $user, string $role): void
    {
        if ($organization === null) {
            throw new RuntimeException('A demo persona names an organization that config/demo.php does not define.');
        }

        Membership::query()->updateOrCreate(
            ['organization_id' => $organization->id, 'user_id' => $user->id],
            ['status' => MembershipStatus::Active],
        );

        // Grant the persona's template once; seeding again adds nothing.
        $roles = app(MemberRoles::class);
        $template = $roles->template(SystemRole::from($role));

        $held = array_map(fn (Role $role) => $role->id, $roles->ofUser($organization, $user));

        if (! in_array($template->id, $held, true)) {
            $roles->grant($organization, $user, $template);
        }
    }
}
