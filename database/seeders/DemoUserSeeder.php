<?php

namespace Database\Seeders;

use App\Domain\Identity\MobileNumber;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Support\Demo\DemoMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Creates the demo organization and one user per persona in config/demo.php.
 * Safe to run repeatedly: it resets names, roles and the shared password.
 * Does nothing unless demo mode is on (which it never is in production).
 */
class DemoUserSeeder extends Seeder
{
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

        /** @var array<string, array{name: string, mobile: string, role: string}> $personas */
        $personas = config('demo.personas');
        $region = (string) config('lms.phone_region');

        DB::transaction(function () use ($personas, $region, $password): void {
            $team = Team::withTrashed()->firstOrNew(['slug' => config('demo.organization.slug')]);
            $team->forceFill([
                'name' => config('demo.organization.name'),
                'slug' => config('demo.organization.slug'),
                'is_personal' => false,
                'deleted_at' => null,
            ])->saveQuietly();

            foreach ($personas as $persona) {
                $mobile = MobileNumber::parse($persona['mobile'], $region)->e164();

                $user = User::query()->firstOrNew(['mobile' => $mobile]);
                $user->forceFill([
                    'name' => $persona['name'],
                    'mobile' => $mobile,
                    'password' => $password,
                    'mobile_verified_at' => $user->mobile_verified_at ?? now(),
                    'must_change_password' => false,
                    'current_team_id' => $team->id,
                ])->save();

                $team->memberships()->updateOrCreate(
                    ['user_id' => $user->id],
                    ['role' => TeamRole::from($persona['role'])],
                );
            }
        });
    }
}
