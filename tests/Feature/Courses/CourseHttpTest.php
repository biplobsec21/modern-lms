<?php

declare(strict_types=1);

/*
 * The course pages and requests (CRS-01, CRS-02; openspec: courses).
 */

use App\Enums\AuditAction;
use App\Enums\SystemRole;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->withoutVite();

    [
        'organization' => $this->organization, 'manager' => $this->manager, 'teacher' => $this->teacher,
        'colleague' => $this->colleague, 'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();
});

function coursesUrl(Organization $organization, ?Course $course = null, string $page = 'show'): string
{
    return $course === null
        ? route('organization.courses.index', ['organization' => $organization])
        : route("organization.courses.{$page}", ['organization' => $organization, 'course' => $course]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function courseForm(array $overrides = []): array
{
    return [
        'title' => 'Welding Basics', 'code' => 'WLD-101', 'description' => null, 'level' => 'Level 1', 'language' => 'en',
        'duration_minutes' => 2400, 'category' => '', 'owner' => '', 'outcomes' => [], 'tags' => [], 'prerequisites' => [], 'instructors' => [],
        ...$overrides,
    ];
}

function storeCourse(User $as, Organization $organization, array $overrides = [])
{
    return test()->actingAs($as)
        ->from(route('organization.courses.create', ['organization' => $organization]))
        ->post(route('organization.courses.store', ['organization' => $organization]), courseForm($overrides));
}

function putCourse(User $as, Organization $organization, Course $course, array $overrides = [])
{
    return test()->actingAs($as)
        ->from(coursesUrl($organization, $course, 'edit'))
        // The form sends the change counter of the course as it loaded it.
        ->put(coursesUrl($organization, $course, 'update'), courseForm([
            'lock_version' => DB::table('courses')->where('id', $course->id)->value('lock_version'),
            ...$overrides,
        ]));
}

function storedCourse(Organization $organization, string $code): ?Course
{
    return withinOrganization($organization, fn () => Course::query()->where('code', $code)->first());
}

describe('the list', function () {
    beforeEach(function () {
        $this->category = CourseCategory::factory()->create(['organization_id' => $this->organization->id, 'name' => 'Construction']);
        $this->mine = createCourse($this->teacher, $this->organization, ['category' => $this->category->public_id, 'level' => 'Level 1']);
        $this->theirs = createCourse($this->colleague, $this->organization, ['title' => 'Barista Skills', 'code' => 'BAR-100', 'instructors' => [$this->assessor->public_id]]);
    });

    it('shows a teacher every course, a colleague\'s draft included', function () {
        $this->actingAs($this->teacher)
            ->get(coursesUrl($this->organization))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('courses/index')
                ->has('courses.data', 2)
                ->where('courses.data.0', [
                    'id' => $this->theirs->public_id, 'code' => 'BAR-100', 'title' => 'Barista Skills', 'level' => null,
                    'language' => 'English', 'category' => null, 'owner' => 'Colin Colleague', 'status' => 'Draft', 'statusValue' => 'draft', 'inReview' => false,
                ])
                ->where('courses.data.1.category', 'Construction')
                ->where('courses.meta.total', 2)
                ->where('filters', ['search' => '', 'category' => '', 'mine' => false, 'status' => ''])
                ->where('categories', [['id' => $this->category->public_id, 'name' => 'Construction']])
                ->where('can', ['create' => true, 'manageCategories' => false]));
    });

    it('searches by title and by code, and filters by category', function (array $query, array $codes) {
        $query = array_map(fn ($value) => $value === ':category' ? $this->category->public_id : $value, $query);

        $this->actingAs($this->manager)
            ->get(route('organization.courses.index', ['organization' => $this->organization, ...$query]))
            ->assertInertia(fn (Assert $page) => $page->where('courses.data', fn ($rows) => collect($rows)->pluck('code')->all() === $codes));
    })->with([
        'by title' => [['search' => 'barista'], ['BAR-100']],
        'by code' => [['search' => 'wld-1'], ['WLD-101']],
        'a wildcard is plain text' => [['search' => '%'], []],
        'by category' => [['category' => ':category'], ['WLD-101']],
    ]);

    it('filters to the courses a person owns or instructs', function (string $who, array $codes) {
        $this->actingAs($this->{$who})
            ->get(route('organization.courses.index', ['organization' => $this->organization, 'mine' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.mine', true)
                ->where('courses.data', fn ($rows) => collect($rows)->pluck('code')->all() === $codes));
    })->with([
        'the owner of one' => ['teacher', ['WLD-101']],
        'the instructor of one' => ['assessor', ['BAR-100']],
        'neither' => ['manager', []],
    ]);

    it('pages the list at 25', function () {
        Course::factory()->count(25)->create(['organization_id' => $this->organization->id, 'owner_id' => $this->teacher->id]);

        $this->actingAs($this->manager)
            ->get(coursesUrl($this->organization))
            ->assertInertia(fn (Assert $page) => $page->has('courses.data', 25)->where('courses.meta.total', 27)->where('courses.meta.last_page', 2));
    });

    it('refuses a learner on every course page', function () {
        foreach ([coursesUrl($this->organization), coursesUrl($this->organization, $this->mine), coursesUrl($this->organization, $this->mine, 'edit'), route('organization.courses.create', ['organization' => $this->organization])] as $url) {
            $this->actingAs($this->learner)->get($url)->assertForbidden();
        }

        $this->actingAs($this->learner)->get(route('dashboard', ['organization' => $this->organization]))
            ->assertInertia(fn (Assert $page) => $page->where('permissions', fn ($held) => ! collect($held)->contains('course:view')));
    });
});

describe('the course page', function () {
    it('shows the details, people, lists and what may be done', function () {
        $basics = createCourse($this->teacher, $this->organization, [
            'level' => 'Level 1', 'durationMinutes' => 2400, 'tags' => ['Safety'],
            'outcomes' => [['id' => null, 'statement' => 'Identify welding hazards']], 'instructors' => [$this->colleague->public_id],
        ]);
        $advanced = createCourse($this->teacher, $this->organization, ['title' => 'Advanced Welding', 'code' => 'WLD-201', 'prerequisites' => [$basics->public_id]]);

        $this->actingAs($this->colleague)
            ->get(coursesUrl($this->organization, $basics))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('courses/show')
                ->where('course.code', 'WLD-101')
                ->where('course.language', ['code' => 'en', 'label' => 'English'])
                ->where('course.durationMinutes', 2400)
                ->where('course.owner', ['id' => $this->teacher->public_id, 'name' => 'Tara Teacher'])
                ->where('course.instructors', [['id' => $this->colleague->public_id, 'name' => 'Colin Colleague']])
                ->where('course.tags', ['Safety'])
                ->where('course.outcomes.0.statement', 'Identify welding hazards')
                ->where('course.prerequisites', [])
                ->where('course.requiredBy', [['id' => $advanced->public_id, 'code' => 'WLD-201', 'title' => 'Advanced Welding']])
                ->where('course.programs', [])
                ->where('can', ['update' => true, 'delete' => false])
                ->has('course', 18)
                ->where('course.lockVersion', 1)
                ->where('course.lastChange', null));
    });

    it('says a course has no current owner once the owner has left, and refuses them', function () {
        $course = createCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);

        DB::table('organization_memberships')->whereIn('user_id', [$this->teacher->id, $this->colleague->id])->delete();

        $this->actingAs($this->manager)
            ->get(coursesUrl($this->organization, $course))
            ->assertInertia(fn (Assert $page) => $page->where('course.owner', null)->where('course.instructors', []));

        $this->actingAs($this->manager)
            ->get(coursesUrl($this->organization))
            ->assertInertia(fn (Assert $page) => $page->where('courses.data.0.owner', null));

        $this->actingAs($this->teacher)->get(coursesUrl($this->organization, $course))->assertNotFound();
    });
});

describe('creating', function () {
    it('offers only this organization\'s members, courses, categories and tags', function () {
        ['organization' => $other, 'teacher' => $outsider] = curriculumOrganization('Elsewhere Institute');
        createCourse($outsider, $other, ['code' => 'OUT-1', 'tags' => ['Foreign tag'], 'level' => 'Foreign level']);
        CourseCategory::factory()->create(['organization_id' => $other->id, 'name' => 'Foreign category']);
        createCourse($this->teacher, $this->organization, ['tags' => ['Safety'], 'level' => 'Level 1']);

        $this->actingAs($this->teacher)
            ->get(route('organization.courses.create', ['organization' => $this->organization]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('courses/create')
                ->where('options.tags', ['Safety'])
                ->where('options.levels', ['Level 1'])
                ->where('options.categories', [])
                ->where('options.courses', fn ($courses) => collect($courses)->pluck('code')->all() === ['WLD-101'])
                ->where('options.owners', fn ($people) => collect($people)->pluck('name')->all() === ['Colin Colleague', 'Mina Manager', 'Olivia Owner', 'Tara Teacher'])
                ->where('options.instructors', fn ($people) => collect($people)->pluck('name')->all() === ['Asif Assessor', 'Colin Colleague', 'Mina Manager', 'Olivia Owner', 'Tara Teacher'])
                ->where('options.defaultLanguage', 'en')
                ->has('options.languages', 8)
                ->where('can', ['assignOwner' => false, 'assignInstructors' => true])
                ->has('options', 8));
    });

    it('saves a teacher\'s course with the teacher as owner', function () {
        storeCourse($this->teacher, $this->organization, ['tags' => ['Safety'], 'outcomes' => [['id' => null, 'statement' => 'One']]])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Course created.']);

        $course = storedCourse($this->organization, 'WLD-101');

        expect($course?->owner_id)->toBe($this->teacher->id)
            ->and($course?->duration_minutes)->toBe(2400)
            ->and(auditEntries($this->organization, AuditAction::CourseCreated))->toHaveCount(1);
    });

    it('needs a title and a code, and a configured language', function (array $overrides, string $field) {
        storeCourse($this->teacher, $this->organization, $overrides)->assertSessionHasErrors($field);

        expect(withinOrganization($this->organization, fn () => Course::query()->count()))->toBe(0);
    })->with([
        'no title' => [['title' => ''], 'title'],
        'no code' => [['code' => ''], 'code'],
        'an unknown language' => [['language' => 'tlh'], 'language'],
    ]);

    it('puts a taken code and a circular or foreign prerequisite on their fields', function () {
        $basics = createCourse($this->teacher, $this->organization);
        ['organization' => $other, 'teacher' => $outsider] = curriculumOrganization('Elsewhere Institute');
        $foreign = createCourse($outsider, $other);

        storeCourse($this->teacher, $this->organization, ['title' => 'Again', 'code' => ' wld-101 '])->assertSessionHasErrors('code');
        storeCourse($this->teacher, $this->organization, ['code' => 'WLD-102', 'prerequisites' => [$foreign->public_id]])->assertSessionHasErrors('prerequisites.0');
        putCourse($this->teacher, $this->organization, $basics, ['prerequisites' => [$basics->public_id]])->assertSessionHasErrors('prerequisites');
        storeCourse($this->teacher, $this->organization, ['code' => 'WLD-103', 'instructors' => [$this->learner->public_id]])->assertSessionHasErrors('instructors');

        expect(withinOrganization($this->organization, fn () => Course::query()->count()))->toBe(1);
    });

    it('refuses a teacher who names another owner, and lets a manager do it', function () {
        storeCourse($this->teacher, $this->organization, ['owner' => $this->colleague->public_id])->assertForbidden();

        expect(storedCourse($this->organization, 'WLD-101'))->toBeNull();

        storeCourse($this->manager, $this->organization, ['owner' => $this->teacher->public_id])->assertSessionHasNoErrors();

        expect(storedCourse($this->organization, 'WLD-101')?->owner_id)->toBe($this->teacher->id);
    });

    it('lets a teacher name themselves', function () {
        storeCourse($this->teacher, $this->organization, ['owner' => $this->teacher->public_id])->assertSessionHasNoErrors();

        expect(storedCourse($this->organization, 'WLD-101')?->owner_id)->toBe($this->teacher->id);
    });

    it('refuses an assessor', function () {
        $this->actingAs($this->assessor)->get(route('organization.courses.create', ['organization' => $this->organization]))->assertForbidden();

        storeCourse($this->assessor, $this->organization)->assertForbidden();

        expect(storedCourse($this->organization, 'WLD-101'))->toBeNull();
    });
});

describe('editing', function () {
    beforeEach(function () {
        // The teacher owns it; the colleague instructs it.
        $this->course = createCourse($this->teacher, $this->organization, ['level' => 'Level 1', 'instructors' => [$this->colleague->public_id]]);
        $this->instructors = ['instructors' => [$this->colleague->public_id]];
    });

    it('opens the form with what the person may assign', function (string $who, array $can) {
        $this->actingAs($this->{$who})
            ->get(coursesUrl($this->organization, $this->course, 'edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('courses/edit')
                ->where('course.id', $this->course->public_id)
                ->where('options.courses', [])
                ->where('can', $can));
    })->with([
        'the owner' => ['teacher', ['assignOwner' => false, 'assignInstructors' => true, 'delete' => true]],
        'an instructor' => ['colleague', ['assignOwner' => false, 'assignInstructors' => false, 'delete' => false]],
        'a manager' => ['manager', ['assignOwner' => true, 'assignInstructors' => true, 'delete' => true]],
    ]);

    it('lets an instructor change the details', function () {
        putCourse($this->colleague, $this->organization, $this->course, [...$this->instructors, 'description' => 'Rewritten by the instructor.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(coursesUrl($this->organization, $this->course))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Course updated.']);

        expect(storedCourse($this->organization, 'WLD-101')?->description)->toBe('Rewritten by the instructor.')
            ->and(courseLists($this->organization, $this->course)['instructors'])->toBe(['Colin Colleague']);
    });

    it('refuses a teacher who neither owns nor instructs the course', function () {
        $stranger = organizationUser($this->organization, SystemRole::Teacher);

        $this->actingAs($stranger)->get(coursesUrl($this->organization, $this->course, 'edit'))->assertForbidden();

        putCourse($stranger, $this->organization, $this->course, [...$this->instructors, 'title' => 'Taken over'])->assertForbidden();

        expect(storedCourse($this->organization, 'WLD-101')?->title)->toBe('Welding Basics');
    });

    it('refuses an instructor who sends a different set of instructors', function () {
        putCourse($this->colleague, $this->organization, $this->course, ['instructors' => [$this->colleague->public_id, $this->assessor->public_id]])->assertForbidden();
        putCourse($this->colleague, $this->organization, $this->course, ['instructors' => []])->assertForbidden();

        expect(courseLists($this->organization, $this->course)['instructors'])->toBe(['Colin Colleague']);
    });

    it('lets the owner change the instructors but not hand the course over', function () {
        putCourse($this->teacher, $this->organization, $this->course, ['instructors' => [$this->assessor->public_id]])->assertSessionHasNoErrors();

        expect(courseLists($this->organization, $this->course)['instructors'])->toBe(['Asif Assessor']);

        putCourse($this->teacher, $this->organization, $this->course, ['instructors' => [$this->assessor->public_id], 'owner' => $this->colleague->public_id])->assertForbidden();

        expect(storedCourse($this->organization, 'WLD-101')?->owner_id)->toBe($this->teacher->id);
    });

    it('lets a manager change the owner', function () {
        putCourse($this->manager, $this->organization, $this->course, [...$this->instructors, 'owner' => $this->colleague->public_id])->assertSessionHasNoErrors();

        expect(storedCourse($this->organization, 'WLD-101')?->owner_id)->toBe($this->colleague->id);
    });

    it('keeps the owner when the form sends the same one or none', function (bool $send) {
        putCourse($this->teacher, $this->organization, $this->course, [...$this->instructors, 'owner' => $send ? $this->teacher->public_id : ''])->assertSessionHasNoErrors();

        expect(storedCourse($this->organization, 'WLD-101')?->owner_id)->toBe($this->teacher->id);
    })->with([true, false]);
});

describe('deleting', function () {
    it('lets the owner delete a draft, and sends them back to the list', function () {
        $course = createCourse($this->teacher, $this->organization);

        $this->actingAs($this->teacher)->delete(coursesUrl($this->organization, $course, 'destroy'))
            ->assertRedirect(coursesUrl($this->organization))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Course deleted.']);

        expect(storedCourse($this->organization, 'WLD-101'))->toBeNull();
    });

    it('sends a refused deletion back with its message', function () {
        $basics = createCourse($this->teacher, $this->organization);
        createCourse($this->teacher, $this->organization, ['code' => 'WLD-201', 'prerequisites' => [$basics->public_id]]);

        $this->actingAs($this->teacher)->from(coursesUrl($this->organization, $basics))
            ->delete(coursesUrl($this->organization, $basics, 'destroy'))
            ->assertRedirect(coursesUrl($this->organization, $basics))
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Another course requires this course: WLD-201. Remove that prerequisite first.']);

        expect(storedCourse($this->organization, 'WLD-101'))->not->toBeNull();
    });

    it('refuses an instructor and an assessor', function (string $who) {
        $course = createCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id, $this->assessor->public_id]]);

        $this->actingAs($this->{$who})->delete(coursesUrl($this->organization, $course, 'destroy'))->assertForbidden();

        expect(storedCourse($this->organization, 'WLD-101'))->not->toBeNull();
    })->with(['colleague', 'assessor']);
});

it('answers not found for another organization\'s course, and to an outsider', function () {
    $course = createCourse($this->teacher, $this->organization);
    ['organization' => $other, 'manager' => $otherManager] = curriculumOrganization('Elsewhere Institute');

    // Another organization's course under one's own address.
    $this->actingAs($otherManager)->get(coursesUrl($other, $course))->assertNotFound();
    putCourse($otherManager, $other, $course, ['title' => 'Taken over'])->assertNotFound();
    $this->actingAs($otherManager)->delete(coursesUrl($other, $course, 'destroy'))->assertNotFound();

    // The draft's own address, as someone who is not a member.
    $this->actingAs($otherManager)->get(coursesUrl($this->organization, $course))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(coursesUrl($this->organization, $course))->assertNotFound();

    expect(storedCourse($this->organization, 'WLD-101')?->title)->toBe('Welding Basics');
});
