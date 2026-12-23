<?php

namespace App\Http\Controllers\Courses;

use App\Data\CourseOutline;
use App\Data\CourseVersionDetails;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseVersion;
use App\Models\CourseVersionLesson;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reading a published version of a course (CRS-09; openspec:
 * course-versions, "Reading versions"). Anyone who may view courses reads
 * any version; nothing here changes one. {version} and {versionLesson}
 * bind within the organization and must belong to {course} and {version}.
 */
class CourseVersionController extends Controller
{
    public function show(Organization $organization, Course $course, CourseVersion $version): Response
    {
        Gate::authorize('view', [$course, $organization]);
        abort_unless($version->course_id === $course->id, 404);

        return Inertia::render('courses/versions/show', [
            'course' => CourseOutline::course($course),
            'version' => CourseVersionDetails::summary($version, $course),
            'details' => CourseVersionDetails::details($version),
            'outline' => CourseVersionDetails::outline($version),
        ]);
    }

    public function lesson(Request $request, Organization $organization, Course $course, CourseVersion $version, CourseVersionLesson $versionLesson): Response
    {
        Gate::authorize('view', [$course, $organization]);
        abort_unless($version->course_id === $course->id && $versionLesson->course_version_id === $version->id, 404);

        $viewer = $request->user();

        abort_if(! $viewer instanceof User, 403);

        return Inertia::render('courses/versions/lessons/show', [
            'course' => CourseOutline::course($course),
            'version' => CourseVersionDetails::summary($version, $course),
            'lesson' => CourseVersionDetails::lesson($versionLesson, $viewer, $organization),
        ]);
    }
}
