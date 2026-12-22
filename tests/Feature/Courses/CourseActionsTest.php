<?php

declare(strict_types=1);

/*
 * Creating and editing courses (CRS-01, CRS-02; openspec: courses, "Course
 * record" to "Owner and instructors"; audit-log, "Curriculum changes are
 * audited").
 */

use App\Domain\Courses\CircularPrerequisites;
use App\Domain\Courses\CourseCodeTaken;
use App\Domain\Courses\CourseLimitExceeded;
use App\Domain\Courses\IneligibleCourseOwner;
use App\Domain\Courses\IneligibleInstructor;
use App\Domain\Courses\InvalidCourseReference;
use App\Domain\Courses\UnknownCourseLanguage;
use App\Enums\AuditAction;
use App\Enums\CourseStatus;
use App\Enums\MembershipStatus;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseOutcome;
use App\Models\Tag;
use App\Support\Audit\AuditKeyMissing;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    [
        'organization' => $this->organization, 'manager' => $this->manager, 'teacher' => $this->teacher,
        'colleague' => $this->colleague, 'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();
    ['organization' => $this->other, 'teacher' => $this->outsider] = curriculumOrganization('Elsewhere Institute');
});

describe('creating', function () {
    it('saves a draft with its details and the creator as owner', function () {
        $course = createCourse($this->teacher, $this->organization, [
            'title' => '  Welding   Basics ', 'code' => ' WLD-101 ', 'level' => 'Level 1', 'language' => 'en', 'durationMinutes' => 2400,
            'description' => 'Safe arc welding for beginners.',
        ]);

        expect($course->only(['title', 'code', 'level', 'language', 'duration_minutes', 'description']))->toBe([
            'title' => 'Welding Basics', 'code' => 'WLD-101', 'level' => 'Level 1', 'language' => 'en', 'duration_minutes' => 2400,
            'description' => 'Safe arc welding for beginners.',
        ])
            ->and($course->status)->toBe(CourseStatus::Draft)
            ->and($course->owner_id)->toBe($this->teacher->id)
            ->and($course->organization_id)->toBe($this->organization->id);
    });

    it('refuses a code the organization already uses, ignoring case and spaces', function () {
        createCourse($this->teacher, $this->organization);

        expect(fn () => createCourse($this->colleague, $this->organization, ['title' => 'Another', 'code' => ' wld-101 ']))
            ->toThrow(CourseCodeTaken::class);

        expect(withinOrganization($this->organization, fn () => Course::query()->count()))->toBe(1);
    });

    it('accepts the same code in another organization', function () {
        createCourse($this->teacher, $this->organization);

        expect(createCourse($this->outsider, $this->other)->code)->toBe('WLD-101');
    });

    it('refuses a language the platform is not configured with', function () {
        expect(fn () => createCourse($this->teacher, $this->organization, ['language' => 'tlh']))
            ->toThrow(UnknownCourseLanguage::class);
    });

    it('lets a named eligible member own the course, and refuses anyone else', function (string $who, bool $allowed) {
        $named = $this->{$who};

        if (! $allowed) {
            expect(fn () => createCourse($this->manager, $this->organization, ['owner' => $named->public_id]))
                ->toThrow(IneligibleCourseOwner::class);

            return;
        }

        expect(createCourse($this->manager, $this->organization, ['owner' => $named->public_id])->owner_id)->toBe($named->id);
    })->with([
        'a teacher' => ['teacher', true],
        'an assessor, who cannot author' => ['assessor', false],
        'a learner' => ['learner', false],
        'a teacher of another organization' => ['outsider', false],
    ]);

    it('refuses an owner whose membership is suspended', function () {
        DB::table('organization_memberships')->where('user_id', $this->teacher->id)->update(['status' => MembershipStatus::Suspended->value]);

        expect(fn () => createCourse($this->manager, $this->organization, ['owner' => $this->teacher->public_id]))
            ->toThrow(IneligibleCourseOwner::class);
    });

    it('records one entry with the values set', function () {
        $course = createCourse($this->teacher, $this->organization, ['level' => 'Level 1', 'tags' => ['Safety'], 'description' => 'Long text.']);

        $entry = auditEntries($this->organization, AuditAction::CourseCreated)->sole();

        expect($entry->actor_id)->toBe($this->teacher->id)
            ->and($entry->subject_public_id)->toBe($course->public_id)
            ->and($entry->subject_label)->toBe('WLD-101 Welding Basics')
            ->and($entry->changes['course_code'])->toBe(['from' => null, 'to' => 'WLD-101'])
            ->and($entry->changes['owner'])->toBe(['from' => null, 'to' => 'Tara Teacher'])
            ->and($entry->changes['tags'])->toBe(['added' => ['Safety']])
            ->and($entry->changes['description'])->toBe('changed')
            // Nothing was entered for these, so nothing is recorded.
            ->and($entry->changes)->not->toHaveKeys(['outcomes', 'prerequisites', 'instructors', 'category']);
    });

    it('leaves no course and no entry when the entry cannot be written', function () {
        config(['audit.keys' => []]);

        expect(fn () => createCourse($this->teacher, $this->organization, ['tags' => ['Safety'], 'outcomes' => [['id' => null, 'statement' => 'One']]]))
            ->toThrow(AuditKeyMissing::class);

        expect(withinOrganization($this->organization, fn () => [Course::query()->count(), Tag::query()->count(), CourseOutcome::query()->count()]))
            ->toBe([0, 0, 0]);
    });
});

