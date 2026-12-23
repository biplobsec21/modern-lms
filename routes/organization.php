<?php

/*
|--------------------------------------------------------------------------
| Organization routes (TEN-02)
|--------------------------------------------------------------------------
|
| Every page that shows or changes an organization's data lives here, under
| /{organization}/. ResolveOrganization selects the organization before
| route-model binding, so child models resolve only inside it, and answers
| "not found" to anyone who is not an active member.
|
| Every route added here must get a fixture in the isolation suite
| (tests/Feature/Tenancy/RouteIsolationTest.php); the suite fails otherwise.
|
*/

use App\Http\Controllers\CourseOutline\CourseOutlineController;
use App\Http\Controllers\CourseOutline\LessonCheckController;
use App\Http\Controllers\CourseOutline\LessonController;
use App\Http\Controllers\CourseOutline\LessonImageController;
use App\Http\Controllers\CourseOutline\LessonRevisionController;
use App\Http\Controllers\Courses\CourseCategoryController;
use App\Http\Controllers\Courses\CourseController;
use App\Http\Controllers\Courses\CourseLifecycleController;
use App\Http\Controllers\Courses\CourseVersionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Files\FileDownloadController;
use App\Http\Controllers\Organizations\AuditLogController;
use App\Http\Controllers\Organizations\FeatureController;
use App\Http\Controllers\Organizations\InvitationController;
use App\Http\Controllers\Organizations\OrganizationController;
use App\Http\Controllers\Organizations\OrganizationLogoController;
use App\Http\Controllers\Organizations\OrganizationMemberController;
use App\Http\Controllers\Organizations\RoleController;
use App\Http\Controllers\Organizations\SupportAccessController;
use App\Http\Controllers\Periods\AcademicPeriodController;
use App\Http\Controllers\Programs\ProgramController;
use App\Http\Controllers\Resources\ResourceController;
use App\Http\Controllers\Resources\ResourceVersionController;
use App\Http\Controllers\Users\UserController;
use App\Http\Controllers\Users\UserMobileController;
use App\Http\Controllers\Users\UserPasswordController;
use App\Http\Controllers\Users\UserRoleController;
use App\Http\Middleware\ResolveOrganization;
use Illuminate\Support\Facades\Route;

