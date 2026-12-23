<?php

declare(strict_types=1);

/*
 * Reading a version (CRS-09; openspec: course-versions, "Reading versions",
 * "A version never changes", "Images of a version are kept").
 */

use App\Models\Course;
use App\Models\CourseVersion;
use App\Models\CourseVersionLesson;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('files');
    Carbon::setTestNow('2027-03-01 09:00:00');

    [
        'organization' => $this->organization, 'manager' => $this->manager, 'teacher' => $this->teacher,
        'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization);
    $this->image = lessonImageFile($this->organization, $this->teacher);
    editLesson($this->teacher, $this->course, 'Workshop rules', [
        'body' => body(paragraph('Wear goggles.'), imagePart($this->image)), 'instructorGuidance' => 'Walk the floor first.',
    ]);

    publishCourse($this->manager, $this->course, 'First release');
    editLesson($this->teacher, $this->course, 'Workshop rules', ['title' => 'Workshop rules', 'body' => 'Rewritten for version 2.']);
    Carbon::setTestNow('2027-04-01 09:00:00');
    publishCourse($this->manager, $this->course, 'Second release');

    [$this->first, $this->second] = courseVersions($this->course)->all();
});

afterEach(fn () => Carbon::setTestNow());

function versionUrl(CourseVersion $version, ?CourseVersionLesson $lesson = null, ?Course $course = null): string
{
    $parameters = ['organization' => test()->organization, 'course' => $course ?? test()->course, 'version' => $version];

    return $lesson === null
        ? route('organization.courses.versions.show', $parameters)
        : route('organization.courses.versions.lessons.show', [...$parameters, 'versionLesson' => $lesson]);
}

it('shows an earlier version as it was, marked as not the latest', function () {
    $lesson = $this->first->modules[0]->lessons[0];

    $this->actingAs($this->assessor)
        ->get(versionUrl($this->first))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/versions/show')
            ->where('course', ['id' => $this->course->public_id, 'code' => 'WLD-101', 'title' => 'Welding Basics'])
            ->where('version', [
                'id' => $this->first->public_id, 'number' => 1, 'latest' => false, 'publishedBy' => 'Mina Manager',
                'publishedAt' => '2027-03-01T09:00:00+00:00', 'note' => 'First release',
            ])
            ->where('details', [
                'title' => 'Welding Basics', 'code' => 'WLD-101', 'description' => 'Safe arc welding for beginners.', 'level' => null,
                'language' => 'English', 'durationMinutes' => null, 'category' => null, 'outcomes' => ['Strike and hold an arc'],
            ])
            ->where('outline.lessonCount', 1)
            ->where('outline.modules.0.title', 'Basics')
            ->where('outline.modules.0.lessons.0', [
                'id' => $lesson->public_id, 'title' => 'Workshop rules', 'type' => ['value' => 'text', 'label' => 'Text'], 'estimatedMinutes' => null,
            ]));

    $this->get(versionUrl($this->second))->assertInertia(fn (Assert $page) => $page->where('version.number', 2)->where('version.latest', true));
});

it('shows a lesson of an earlier version with its content, image and guidance', function () {
    $lesson = $this->first->modules[0]->lessons[0];

    $this->actingAs($this->assessor)
        ->get(versionUrl($this->first, $lesson))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/versions/lessons/show')
            ->where('version.number', 1)
            ->where('lesson.id', $lesson->public_id)
            ->where('lesson.title', 'Workshop rules')
            ->where('lesson.body.content.0.content.0.text', 'Wear goggles.')
            ->where('lesson.body.content.1.attrs.file', $this->image->public_id)
            // Taken out of the working copy since, and still shown with the version.
            ->where("lesson.images.{$this->image->public_id}.state", 'ready')
            ->where('lesson.instructorGuidance', 'Walk the floor first.')
            ->where('lesson.issues', null)
            ->where('lesson.module.title', 'Basics'));

    $this->get(versionUrl($this->second, $this->second->modules[0]->lessons[0]))
        ->assertInertia(fn (Assert $page) => $page->where('lesson.body.content.0.content.0.text', 'Rewritten for version 2.'));
});

it('cleans a version lesson\'s body again on its way to the page', function () {
    $lesson = $this->first->modules[0]->lessons[0];

    DB::table('course_version_lessons')->where('id', $lesson->id)->update(['body' => json_encode(body(
        paragraph('Kept'),
        ['type' => 'script', 'content' => [paragraph('alert(1)')]],
    ))]);

    $this->actingAs($this->assessor)
        ->get(versionUrl($this->first, $lesson))
        ->assertInertia(fn (Assert $page) => $page->where('lesson.body', body(paragraph('Kept'))));
});

it('refuses a learner on the version pages', function () {
    $this->actingAs($this->learner);

    $this->get(versionUrl($this->first))->assertForbidden();
    $this->get(versionUrl($this->first, $this->first->modules[0]->lessons[0]))->assertForbidden();
});

it('answers "not found" for a version of another course and a lesson of another version', function () {
    $other = publishCourse($this->manager, readyCourse($this->teacher, $this->organization, ['code' => 'OTH-1', 'title' => 'Other']));
    $otherVersion = courseVersions($other)->sole();

    $this->actingAs($this->assessor);

    // A version of another course under this course's address.
    $this->get(versionUrl($otherVersion))->assertNotFound();
    // A lesson of version 2 under version 1.
    $this->get(versionUrl($this->first, $this->second->modules[0]->lessons[0]))->assertNotFound();
    // A lesson of another course's version.
    $this->get(versionUrl($this->first, $otherVersion->modules[0]->lessons[0]))->assertNotFound();
    // And a working-copy lesson id is not a version lesson.
    $this->get(route('organization.courses.versions.lessons.show', [
        'organization' => $this->organization, 'course' => $this->course, 'version' => $this->first,
        'versionLesson' => lessonOf($this->course, 'Workshop rules')->public_id,
    ]))->assertNotFound();
});
