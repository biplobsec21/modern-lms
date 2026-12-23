<?php

declare(strict_types=1);

use App\Domain\Files\FilePurpose;
use App\Domain\RichText\DocumentText;
use App\Enums\CourseStatus;
use App\Enums\Feature;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\Branch;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseModule;
use App\Models\Invitation;
use App\Models\Lesson;
use App\Models\LessonImage;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\OrganizationFeatureFlag;
use App\Models\Program;
use App\Models\ProgramCourse;
use App\Models\ResourceVersion;
use App\Models\SupportGrant;
use App\Models\User;
use App\Support\Courses\CourseSnapshot;
use App\Support\Courses\CourseVersions;
use App\Support\Courses\LessonRevisions;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Two organizations, A and B, each with an owner, an administrator, a member,
 * a branch, a pending invitation, a logo file, a pending support request and
 * its own choice for an optional module that counts as built (ORG-11),
 * plus one person who belongs to both and one platform support person who
 * holds an active support grant for A only.
 * Names carry a random marker so a leak is easy to spot in page data.
 *
 * @return array{
 *     a: array{organization: Organization, owner: User, admin: User, member: User, branch: Branch, invitation: Invitation},
 *     b: array{organization: Organization, owner: User, admin: User, member: User, branch: Branch, invitation: Invitation},
 *     shared: User,
 *     support: User,
 * }
 */