Route::prefix('{organization}')
    ->middleware(['auth', ResolveOrganization::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        // Organization settings (rename, members, invitations).
        Route::get('settings/organization', [OrganizationController::class, 'edit'])->name('organization.settings.edit');
        Route::patch('settings/organization', [OrganizationController::class, 'update'])->name('organization.settings.update');
        // The logo (ORG-09): a multipart upload of its own, checked in the background.
        Route::post('settings/organization/logo', [OrganizationLogoController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('organization.logo.store');
        Route::delete('settings/organization/logo', [OrganizationLogoController::class, 'destroy'])->name('organization.logo.destroy');
        Route::delete('settings/organization/members/{user}', [OrganizationMemberController::class, 'destroy'])->name('organization.members.destroy');
        Route::post('settings/organization/members/{user}/suspension', [OrganizationMemberController::class, 'suspend'])->name('organization.members.suspend');
        Route::delete('settings/organization/members/{user}/suspension', [OrganizationMemberController::class, 'reinstate'])->name('organization.members.reinstate');
        Route::post('settings/organization/invitations', [InvitationController::class, 'store'])
            ->middleware('throttle:invitations')
            ->name('organization.invitations.store');
        Route::post('settings/organization/invitations/{invitation}/resend', [InvitationController::class, 'resend'])
            ->middleware('throttle:invitations')
            ->name('organization.invitations.resend');
        Route::delete('settings/organization/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('organization.invitations.destroy');

        // Roles and the permission matrix (ROL-01, ROL-03, ROL-12). {role} binds
        // templates and this organization's custom roles only.
        Route::get('settings/roles', [RoleController::class, 'index'])->name('organization.roles.index');
        Route::get('settings/roles/matrix', [RoleController::class, 'matrix'])->name('organization.roles.matrix');
        Route::get('settings/roles/create', [RoleController::class, 'create'])->name('organization.roles.create');
        Route::post('settings/roles', [RoleController::class, 'store'])->name('organization.roles.store');
        Route::get('settings/roles/{role}/edit', [RoleController::class, 'edit'])->name('organization.roles.edit');
        Route::put('settings/roles/{role}', [RoleController::class, 'update'])->name('organization.roles.update');
        Route::delete('settings/roles/{role}', [RoleController::class, 'destroy'])->name('organization.roles.destroy');

        // Academic and training periods (ORG-14). {period} binds by public
        // identifier within this organization.
        Route::get('settings/periods', [AcademicPeriodController::class, 'index'])->name('organization.periods.index');
        Route::post('settings/periods', [AcademicPeriodController::class, 'store'])->name('organization.periods.store');
        Route::put('settings/periods/{period}', [AcademicPeriodController::class, 'update'])->name('organization.periods.update');
        Route::delete('settings/periods/{period}', [AcademicPeriodController::class, 'destroy'])->name('organization.periods.destroy');

        // Optional modules (ORG-11). {feature} is a catalogue key, not a
        // record of the organization.
        Route::get('settings/features', [FeatureController::class, 'index'])->name('organization.features.index');
        Route::put('settings/features/{feature}', [FeatureController::class, 'update'])->name('organization.features.update');

        // Courses (CRS-01, CRS-02). {course} and {category} bind by public
        // identifier within this organization.
        Route::get('courses', [CourseController::class, 'index'])->name('organization.courses.index');
        Route::get('courses/create', [CourseController::class, 'create'])->name('organization.courses.create');
        Route::post('courses', [CourseController::class, 'store'])->name('organization.courses.store');
        Route::get('courses/{course}', [CourseController::class, 'show'])->name('organization.courses.show');
        Route::get('courses/{course}/edit', [CourseController::class, 'edit'])->name('organization.courses.edit');
        Route::put('courses/{course}', [CourseController::class, 'update'])->name('organization.courses.update');
        Route::delete('courses/{course}', [CourseController::class, 'destroy'])->name('organization.courses.destroy');
        // The life of a course (CRS-08): review, publication and the other
        // moves. The three that must give a reason say so here.
        Route::post('courses/{course}/review', [CourseLifecycleController::class, 'submit'])->name('organization.courses.review.store');
        Route::delete('courses/{course}/review', [CourseLifecycleController::class, 'withdraw'])->name('organization.courses.review.destroy');
        Route::post('courses/{course}/review/return', [CourseLifecycleController::class, 'sendBack'])
            ->defaults('noteRequired', true)
            ->name('organization.courses.review.return');
        Route::post('courses/{course}/suspend', [CourseLifecycleController::class, 'suspend'])
            ->defaults('noteRequired', true)
            ->name('organization.courses.suspend');
        Route::post('courses/{course}/resume', [CourseLifecycleController::class, 'resume'])->name('organization.courses.resume');
        Route::post('courses/{course}/archive', [CourseLifecycleController::class, 'archive'])->name('organization.courses.archive');
        Route::post('courses/{course}/restore', [CourseLifecycleController::class, 'restore'])->name('organization.courses.restore');
        Route::post('courses/{course}/retire', [CourseLifecycleController::class, 'retire'])
            ->defaults('noteRequired', true)
            ->name('organization.courses.retire');
        // Versions (CRS-09): publishing makes one; {version} and
        // {versionLesson} bind within this organization.
        Route::post('courses/{course}/versions', [CourseLifecycleController::class, 'publish'])->name('organization.courses.versions.store');
        Route::get('courses/{course}/versions/{version}', [CourseVersionController::class, 'show'])->name('organization.courses.versions.show');
        Route::get('courses/{course}/versions/{version}/lessons/{versionLesson}', [CourseVersionController::class, 'lesson'])->name('organization.courses.versions.lessons.show');
        // The inside of a course (CRS-04 to CRS-06). {module} and {lesson}
        // bind within this organization and must belong to {course}.
        Route::get('courses/{course}/outline', [CourseOutlineController::class, 'edit'])->name('organization.courses.outline.edit');
        Route::put('courses/{course}/outline', [CourseOutlineController::class, 'update'])->name('organization.courses.outline.update');
        Route::post('courses/{course}/modules', [CourseOutlineController::class, 'storeModule'])->name('organization.courses.modules.store');
        Route::put('courses/{course}/modules/{module}', [CourseOutlineController::class, 'updateModule'])->name('organization.courses.modules.update');
        Route::delete('courses/{course}/modules/{module}', [CourseOutlineController::class, 'destroyModule'])->name('organization.courses.modules.destroy');
        Route::get('courses/{course}/modules/{module}/lessons/create', [LessonController::class, 'create'])->name('organization.courses.lessons.create');
        Route::post('courses/{course}/modules/{module}/lessons', [LessonController::class, 'store'])->name('organization.courses.lessons.store');
        Route::get('courses/{course}/lessons/{lesson}', [LessonController::class, 'show'])->name('organization.courses.lessons.show');
        Route::get('courses/{course}/lessons/{lesson}/edit', [LessonController::class, 'edit'])->name('organization.courses.lessons.edit');
        Route::put('courses/{course}/lessons/{lesson}', [LessonController::class, 'update'])->name('organization.courses.lessons.update');
        Route::delete('courses/{course}/lessons/{lesson}', [LessonController::class, 'destroy'])->name('organization.courses.lessons.destroy');
        // The saved states of a lesson (CRS-15). {revision} binds within
        // this organization and must belong to {lesson}.
        Route::get('courses/{course}/lessons/{lesson}/revisions/{revision}', [LessonRevisionController::class, 'show'])->name('organization.courses.lessons.revisions.show');
        Route::post('courses/{course}/lessons/{lesson}/revisions/{revision}/restore', [LessonRevisionController::class, 'restore'])->name('organization.courses.lessons.revisions.restore');
        // What the lesson editor calls while a body is written (CRS-06,
        // A11Y-09): image upload, image status and the draft check.
        Route::get('courses/{course}/lesson-images', [LessonImageController::class, 'index'])->name('organization.courses.lesson-images.index');
        Route::post('courses/{course}/lesson-images', [LessonImageController::class, 'store'])
            ->middleware('throttle:60,1')
            ->name('organization.courses.lesson-images.store');
        Route::post('courses/{course}/lessons/check', LessonCheckController::class)
            ->middleware('throttle:120,1')
            ->name('organization.courses.lessons.check');

        Route::get('course-categories', [CourseCategoryController::class, 'index'])->name('organization.course-categories.index');
        Route::post('course-categories', [CourseCategoryController::class, 'store'])->name('organization.course-categories.store');
        Route::put('course-categories/{category}', [CourseCategoryController::class, 'update'])->name('organization.course-categories.update');
        Route::delete('course-categories/{category}', [CourseCategoryController::class, 'destroy'])->name('organization.course-categories.destroy');

        // Programs (CRS-03). {program} binds by public identifier within
        // this organization.
        Route::get('programs', [ProgramController::class, 'index'])->name('organization.programs.index');
        Route::get('programs/create', [ProgramController::class, 'create'])->name('organization.programs.create');
        Route::post('programs', [ProgramController::class, 'store'])->name('organization.programs.store');
        Route::get('programs/{program}', [ProgramController::class, 'show'])->name('organization.programs.show');
        Route::get('programs/{program}/edit', [ProgramController::class, 'edit'])->name('organization.programs.edit');
        Route::put('programs/{program}', [ProgramController::class, 'update'])->name('organization.programs.update');
        Route::delete('programs/{program}', [ProgramController::class, 'destroy'])->name('organization.programs.destroy');

        // The resource library (RES-01 to RES-06). {resource} binds by public
        // identifier within this organization.
        Route::get('resources', [ResourceController::class, 'index'])->name('organization.resources.index');
        Route::get('resources/create', [ResourceController::class, 'create'])->name('organization.resources.create');
        Route::post('resources', [ResourceController::class, 'store'])->name('organization.resources.store');
        Route::get('resources/{resource}', [ResourceController::class, 'show'])->name('organization.resources.show');
        Route::get('resources/{resource}/edit', [ResourceController::class, 'edit'])->name('organization.resources.edit');
        Route::put('resources/{resource}', [ResourceController::class, 'update'])->name('organization.resources.update');
        Route::delete('resources/{resource}', [ResourceController::class, 'destroy'])->name('organization.resources.destroy');
        Route::post('resources/{resource}/archive', [ResourceController::class, 'archive'])->name('organization.resources.archive');
        Route::post('resources/{resource}/restore', [ResourceController::class, 'restore'])->name('organization.resources.restore');
        Route::get('resources/{resource}/versions/create', [ResourceVersionController::class, 'create'])->name('organization.resources.versions.create');
        Route::post('resources/{resource}/versions', [ResourceVersionController::class, 'store'])->name('organization.resources.versions.store');

        // Stored files (RES-07, SEC-08): signed, expiring links only. {file}
        // binds by public identifier within this organization, before the
        // signature is checked, so another organization's file is "not found".
        Route::get('files/{file}', [FileDownloadController::class, 'show'])
            ->middleware('signed')
            ->name('organization.files.show');

        // Audit history (AUD-04). The export is a POST: it records an entry.
        Route::get('settings/audit', [AuditLogController::class, 'index'])->name('organization.audit.index');
        Route::post('settings/audit/export', [AuditLogController::class, 'export'])
            ->middleware('throttle:10,1')
            ->name('organization.audit.export');

        // Support access (PRV-16): owners approve, deny or end platform staff's
        // time-boxed, read-only access; the organization sees every grant.
        Route::get('settings/support-access', [SupportAccessController::class, 'index'])->name('organization.support-access.index');
        Route::post('settings/support-access/{supportGrant}/approve', [SupportAccessController::class, 'approve'])->name('organization.support-access.approve');
        Route::post('settings/support-access/{supportGrant}/deny', [SupportAccessController::class, 'deny'])->name('organization.support-access.deny');
        Route::post('settings/support-access/{supportGrant}/end', [SupportAccessController::class, 'end'])->name('organization.support-access.end');

        // User administration. Accounts are identified by mobile number and
        // email is optional, so these pages carry no email-verification
        // middleware. Users are addressed by public identifier (TEN-11).
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::post('users/{user}/roles', [UserRoleController::class, 'store'])->name('users.roles.store');
        Route::delete('users/{user}/roles/{role}', [UserRoleController::class, 'destroy'])->name('users.roles.destroy');
        Route::put('users/{user}/password', [UserPasswordController::class, 'update'])
            ->middleware('throttle:12,1')
            ->name('users.password.update');
        Route::patch('users/{user}/mobile', [UserMobileController::class, 'update'])->name('users.mobile.update');
    });
