<?php

declare(strict_types=1);

use App\Domain\RichText\DocumentWalk;
use App\Enums\PlatformRole;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\MemberRoles;
use App\Support\RichText\RichText;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('creates nothing when demo mode is off', function () {
    config(['demo.enabled' => false, 'demo.password' => 'demo-password-1']);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(Organization::query()->count())->toBe(0);
});

it('creates nothing in production even when demo mode is configured', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->app->detectEnvironment(fn () => 'production');

    $this->seed(DemoUserSeeder::class);

    expect(User::query()->count())->toBe(0);
});

it('gives each persona the template of its user type', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);

    $this->seed(DatabaseSeeder::class);

    expect(array_map(fn (array $persona) => $persona['role'] ?? null, config('demo.personas')))->toBe([
        'platform_administrator' => null,
        'organization_owner' => 'owner',
        'organization_administrator' => 'administrator',
        'training_manager' => 'training_manager',
        'teacher' => 'teacher',
        'assessor' => 'assessor',
        'learner' => 'learner',
        'guardian' => 'guardian',
    ]);
});

it('creates one verified user per persona in the demo organization', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);

    $this->seed(DatabaseSeeder::class);

    $organization = Organization::query()->where('slug', 'demo-training-center')->sole();
    $personas = config('demo.personas');

    expect(array_keys($personas))->toBe([
        'platform_administrator', 'organization_owner', 'organization_administrator', 'training_manager',
        'teacher', 'assessor', 'learner', 'guardian',
    ])
        ->and(User::query()->count())->toBe(8)
        ->and(withinOrganization($organization, fn () => $organization->memberships()->count()))->toBe(7)
        ->and(app(MemberRoles::class)->holders($organization, roleTemplate(SystemRole::Owner)))->toBe(1);

    foreach (array_filter($personas, fn (array $persona) => isset($persona['role'])) as $persona) {
        $user = User::findByMobile($persona['mobile']);

        expect($user)->not->toBeNull()
            ->and($user->name)->toBe($persona['name'])
            ->and($user->mobile_verified_at)->not->toBeNull()
            ->and($user->must_change_password)->toBeFalse()
            ->and($user->current_organization_id)->toBe($organization->id)
            ->and(Hash::check('demo-password-1', $user->password))->toBeTrue()
            ->and($user->platform_role)->toBeNull()
            ->and(heldRoleNames($user, $organization))->toBe([$persona['role']]);
    }
});

it('gives the demo platform administrator the platform role and no membership', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);

    $this->seed(DatabaseSeeder::class);

    $admin = User::findByMobile('01300000001');

    expect($admin->platform_role)->toBe(PlatformRole::Administrator)
        ->and($admin->current_organization_id)->toBeNull()
        ->and($admin->mobile_verified_at)->not->toBeNull()
        ->and(DB::table('organization_memberships')->where('user_id', $admin->id)->exists())->toBeFalse()
        ->and(DB::table('model_has_roles')->where('model_id', $admin->id)->exists())->toBeFalse();
});

it('removes a platform persona\'s membership left by an older seed', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->seed(DemoUserSeeder::class);
    $organization = Organization::query()->where('slug', 'demo-training-center')->sole();
    $admin = User::findByMobile('01300000001');
    $organization->addMember($admin, SystemRole::Administrator);

    $this->seed(DemoUserSeeder::class);

    expect($admin->refresh()->activeMembershipIn($organization))->toBeNull()
        ->and(DB::table('model_has_roles')->where('model_id', $admin->id)->exists())->toBeFalse()
        ->and($admin->platform_role)->toBe(PlatformRole::Administrator);
});

it('asks the demo platform administrator to set up two-factor before the console opens', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->seed(DemoUserSeeder::class);

    $this->post(route('login.store'), ['mobile' => '01300000001', 'password' => 'demo-password-1'])
        ->assertRedirect('/platform');

    $this->get('/platform')->assertRedirect(route('security.edit'));
});