function twoOrganizations(): array
{
    // No optional module is built yet, so the fixture marks one as available:
    // its routes then really act, and the sweep proves they stay inside.
    config()->set('lms.features.available', [Feature::DirectMessaging->value]);

    $build = function (string $label): array {
        $marker = Str::upper(Str::random(8));
        $organization = Organization::factory()->create(['name' => "{$label} Institute {$marker}"]);

        $people = [];

        foreach (['owner' => SystemRole::Owner, 'admin' => SystemRole::Administrator, 'member' => SystemRole::Learner] as $key => $role) {
            $people[$key] = User::factory()->create(['name' => "{$label} {$key} {$marker}"]);
            $organization->addMember($people[$key], $role);
            $people[$key]->rememberOrganization($organization);
        }

        // A custom role of this organization, held by its member.
        $role = customRole($organization, "{$label} Auditor {$marker}", [Permission::ViewAudit]);
        grantRole($people['member'], $organization, $role);

        // A clean file in use as the organization's logo (ORG-09, RES-07).
        $file = MediaFile::factory()->attached()->create([
            'organization_id' => $organization->id,
            'uploaded_by' => $people['owner']->id,
            'original_name' => "{$label} Logo {$marker}.png",
        ]);
        $organization->forceFill(['logo_media_file_id' => $file->id])->save();

        // A course in a category, and a program that contains it (CRS-01 to CRS-03).
        $category = CourseCategory::factory()->create(['organization_id' => $organization->id, 'name' => "{$label} Category {$marker}"]);
        $course = Course::factory()->create([
            'organization_id' => $organization->id,
            'title' => "{$label} Course {$marker}",
            'code' => "C-{$marker}",
            'course_category_id' => $category->id,
            'owner_id' => $people['owner']->id,
        ]);
        // A module with a lesson inside the course (CRS-04).
        $module = CourseModule::factory()->create(['course_id' => $course->id, 'title' => "{$label} Module {$marker}"]);
        // An image the lesson's body uses (CRS-06).
        $image = MediaFile::factory()->attached()->create([
            'organization_id' => $organization->id,
            'uploaded_by' => $people['owner']->id,
            'purpose' => FilePurpose::LessonImage,
            'original_name' => "{$label} Lesson image {$marker}.png",
        ]);
        $lesson = Lesson::factory()->create([
            'course_module_id' => $module->id,
            'title' => "{$label} Lesson {$marker}",
            'body' => ['type' => 'doc', 'content' => [
                ...(DocumentText::fromPlainText("{$label} lesson body {$marker}")['content'] ?? []),
                ['type' => 'image', 'attrs' => ['file' => $image->public_id, 'alt' => "{$label} image text {$marker}", 'decorative' => false]],
            ]],
            'instructor_guidance' => "{$label} guidance {$marker}",
        ]);
        LessonImage::factory()->create(['lesson_id' => $lesson->id, 'media_file_id' => $image->id]);
        // The lesson's first saved state (CRS-15).
        $revision = app(CurrentOrganization::class)->runAs($organization, fn () => LessonRevisions::record($organization, $lesson->refresh(), $people['owner']));
        // The course published once, so it has a version to ask for (CRS-09).
        $version = app(CurrentOrganization::class)->runAs($organization, function () use ($organization, $course, $people, $label, $marker) {
            $version = CourseVersions::write($organization, $course, CourseSnapshot::of($course), $people['owner'], "{$label} version note {$marker}");
            $course->forceFill(['latest_version_id' => $version->id, 'status' => CourseStatus::Published])->save();

            return $version->load('lessons');
        });
        $program = Program::factory()->create([
            'organization_id' => $organization->id,
            'title' => "{$label} Program {$marker}",
            'code' => "P-{$marker}",
            'owner_id' => $people['owner']->id,
        ]);
        app(CurrentOrganization::class)->runAs($organization, fn () => ProgramCourse::query()->create([
            'program_id' => $program->id, 'course_id' => $course->id, 'position' => 1, 'required' => true,
        ]));

        // A file in the resource library, superseded once (RES-01, RES-05).
        $resourceFiles = array_map(fn (int $number): MediaFile => MediaFile::factory()->attached()->create([
            'organization_id' => $organization->id,
            'uploaded_by' => $people['owner']->id,
            'purpose' => FilePurpose::Resource,
            'original_name' => "{$label} Resource file {$number} {$marker}.pdf",
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
        ]), [1, 2]);
        $resource = LibraryResource::factory()->addedBy($people['owner'])->withFile($resourceFiles[0])->create([
            'organization_id' => $organization->id,
            'title' => "{$label} Resource {$marker}",
            'author' => "{$label} Author {$marker}",
            'description' => "{$label} resource description {$marker}",
            'rights_note' => "{$label} rights note {$marker}",
        ]);
        $resourceVersion = ResourceVersion::factory()->create([
            'organization_id' => $organization->id,
            'resource_id' => $resource->id,
            'number' => 2,
            'identifier' => "ISBN-{$marker}",
            'media_file_id' => $resourceFiles[1]->id,
            'file_name' => $resourceFiles[1]->original_name,
            'file_extension' => 'pdf',
            'file_size' => $resourceFiles[1]->size,
            'note' => "{$label} version change {$marker}",
            'created_by' => $people['owner']->id,
        ]);
        app(CurrentOrganization::class)->runAs($organization, fn () => $resource->forceFill(['current_version_id' => $resourceVersion->id])->save());

        return [
            'organization' => $organization,
            'category' => $category,
            'resource' => $resource,
            'resourceVersion' => $resourceVersion,
            'resourceFiles' => $resourceFiles,
            'course' => $course,
            'module' => $module,
            'lesson' => $lesson,
            'image' => $image,
            'revision' => $revision,
            'version' => $version,
            'versionLesson' => $version->lessons->firstOrFail(),
            'program' => $program,
            'file' => $file,
            ...$people,
            'role' => $role,
            'branch' => Branch::factory()->create(['organization_id' => $organization->id, 'name' => "{$label} Branch {$marker}"]),
            'period' => AcademicPeriod::factory()->create(['organization_id' => $organization->id, 'name' => "{$label} Intake {$marker}"]),
            'invitation' => Invitation::factory()->create([
                'organization_id' => $organization->id,
                'invited_by' => $people['owner']->id,
                'invitee_id' => User::factory()->create(['name' => "{$label} Invitee {$marker}"])->id,
            ]),
            'featureFlag' => OrganizationFeatureFlag::factory()->create([
                'organization_id' => $organization->id,
                'feature' => Feature::DirectMessaging,
                'enabled' => true,
            ]),
            // A pending request from platform staff (PRV-16).
            'supportGrant' => SupportGrant::factory()->create([
                'organization_id' => $organization->id,
                'reason' => "{$label} support reason {$marker}",
            ]),
        ];
    };

    $a = $build('Alpha');
    $b = $build('Bravo');

    $shared = User::factory()->create(['name' => 'Shared Person']);
    $a['organization']->addMember($shared, SystemRole::Learner);
    $b['organization']->addMember($shared, SystemRole::Learner);

    // Platform support looking in at A under an active grant (ROL-12, PRV-16).
    $support = User::factory()->platformStaff()->create(['name' => 'Platform Support Person']);
    $a['activeGrant'] = SupportGrant::factory()->active()->create([
        'organization_id' => $a['organization']->id,
        'requested_by' => $support->id,
    ]);

    return ['a' => $a, 'b' => $b, 'shared' => $shared, 'support' => $support];
}

