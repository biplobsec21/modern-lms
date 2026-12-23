<?php

namespace Database\Seeders;

use App\Domain\Identity\MobileNumber;
use App\Enums\LessonType;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Enums\PlatformRole;
use App\Enums\ProgramSequencing;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseModule;
use App\Models\CourseOutcome;
use App\Models\CoursePrerequisite;
use App\Models\Lesson;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Program;
use App\Models\ProgramCourse;
use App\Models\ProgramOutcome;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\MemberRoles;
use App\Support\Courses\LessonImages;
use App\Support\Demo\DemoMode;
use App\Support\RichText\RichText;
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

    /**
     * Sample courses of the demo organization, by code.
     *
     * @var array<string, array{title: string, description: string, level: string, hours: int, category: string, owner: string, outcomes: list<string>, outline: array<string, list<array{0: string, 1: LessonType, 2: int|null}>>}>
     */
    private const array COURSES = [
        'SAF-100' => [
            'title' => 'Site Safety', 'description' => 'Hazards, protective equipment and safe conduct on a working site.',
            'level' => 'Level 1', 'hours' => 12, 'category' => 'Workplace skills', 'owner' => 'training_manager',
            'outcomes' => ['Identify common site hazards', 'Choose and wear protective equipment'],
            'outline' => [
                'On site' => [['Hazards around you', LessonType::Text, 30], ['Protective equipment', LessonType::Video, 20], ['Safety check', LessonType::Quiz, 15]],
            ],
        ],
        'WLD-101' => [
            'title' => 'Welding Basics', 'description' => 'Safe arc welding for beginners: equipment, set-up and flat-position welds.',
            'level' => 'Level 1', 'hours' => 40, 'category' => 'Construction trades', 'owner' => 'teacher',
            'outcomes' => ['Set up arc welding equipment', 'Strike and hold an arc', 'Produce a flat-position fillet weld'],
            'outline' => [
                'Getting started' => [['Workshop rules', LessonType::Text, 20], ['Welding safety guide', LessonType::ExternalLink, 15], ['Know your machine', LessonType::Reading, 40]],
                'First welds' => [['Striking an arc', LessonType::Video, 25], ['Bench practice', LessonType::Practical, 180], ['Fillet weld assignment', LessonType::Assignment, null]],
            ],
        ],
        'WLD-201' => [
            'title' => 'Advanced Welding', 'description' => 'Vertical and overhead welds, and reading weld symbols.',
            'level' => 'Level 2', 'hours' => 60, 'category' => 'Construction trades', 'owner' => 'teacher',
            'outcomes' => ['Produce vertical and overhead welds', 'Read weld symbols on a drawing'],
            'outline' => [
                'Positional welding' => [['Vertical welds', LessonType::Video, 30], ['Overhead welds', LessonType::Practical, 240]],
                'Drawings' => [['Weld symbols', LessonType::Reading, 45], ['Review session', LessonType::LiveSession, 60]],
            ],
        ],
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

            $users = [];

            foreach ($personas as $key => $persona) {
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

                $users[$key] = $user;
            }

            if (isset($users['teacher'], $users['training_manager'])) {
                $this->curriculum($home, $users['teacher'], $users['training_manager']);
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
     * A few courses and one program in the demo organization (CRS-01 to
     * CRS-03), so the curriculum pages have something to show. Re-running
     * resets them. Demo data only, so no audit entry is written.
     */
    private function curriculum(Organization $organization, User $teacher, User $manager): void
    {
        $scope = ['organization_id' => $organization->id];

        $categories = [];

        foreach (['Construction trades', 'Workplace skills'] as $name) {
            $categories[$name] = CourseCategory::query()->updateOrCreate([...$scope, 'name' => $name])->id;
        }

        $courses = [];

        foreach (self::COURSES as $code => $course) {
            $record = Course::query()->updateOrCreate([...$scope, 'code' => $code], [
                'title' => $course['title'],
                'description' => $course['description'],
                'level' => $course['level'],
                'language' => 'en',
                'duration_minutes' => $course['hours'] * 60,
                'course_category_id' => $categories[$course['category']],
                'owner_id' => $course['owner'] === 'teacher' ? $teacher->id : $manager->id,
            ]);

            CourseOutcome::query()->where('course_id', $record->id)->get()->each->delete();

            foreach ($course['outcomes'] as $index => $statement) {
                CourseOutcome::query()->create([...$scope, 'course_id' => $record->id, 'position' => $index + 1, 'statement' => $statement]);
            }

            $this->outline($record, $course['outline']);

            $courses[$code] = $record->id;
        }

        CoursePrerequisite::query()->updateOrCreate([...$scope, 'course_id' => $courses['WLD-201'], 'prerequisite_id' => $courses['WLD-101']]);

        $program = Program::query()->updateOrCreate([...$scope, 'code' => 'CW-1'], [
            'title' => 'Certificate in Welding',
            'description' => 'Site safety and arc welding, from first strike to positional welds.',
            'sequencing' => ProgramSequencing::InOrder,
            'electives_required' => 0,
            'owner_id' => $manager->id,
        ]);

        ProgramOutcome::query()->where('program_id', $program->id)->get()->each->delete();
        ProgramOutcome::query()->create([...$scope, 'program_id' => $program->id, 'position' => 1, 'statement' => 'Produce sound welds safely on a working site.']);

        foreach (['SAF-100' => true, 'WLD-101' => true, 'WLD-201' => false] as $code => $required) {
            ProgramCourse::query()->updateOrCreate(
                [...$scope, 'program_id' => $program->id, 'course_id' => $courses[$code]],
                ['position' => array_search($code, ['SAF-100', 'WLD-101', 'WLD-201'], true) + 1, 'required' => $required],
            );
        }
    }

    /**
     * Give a demo course its modules and lessons (CRS-04), replacing what a
     * previous run left.
     *
     * @param  array<string, list<array{0: string, 1: LessonType, 2: int|null}>>  $outline  module title => lessons
     */
    private function outline(Course $course, array $outline): void
    {
        $scope = ['organization_id' => $course->organization_id, 'course_id' => $course->id];

        $existing = Lesson::query()->where('course_id', $course->id)->get();
        LessonImages::release($existing);
        $existing->each->delete();
        CourseModule::query()->where('course_id', $course->id)->get()->each->delete();

        $position = 0;

        foreach ($outline as $title => $lessons) {
            $module = CourseModule::query()->create([...$scope, 'position' => ++$position, 'title' => $title]);

            foreach ($lessons as $index => [$lessonTitle, $type, $minutes]) {
                Lesson::query()->create([
                    ...$scope,
                    'course_module_id' => $module->id,
                    'position' => $index + 1,
                    'title' => $lessonTitle,
                    'type' => $type,
                    'estimated_minutes' => $minutes,
                    'url' => $type === LessonType::ExternalLink ? 'https://example.com/welding-safety' : null,
                    'body' => $lessonTitle === 'Workshop rules' ? RichText::clean(self::workshopRules()) : null,
                ]);
            }
        }
    }

    /**
     * One demo lesson with formatted content, so the lesson page has a
     * heading, a list, a table and a formula to show (CRS-06, CRS-21).
     *
     * @return array<string, mixed>
     */
    private static function workshopRules(): array
    {
        $text = fn (string $text, array $marks = []): array => ['type' => 'text', 'text' => $text, ...($marks === [] ? [] : ['marks' => $marks])];
        $paragraph = fn (array ...$inline): array => ['type' => 'paragraph', 'content' => array_values($inline)];
        $heading = fn (int $level, string $title): array => ['type' => 'heading', 'attrs' => ['level' => $level], 'content' => [$text($title)]];
        $row = fn (string $type, string ...$cells): array => ['type' => 'tableRow', 'content' => array_map(
            fn (string $cell): array => ['type' => $type, 'content' => [$paragraph($text($cell))]],
            array_values($cells),
        )];

        return ['type' => 'doc', 'content' => [
            $paragraph($text('Read these rules before you enter the workshop. '), $text('They apply to everyone, every day.', [['type' => 'bold']])),
            $heading(2, 'Before you start'),
            ['type' => 'bulletList', 'content' => array_map(
                fn (string $item): array => ['type' => 'listItem', 'content' => [$paragraph($text($item))]],
                ['Wear your helmet, gloves and safety boots.', 'Tie back long hair and remove loose jewellery.', 'Check that your work area is dry and clear.'],
            )],
            $heading(2, 'Protective lens shades'),
            $paragraph($text('Choose the lens shade for the welding current you use.')),
            ['type' => 'table', 'content' => [
                $row('tableHeader', 'Current', 'Shade'),
                $row('tableCell', 'Below 60 A', '9'),
                $row('tableCell', '60 A to 160 A', '10'),
                $row('tableCell', '160 A to 250 A', '12'),
            ]],
            $heading(2, 'Heat input'),
            $paragraph($text('The heat put into a weld depends on voltage '), ['type' => 'formula', 'attrs' => ['latex' => 'V']], $text(', current '), ['type' => 'formula', 'attrs' => ['latex' => 'I']], $text(' and travel speed '), ['type' => 'formula', 'attrs' => ['latex' => 'S']], $text(':')),
            ['type' => 'formulaBlock', 'attrs' => ['latex' => 'Q = \\frac{V \\times I \\times 60}{S \\times 1000}']],
            $paragraph($text('More on this in the '), $text('welding safety guide', [['type' => 'link', 'attrs' => ['href' => 'https://example.com/welding-safety']]]), $text('.')),
        ]];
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