it('makes the training manager a member of a second organization, to show switching and isolation', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);

    $this->seed(DatabaseSeeder::class);

    $second = Organization::query()->where('slug', 'demo-skills-institute')->sole();
    $manager = User::findByMobile(config('demo.personas.training_manager.mobile'));

    expect(withinOrganization($second, fn () => $second->memberships()->pluck('user_id')->all()))->toBe([$manager->id])
        ->and(heldRoleNames($manager, $second))->toBe(['teacher'])
        ->and(heldRoleNames($manager, Organization::query()->where('slug', 'demo-training-center')->sole()))->toBe(['training_manager'])
        ->and($manager->current_organization_id)->not->toBe($second->id);

    $this->post(route('login.store'), ['mobile' => $manager->mobile, 'password' => 'demo-password-1']);

    $this->withoutVite()->get(route('dashboard', $second))->assertOk();
    $this->withoutVite()->get(route('dashboard', 'demo-training-center'))->assertOk();
});

it('is idempotent and resets the shared password', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->seed(DemoUserSeeder::class);

    User::findByMobile('01300000007')->forceFill(['password' => 'something-else', 'must_change_password' => true])->save();

    config(['demo.password' => 'demo-password-2']);
    $this->seed(DemoUserSeeder::class);

    expect(User::query()->count())->toBe(8)
        ->and(Organization::withTrashed()->count())->toBe(2)
        ->and(DB::table('organization_memberships')->count())->toBe(8)
        // No duplicate role grants either.
        ->and(DB::table('model_has_roles')->count())->toBe(8)
        ->and(Hash::check('demo-password-2', User::findByMobile('01300000007')->password))->toBeTrue()
        ->and(User::findByMobile('01300000007')->must_change_password)->toBeFalse();
});

it('lets a demo user sign in and reach the dashboard without a verification step', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->seed(DemoUserSeeder::class);

    $this->post(route('login.store'), ['mobile' => '01300000007', 'password' => 'demo-password-1'])
        ->assertRedirect();

    $this->assertAuthenticated();
    $this->withoutVite()->get(route('dashboard', ['organization' => 'demo-training-center']))->assertOk();
});

it('refuses to seed without a shared password', function () {
    config(['demo.enabled' => true, 'demo.password' => null]);

    expect(fn () => $this->seed(DemoUserSeeder::class))->toThrow(RuntimeException::class);
});

it('gives each demo organization two sample periods and resets them on a re-run', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);
    $this->seed(DemoUserSeeder::class);

    $home = Organization::query()->where('slug', 'demo-training-center')->sole();
    withinOrganization($home, fn () => AcademicPeriod::query()->where('name', '2027 Intake 1')->sole()->update(['ends_on' => '2027-07-01', 'grades_close_on' => '2027-07-31']));

    $this->seed(DemoUserSeeder::class);

    foreach (Organization::query()->get() as $organization) {
        expect(withinOrganization($organization, fn () => AcademicPeriod::query()->orderBy('starts_on')->get()
            ->map(fn (AcademicPeriod $period) => [$period->name, $period->starts_on->format('Y-m-d'), $period->ends_on->format('Y-m-d'), $period->grades_close_on->format('Y-m-d')])
            ->all()))->toBe([
                ['2027 Intake 1', '2027-01-01', '2027-06-30', '2027-07-15'],
                ['2027 Intake 2', '2027-07-01', '2027-12-31', '2028-01-15'],
            ]);
    }
});

