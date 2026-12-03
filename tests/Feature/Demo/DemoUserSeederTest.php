<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Support\Facades\Hash;

it('creates nothing when demo mode is off', function () {
    config(['demo.enabled' => false, 'demo.password' => 'demo-password-1']);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(Team::query()->count())->toBe(0);
});

it('creates nothing in production even when demo mode is configured', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->app->detectEnvironment(fn () => 'production');

    $this->seed(DemoUserSeeder::class);

    expect(User::query()->count())->toBe(0);
});

it('creates one verified user per persona in the demo organization', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);

    $this->seed(DatabaseSeeder::class);

    $team = Team::query()->where('slug', 'demo-training-center')->sole();
    $personas = config('demo.personas');

    expect(array_keys($personas))->toBe([
        'platform_administrator', 'organization_owner', 'organization_administrator', 'training_manager',
        'teacher', 'assessor', 'learner', 'guardian',
    ])
        ->and(User::query()->count())->toBe(8)
        ->and($team->memberships()->count())->toBe(8)
        ->and($team->memberships()->where('role', TeamRole::Owner->value)->count())->toBe(1);

    foreach ($personas as $persona) {
        $user = User::findByMobile($persona['mobile']);

        expect($user)->not->toBeNull()
            ->and($user->name)->toBe($persona['name'])
            ->and($user->mobile_verified_at)->not->toBeNull()
            ->and($user->must_change_password)->toBeFalse()
            ->and($user->current_team_id)->toBe($team->id)
            ->and(Hash::check('demo-password-1', $user->password))->toBeTrue()
            ->and($team->memberships()->where('user_id', $user->id)->sole()->role)->toBe(TeamRole::from($persona['role']));
    }
});

it('is idempotent and resets the shared password', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->seed(DemoUserSeeder::class);

    User::findByMobile('01300000007')->forceFill(['password' => 'something-else', 'must_change_password' => true])->save();

    config(['demo.password' => 'demo-password-2']);
    $this->seed(DemoUserSeeder::class);

    expect(User::query()->count())->toBe(8)
        ->and(Team::withTrashed()->count())->toBe(1)
        ->and(DB::table('team_members')->count())->toBe(8)
        ->and(Hash::check('demo-password-2', User::findByMobile('01300000007')->password))->toBeTrue()
        ->and(User::findByMobile('01300000007')->must_change_password)->toBeFalse();
});

it('lets a demo user sign in and reach the dashboard without a verification step', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->seed(DemoUserSeeder::class);

    $this->post(route('login.store'), ['mobile' => '01300000007', 'password' => 'demo-password-1'])
        ->assertRedirect();

    $this->assertAuthenticated();
    $this->withoutVite()->get(route('dashboard', ['current_team' => 'demo-training-center']))->assertOk();
});

it('refuses to seed without a shared password', function () {
    config(['demo.enabled' => true, 'demo.password' => null]);

    expect(fn () => $this->seed(DemoUserSeeder::class))->toThrow(RuntimeException::class);
});
