<?php

declare(strict_types=1);

use App\Actions\CourseOutline\CreateLesson;
use App\Actions\CourseOutline\CreateModule;
use App\Actions\CourseOutline\LessonData;
use App\Domain\RichText\DocumentText;
use App\Enums\LessonType;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;

require_once __DIR__.'/../Courses/Support.php';

function addModule(User $actor, Organization $organization, Course $course, string $title = 'Getting started', ?string $summary = null): CourseModule
{
    return withinOrganization($organization, fn () => app(CreateModule::class)->handle($actor, $organization, $course, $title, $summary));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function lessonData(array $overrides = []): LessonData
{
    // A body given as text stands for a document of one paragraph per line.
    if (is_string($overrides['body'] ?? null)) {
        $overrides['body'] = richText($overrides['body']);
    }

    return new LessonData(...['title' => 'Workshop rules', 'type' => LessonType::Text, ...$overrides]);
}

/**
 * Text as a rich-text document: one paragraph per line.
 *
 * @return array<string, mixed>|null
 */
function richText(string $text): ?array
{
    return DocumentText::fromPlainText($text);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function addLesson(User $actor, Organization $organization, Course $course, CourseModule $module, array $overrides = []): Lesson
{
    return withinOrganization($organization, fn () => app(CreateLesson::class)->handle($actor, $organization, $course, $module, lessonData($overrides)));
}

/**
 * The outline as stored: module title => lesson titles, both in order.
 *
 * @return array<string, list<string>>
 */
function outlineOf(Organization $organization, Course $course): array
{
    return withinOrganization($organization, fn () => CourseModule::query()
        ->where('course_id', $course->id)
        ->orderBy('position')
        ->get()
        ->mapWithKeys(fn (CourseModule $module) => [$module->title => $module->lessons()->pluck('title')->all()])
        ->all());
}

/**
 * Positions as stored, to prove there are no gaps.
 *
 * @return array{modules: list<int>, lessons: array<string, list<int>>}
 */
function outlinePositions(Organization $organization, Course $course): array
{
    return withinOrganization($organization, function () use ($course): array {
        $modules = CourseModule::query()->where('course_id', $course->id)->orderBy('position')->get();

        return [
            'modules' => $modules->pluck('position')->all(),
            'lessons' => $modules->mapWithKeys(fn (CourseModule $module) => [$module->title => $module->lessons()->pluck('position')->all()])->all(),
        ];
    });
}
