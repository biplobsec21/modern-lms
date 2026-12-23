<?php

namespace Database\Seeders;

use App\Actions\CourseLifecycle\PublishCourse;
use App\Actions\Resources\AddResource;
use App\Actions\Resources\ResourceData;
use App\Actions\Resources\ResourceVersionData;
use App\Actions\Resources\SupersedeResource;
use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNotReady;
use App\Domain\Courses\NothingToPublish;
use App\Domain\Identity\MobileNumber;
use App\Domain\RichText\DocumentText;
use App\Enums\LessonType;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Enums\PlatformRole;
use App\Enums\ProgramSequencing;
use App\Enums\ResourceKind;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseModule;
use App\Models\CourseOutcome;
use App\Models\CoursePrerequisite;
use App\Models\Lesson;
use App\Models\LibraryResource;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Program;
use App\Models\ProgramCourse;
use App\Models\ProgramOutcome;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\MemberRoles;
use App\Support\Courses\LessonImages;
use App\Support\Courses\LessonRevisions;
use App\Support\Demo\DemoMode;
use App\Support\Editing\EditLock;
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

    /** The demo courses published as version 1; the others stay drafts. */
    private const array PUBLISHED = ['SAF-100', 'WLD-101'];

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
                $this->resources($home, $users['teacher']);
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

            $this->outline($organization, $record, $course['outline']);

            $courses[$code] = $record->id;
        }

        $this->publish($organization, $manager);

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
    private function outline(Organization $organization, Course $course, array $outline): void
    {
        $scope = ['organization_id' => $course->organization_id, 'course_id' => $course->id];

        // Lessons and modules the demo does not name are removed; the ones
        // it names are kept and reset, so they stay the same rows and a
        // published version still matches them after a second seeding.
        $titles = array_merge(...array_values(array_map(fn (array $lessons): array => array_column($lessons, 0), $outline)));
        $extra = Lesson::query()->where('course_id', $course->id)->whereNotIn('title', $titles)->get();
        LessonImages::release($extra);
        $extra->each->delete();

        CourseModule::query()->where('course_id', $course->id)->whereNotIn('title', array_keys($outline))->get()
            ->each(function (CourseModule $module): void {
                $lessons = Lesson::query()->where('course_module_id', $module->id)->get();
                LessonImages::release($lessons);
                $lessons->each->delete();
                $module->delete();
            });

        $position = 0;

        foreach ($outline as $title => $lessons) {
            $module = CourseModule::query()->updateOrCreate([...$scope, 'title' => $title], ['position' => ++$position, 'summary' => null]);

            foreach ($lessons as $index => [$lessonTitle, $type, $minutes]) {
                $lesson = Lesson::query()->updateOrCreate([...$scope, 'title' => $lessonTitle], [
                    'course_module_id' => $module->id,
                    'position' => $index + 1,
                    'type' => $type,
                    'estimated_minutes' => $minutes,
                    'objectives' => null,
                    'instructor_guidance' => null,
                    'url' => $type === LessonType::ExternalLink ? 'https://example.com/welding-safety' : null,
                    'body' => self::body($lessonTitle),
                ]);

                // A demo lesson has a first saved state like any other, and
                // a reset of edited demo content is one more (CRS-15).
                if ($lesson->wasRecentlyCreated) {
                    LessonRevisions::record($organization, $lesson, null);
                } elseif ($lesson->wasChanged(['title', 'type', 'estimated_minutes', 'objectives', 'instructor_guidance', 'url', 'body'])) {
                    EditLock::bump($lesson);
                    LessonRevisions::record($organization, $lesson, null);
                }
            }
        }
    }

    /**
     * What the demo lessons say. Text and reading lessons need a body for
     * their course to be published (CRS-08).
     *
     * @return array<string, mixed>|null
     */
    private static function body(string $lesson): ?array
    {
        return match ($lesson) {
            'Workshop rules' => RichText::clean(self::workshopRules()),
            'Hazards around you' => DocumentText::fromPlainText("A working site changes every day, and so do its hazards.\nLook up, look down and look around before you start: loads overhead, openings underfoot, vehicles and people moving near you."),
            'Know your machine' => DocumentText::fromPlainText("Read the maker's manual for your welding machine before the first session.\nFind the power switch, the current control, the earth clamp and the electrode holder, and learn what each warning light means."),
            'Weld symbols' => DocumentText::fromPlainText("A weld symbol on a drawing tells you the type of weld, its size and which side of the joint it goes on.\nRead the reference line first, then the arrow side and the other side."),
            default => null,
        };
    }

    /**
     * Two resources in the demo library (RES-01), added as the demo
     * teacher: a link, and a catalog reference that was superseded once. One
     * that is already there, by its title, is left as it is, so seeding
     * again adds nothing.
     *
     * There is no file among them: storing a file needs its organization
     * selected, which only a request or a job may do. They carry no tags
     * either: this seeder works across organizations, where a tag lookup is
     * not scoped.
     */
    private function resources(Organization $organization, User $teacher): void
    {
        $missing = fn (string $title): bool => ! LibraryResource::query()->where('organization_id', $organization->id)->where('title', $title)->exists();

        if ($missing('Welding safety guide')) {
            app(AddResource::class)->handle($teacher, $organization, ResourceKind::Link, new ResourceData(
                title: 'Welding safety guide',
                author: 'Example Safety Council',
                description: 'An outside guide to the hazards of arc welding.',
                language: 'en',
                url: 'https://example.com/welding-safety',
            ));
        }

        if ($missing('Welding: Principles and Practice')) {
            $reference = app(AddResource::class)->handle($teacher, $organization, ResourceKind::Reference, new ResourceData(
                title: 'Welding: Principles and Practice',
                author: 'A. Sample',
                description: 'The course textbook. Copies are in the workshop library.',
                language: 'en',
                rightsNote: 'A printed book. Do not copy chapters for learners.',
                label: '4th edition',
                identifier: 'LIB-WLD-0042',
            ));

            app(SupersedeResource::class)->handle($teacher, $organization, $reference, new ResourceVersionData(
                note: 'The library replaced its copies with the new edition.',
                label: '5th edition',
                identifier: 'LIB-WLD-0057',
            ));
        }
    }

    /**
     * Publish the demo courses that learners would see, as the demo
     * training manager (CRS-08, CRS-09). A course that is already published
     * and unchanged, or that someone has moved elsewhere in its life, is
     * left as it is.
     */
    private function publish(Organization $organization, User $manager): void
    {
        foreach (self::PUBLISHED as $code) {
            $course = Course::query()->where('organization_id', $organization->id)->where('code', $code)->first();

            if ($course === null) {
                continue;
            }

            try {
                app(PublishCourse::class)->handle($manager, $organization, $course, 'First release');
            } catch (NothingToPublish|CourseMoveNotAllowed|CourseNotReady) {
                // Already as the demo wants it, or no longer the demo's to change.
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