describe('outcomes', function () {
    it('saves outcomes in order', function () {
        $course = createCourse($this->teacher, $this->organization, ['outcomes' => [
            ['id' => null, 'statement' => 'Identify welding hazards'],
            ['id' => null, 'statement' => 'Strike and hold an arc'],
        ]]);

        expect(courseLists($this->organization, $course)['outcomes'])->toBe(['Identify welding hazards', 'Strike and hold an arc']);
    });

    it('keeps an outcome\'s identity when it is reworded or moved, and removes the ones left out', function () {
        $course = createCourse($this->teacher, $this->organization, ['outcomes' => [
            ['id' => null, 'statement' => 'First'], ['id' => null, 'statement' => 'Second'], ['id' => null, 'statement' => 'Third'],
        ]]);
        [$first, $second, $third] = withinOrganization($this->organization, fn () => $course->outcomes()->get()->all());

        updateCourse($this->teacher, $this->organization, $course, ['outcomes' => [
            ['id' => $third->public_id, 'statement' => 'Third'],
            ['id' => $first->public_id, 'statement' => 'First, reworded'],
            ['id' => null, 'statement' => 'Brand new'],
        ]]);

        $stored = withinOrganization($this->organization, fn () => $course->outcomes()->get());

        expect($stored->pluck('statement')->all())->toBe(['Third', 'First, reworded', 'Brand new'])
            ->and($stored[0]->id)->toBe($third->id)
            ->and($stored[1]->id)->toBe($first->id)
            ->and($stored->pluck('id'))->not->toContain($second->id);
    });

    it('refuses an outcome that belongs to another course', function () {
        $one = createCourse($this->teacher, $this->organization, ['outcomes' => [['id' => null, 'statement' => 'Mine']]]);
        $two = createCourse($this->teacher, $this->organization, ['code' => 'WLD-102']);
        $foreign = withinOrganization($this->organization, fn () => $one->outcomes()->firstOrFail());

        expect(fn () => updateCourse($this->teacher, $this->organization, $two, ['code' => 'WLD-102', 'outcomes' => [['id' => $foreign->public_id, 'statement' => 'Taken']]]))
            ->toThrow(InvalidCourseReference::class);
    });
});

describe('category and tags', function () {
    it('puts a course in a category of its organization only', function () {
        $category = CourseCategory::factory()->create(['organization_id' => $this->organization->id, 'name' => 'Construction']);
        $foreign = CourseCategory::factory()->create(['organization_id' => $this->other->id]);

        expect(createCourse($this->teacher, $this->organization, ['category' => $category->public_id])->course_category_id)->toBe($category->id);

        expect(fn () => createCourse($this->teacher, $this->organization, ['code' => 'WLD-102', 'category' => $foreign->public_id]))
            ->toThrow(InvalidCourseReference::class);
    });

    it('shares an existing tag ignoring case and creates new ones', function () {
        $first = createCourse($this->teacher, $this->organization, ['tags' => ['Safety']]);
        $second = createCourse($this->teacher, $this->organization, ['code' => 'WLD-102', 'tags' => [' safety ', 'Workshop', 'workshop']]);

        expect(courseLists($this->organization, $second)['tags'])->toBe(['Safety', 'Workshop'])
            ->and(courseLists($this->organization, $first)['tags'])->toBe(['Safety'])
            ->and(withinOrganization($this->organization, fn () => Tag::query()->count()))->toBe(2);
    });

    it('keeps tags apart between organizations', function () {
        createCourse($this->teacher, $this->organization, ['tags' => ['Safety']]);
        createCourse($this->outsider, $this->other, ['tags' => ['Safety']]);

        expect(withinOrganization($this->organization, fn () => Tag::query()->count()))->toBe(1)
            ->and(withinOrganization($this->other, fn () => Tag::query()->count()))->toBe(1);
    });
});