it('gives the demo organization sample courses and a program, once however often it runs', function () {
    config(['demo.enabled' => true, 'demo.password' => 'demo-password-1']);

    $this->seed(DemoUserSeeder::class);
    $this->seed(DemoUserSeeder::class);

    $organization = Organization::query()->where('slug', config('demo.organization.slug'))->firstOrFail();

    $rows = fn (string $table) => DB::table($table)->where('organization_id', $organization->id);

    expect($rows('courses')->orderBy('code')->pluck('title', 'code')->all())
        ->toBe(['SAF-100' => 'Site Safety', 'WLD-101' => 'Welding Basics', 'WLD-201' => 'Advanced Welding'])
        ->and($rows('course_categories')->count())->toBe(2)
        ->and($rows('course_outcomes')->count())->toBe(7)
        ->and($rows('course_prerequisites')->count())->toBe(1)
        ->and($rows('programs')->pluck('code')->all())->toBe(['CW-1'])
        ->and($rows('program_courses')->orderBy('position')->pluck('required')->map(fn ($required) => (bool) $required)->all())->toBe([true, true, false])
        ->and($rows('program_outcomes')->count())->toBe(1)
        // Five modules and thirteen lessons across the three courses, once.
        ->and($rows('course_modules')->count())->toBe(5)
        ->and($rows('lessons')->count())->toBe(13)
        ->and($rows('lessons')->where('type', 'external_link')->value('url'))->toBe('https://example.com/welding-safety');

    // One lesson has formatted content to show: a heading, a list, a table
    // and a formula, with nothing for the accessibility check to report.
    $body = json_decode((string) $rows('lessons')->where('title', 'Workshop rules')->value('body'), true);
    $types = array_map(fn (array $entry): string => $entry['part']['type'], iterator_to_array(DocumentWalk::parts($body), false));

    // Text and reading lessons have a body, so their courses can be published.
    expect($rows('lessons')->whereNotNull('body')->count())->toBe(4)
        ->and($types)->toContain('heading', 'bulletList', 'table', 'tableHeader', 'formula', 'formulaBlock')
        ->and(RichText::clean($body))->toBe($body)
        ->and(RichText::check($body))->toBe([]);

    // Two courses are published as version 1 and one stays a draft; the
    // second seeding found nothing to publish (CRS-08, CRS-09).
    expect($rows('courses')->orderBy('code')->pluck('status', 'code')->all())
        ->toBe(['SAF-100' => 'published', 'WLD-101' => 'published', 'WLD-201' => 'draft'])
        ->and($rows('course_versions')->orderBy('course_id')->pluck('number')->all())->toBe([1, 1])
        ->and($rows('course_versions')->pluck('note')->unique()->all())->toBe(['First release'])
        ->and($rows('course_events')->count())->toBe(2)
        ->and($rows('course_version_lessons')->count())->toBe(9)
        ->and($rows('courses')->whereNotNull('latest_version_id')->count())->toBe(2);

    // Every demo lesson has its first saved state, and the second seeding,
    // which changed nothing, added none (CRS-15).
    expect($rows('lesson_revisions')->count())->toBe(13)
        ->and($rows('lesson_revisions')->pluck('number')->unique()->all())->toBe([1])
        ->and($rows('lessons')->pluck('lock_version')->unique()->all())->toBe([1]);

    // Two resources in the library, added once: a link, and a catalog
    // reference with two versions (RES-01, RES-05).
    expect($rows('resources')->orderBy('title')->pluck('kind', 'title')->all())->toBe([
        'Welding safety guide' => 'link', 'Welding: Principles and Practice' => 'reference',
    ])
        ->and($rows('resource_versions')->count())->toBe(3)
        ->and($rows('resource_versions')->orderBy('id')->pluck('identifier')->filter()->values()->all())->toBe(['LIB-WLD-0042', 'LIB-WLD-0057'])
        ->and($rows('resources')->where('kind', 'reference')->value('lock_version'))->toBe(2)
        ->and($rows('media_files')->where('purpose', 'resource')->count())->toBe(0)
        ->and(DB::table('resources')->where('organization_id', '!=', $organization->id)->count())->toBe(0);

    // The demo teacher owns the welding courses and can open them.
    $teacher = User::query()->where('name', 'Demo Teacher')->firstOrFail();

    expect($rows('courses')->where('owner_id', $teacher->id)->count())->toBe(2);

    $this->withoutVite()->actingAs($teacher)
        ->get(route('organization.courses.index', ['organization' => $organization->slug]))
        ->assertOk();
});