/**
 * Route parameter name => the value naming that record of the given side of
 * the fixture. Add an entry when a route introduces a new parameter.
 *
 * @return array<string, Closure(array<string, mixed>): string>
 */
function routeParameterFixtures(): array
{
    return [
        'organization' => fn (array $side): string => $side['organization']->slug,
        'user' => fn (array $side): string => $side['member']->public_id,
        'invitation' => fn (array $side): string => $side['invitation']->public_id,
        'role' => fn (array $side): string => $side['role']->public_id,
        'period' => fn (array $side): string => $side['period']->public_id,
        'file' => fn (array $side): string => $side['file']->public_id,
        'supportGrant' => fn (array $side): string => $side['supportGrant']->public_id,
        'course' => fn (array $side): string => $side['course']->public_id,
        'category' => fn (array $side): string => $side['category']->public_id,
        'module' => fn (array $side): string => $side['module']->public_id,
        'lesson' => fn (array $side): string => $side['lesson']->public_id,
        'version' => fn (array $side): string => $side['version']->public_id,
        'revision' => fn (array $side): string => $side['revision']->public_id,
        'versionLesson' => fn (array $side): string => $side['versionLesson']->public_id,
        'program' => fn (array $side): string => $side['program']->public_id,
        'resource' => fn (array $side): string => $side['resource']->public_id,
        // A catalogue key: the same value on both sides.
        'feature' => fn (array $side): string => Feature::DirectMessaging->value,
    ];
}

/**
 * Route parameters that name an entry of a code-defined catalogue, not a
 * record of an organization. A route with only these beside {organization}
 * has no "other organization's record" to be tried with.
 *
 * @return list<string>
 */
function catalogueRouteParameters(): array
{
    return ['feature'];
}

/**
 * Every organization route and method, with the parameters it needs.
 *
 * @param  array<string, Closure(array<string, mixed>): string>  $fixtures
 * @return list<array{name: string, method: string, route: RoutingRoute}>
 */
function organizationRoutes(array $fixtures): array
{
    $routes = [];
    $missing = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (! str_starts_with($route->uri(), '{organization}')) {
            continue;
        }

        $name = $route->getName() ?? $route->uri();

        foreach ($route->parameterNames() as $parameter) {
            if (! array_key_exists($parameter, $fixtures)) {
                $missing[] = "Route [{$name}] has parameter {{$parameter}} with no entry in routeParameterFixtures().";
            }
        }

        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $routes[] = ['name' => $name, 'method' => $method, 'route' => $route];
        }
    }

    if ($missing !== []) {
        throw new RuntimeException(implode("\n", array_unique($missing)));
    }

    return $routes;
}

/**
 * @param  array<string, mixed>  $organizationSide
 * @param  array<string, mixed>  $childSide
 */
function routeUrl(RoutingRoute $route, array $organizationSide, array $childSide): string
{
    $fixtures = routeParameterFixtures();
    $parameters = [];

    foreach ($route->parameterNames() as $parameter) {
        $parameters[$parameter] = $fixtures[$parameter]($parameter === 'organization' ? $organizationSide : $childSide);
    }

    return route($route->getName(), $parameters, absolute: false);
}