describe('prerequisites', function () {
    beforeEach(function () {
        $this->basics = createCourse($this->teacher, $this->organization);
        $this->advanced = createCourse($this->teacher, $this->organization, ['title' => 'Advanced Welding', 'code' => 'WLD-201', 'prerequisites' => [$this->basics->public_id]]);
    });

    it('lists a prerequisite', function () {
        expect(courseLists($this->organization, $this->advanced)['prerequisites'])->toBe(['WLD-101']);
    });

    it('refuses a loop, directly or through other courses', function () {
        $expert = createCourse($this->teacher, $this->organization, ['title' => 'Expert Welding', 'code' => 'WLD-301', 'prerequisites' => [$this->advanced->public_id]]);

        expect(fn () => updateCourse($this->teacher, $this->organization, $this->basics, ['prerequisites' => [$this->advanced->public_id]]))
            ->toThrow(CircularPrerequisites::class);
        expect(fn () => updateCourse($this->teacher, $this->organization, $this->basics, ['prerequisites' => [$expert->public_id]]))
            ->toThrow(CircularPrerequisites::class);
        expect(fn () => updateCourse($this->teacher, $this->organization, $this->basics, ['prerequisites' => [$this->basics->public_id]]))
            ->toThrow(CircularPrerequisites::class);

        expect(courseLists($this->organization, $this->basics)['prerequisites'])->toBe([]);
    });

    it('refuses a course of another organization', function () {
        $foreign = createCourse($this->outsider, $this->other);

        expect(fn () => updateCourse($this->teacher, $this->organization, $this->advanced, ['title' => 'Advanced Welding', 'code' => 'WLD-201', 'prerequisites' => [$foreign->public_id]]))
            ->toThrow(InvalidCourseReference::class);

        expect(courseLists($this->organization, $this->advanced)['prerequisites'])->toBe(['WLD-101']);
    });
});

describe('instructors', function () {
    it('names active members who can view courses', function () {
        $course = createCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id, $this->assessor->public_id]]);

        expect(courseLists($this->organization, $course)['instructors'])->toBe(['Asif Assessor', 'Colin Colleague']);
    });

    it('refuses a learner and a member of another organization', function (string $who) {
        expect(fn () => createCourse($this->teacher, $this->organization, ['instructors' => [$this->{$who}->public_id]]))
            ->toThrow(IneligibleInstructor::class);
    })->with(['learner', 'outsider']);
});

describe('editing', function () {
    it('records the level, the instructor added and that the description changed, without its text', function () {
        $course = createCourse($this->teacher, $this->organization, ['level' => 'Level 1', 'description' => 'Old text.']);

        updateCourse($this->teacher, $this->organization, $course, ['level' => 'Level 2', 'description' => 'New secret text.', 'instructors' => [$this->colleague->public_id]]);

        $entry = auditEntries($this->organization, AuditAction::CourseUpdated)->sole();

        expect($entry->actor_id)->toBe($this->teacher->id)
            ->and($entry->subject_public_id)->toBe($course->public_id)
            ->and($entry->changes)->toBe([
                'level' => ['from' => 'Level 1', 'to' => 'Level 2'],
                'instructors' => ['added' => ['Colin Colleague']],
                'description' => 'changed',
            ])
            ->and(json_encode($entry->changes))->not->toContain('secret');
    });

    it('records nothing for a save that changes nothing', function () {
        $data = ['level' => 'Level 1', 'tags' => ['Safety'], 'outcomes' => [['id' => null, 'statement' => 'One']]];
        $course = createCourse($this->teacher, $this->organization, $data);
        $outcome = withinOrganization($this->organization, fn () => $course->outcomes()->firstOrFail());

        updateCourse($this->teacher, $this->organization, $course, [...$data, 'outcomes' => [['id' => $outcome->public_id, 'statement' => 'One']]]);

        expect(auditEntries($this->organization, AuditAction::CourseUpdated))->toHaveCount(0);
    });

    it('keeps the owner unless another eligible member is named', function () {
        $course = createCourse($this->teacher, $this->organization);

        expect(updateCourse($this->manager, $this->organization, $course)->owner_id)->toBe($this->teacher->id)
            ->and(updateCourse($this->manager, $this->organization, $course, ['owner' => $this->colleague->public_id])->owner_id)->toBe($this->colleague->id);

        expect(auditEntries($this->organization, AuditAction::CourseUpdated)->sole()->changes)
            ->toBe(['owner' => ['from' => 'Tara Teacher', 'to' => 'Colin Colleague']]);
    });

    it('lets a course keep its own code and refuses another course\'s', function () {
        $course = createCourse($this->teacher, $this->organization);
        createCourse($this->teacher, $this->organization, ['code' => 'WLD-102']);

        expect(updateCourse($this->teacher, $this->organization, $course, ['title' => 'Renamed'])->title)->toBe('Renamed');

        expect(fn () => updateCourse($this->teacher, $this->organization, $course, ['code' => 'wld-102']))->toThrow(CourseCodeTaken::class);
    });
});

it('enforces the limits on outcomes, tags and prerequisites', function (array $overrides) {
    expect(fn () => createCourse($this->teacher, $this->organization, $overrides))->toThrow(CourseLimitExceeded::class);
})->with([
    '31 outcomes' => [['outcomes' => array_map(fn (int $n) => ['id' => null, 'statement' => "Outcome {$n}"], range(1, 31))]],
    '11 tags' => [['tags' => array_map(fn (int $n) => "tag-{$n}", range(1, 11))]],
    '21 prerequisites' => [['prerequisites' => array_map(fn (int $n) => "missing-{$n}", range(1, 21))]],
]);
