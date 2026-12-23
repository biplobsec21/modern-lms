<?php

declare(strict_types=1);

/*
 * Route sweep (TEN-02, TEN-05, TEN-10): every route under /{organization}/,
 * for every method, is tried with another organization's address and with
 * another organization's child identifiers. A new route whose parameters the
 * sweep cannot fill fails the suite and names the route.
 */

use App\Enums\Permission;
use App\Support\Files\FileUrls;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/Support.php';

pest()->group('isolation');

it('has a fixture for every parameter of every organization route', function () {
    expect(organizationRoutes(routeParameterFixtures()))->not->toBeEmpty();
});

it('fails and names the route when a parameter has no fixture', function () {
    expect(fn () => organizationRoutes(Arr::except(routeParameterFixtures(), 'invitation')))
        ->toThrow(RuntimeException::class, 'Route [organization.invitations.destroy] has parameter {invitation}');
});

it('answers not found to an owner of another organization on every organization route', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();

    foreach (organizationRoutes(routeParameterFixtures()) as ['name' => $name, 'method' => $method, 'route' => $route]) {
        $response = $this->actingAs($b['owner'])->call($method, routeUrl($route, $a, $a));

        expect($response->getStatusCode())->toBe(404, "{$method} {$name} with organization A's address answered {$response->getStatusCode()} to B's owner.");
    }
});

it('answers not found for another organization\'s records under one\'s own organization', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();

    foreach (organizationRoutes(routeParameterFixtures()) as ['name' => $name, 'method' => $method, 'route' => $route]) {
        if (array_diff($route->parameterNames(), ['organization', ...catalogueRouteParameters()]) === []) {
            continue;
        }

        $response = $this->actingAs($b['owner'])->call($method, routeUrl($route, $b, $a));

        expect($response->getStatusCode())->toBe(404, "{$method} {$name} with organization A's records under B answered {$response->getStatusCode()}.");
    }
});

it('sends guests to the login page from every organization route', function () {
    ['a' => $a] = twoOrganizations();

    foreach (organizationRoutes(routeParameterFixtures()) as ['name' => $name, 'method' => $method, 'route' => $route]) {
        $response = $this->call($method, routeUrl($route, $a, $a));

        expect($response->isRedirect(route('login')))->toBeTrue("{$method} {$name} did not send a guest to the login page.");
    }
});

it('changes nothing in organization A when B\'s owner sweeps its routes', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();
    $before = withinOrganization($a['organization'], fn () => [
        $a['organization']->fresh()->name,
        $a['organization']->memberships()->orderBy('id')->get(['user_id', 'status'])->toArray(),
        DB::table('model_has_roles')->where('organization_id', $a['organization']->id)->orderBy('model_id')->orderBy('role_id')->get()->map(fn ($row) => (array) $row)->all(),
        DB::table('roles')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'name'])->map(fn ($row) => (array) $row)->all(),
        DB::table('role_has_permissions')->whereIn('role_id', DB::table('roles')->where('organization_id', $a['organization']->id)->select('id'))->orderBy('role_id')->orderBy('permission_id')->get()->map(fn ($row) => (array) $row)->all(),
        $a['organization']->invitations()->pluck('code')->all(),
        $a['member']->fresh()->only(['mobile', 'password']),
        DB::table('academic_periods')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'name', 'starts_on', 'ends_on', 'grades_close_on'])->map(fn ($row) => (array) $row)->all(),
        DB::table('media_files')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'scan_state', 'attached_at'])->map(fn ($row) => (array) $row)->all(),
        $a['organization']->fresh()->logo_media_file_id,
        DB::table('support_grants')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'status', 'ends_at'])->map(fn ($row) => (array) $row)->all(),
        DB::table('organization_feature_flags')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'feature', 'enabled'])->map(fn ($row) => (array) $row)->all(),
        DB::table('courses')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'title', 'code', 'owner_id', 'course_category_id'])->map(fn ($row) => (array) $row)->all(),
        DB::table('course_categories')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'name'])->map(fn ($row) => (array) $row)->all(),
        DB::table('programs')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'title', 'code', 'electives_required'])->map(fn ($row) => (array) $row)->all(),
        DB::table('program_courses')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'program_id', 'course_id', 'position', 'required'])->map(fn ($row) => (array) $row)->all(),
        DB::table('course_modules')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'course_id', 'position', 'title'])->map(fn ($row) => (array) $row)->all(),
        DB::table('lessons')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'course_module_id', 'position', 'title', 'type', 'body'])->map(fn ($row) => (array) $row)->all(),
        DB::table('lesson_images')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'lesson_id', 'media_file_id'])->map(fn ($row) => (array) $row)->all(),
        DB::table('courses')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'status', 'latest_version_id', 'review_requested_at'])->map(fn ($row) => (array) $row)->all(),
        DB::table('course_versions')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'course_id', 'number', 'content_hash'])->map(fn ($row) => (array) $row)->all(),
        DB::table('course_events')->where('organization_id', $a['organization']->id)->count(),
        DB::table('lesson_revisions')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'lesson_id', 'number'])->map(fn ($row) => (array) $row)->all(),
        DB::table('lessons')->where('organization_id', $a['organization']->id)->orderBy('id')->pluck('lock_version', 'id')->all(),
        DB::table('resources')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'title', 'kind', 'current_version_id', 'archived_at', 'lock_version'])->map(fn ($row) => (array) $row)->all(),
        DB::table('resource_versions')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'resource_id', 'number', 'media_file_id', 'note'])->map(fn ($row) => (array) $row)->all(),
        DB::table('resource_tags')->where('organization_id', $a['organization']->id)->count(),
    ]);

    foreach (organizationRoutes(routeParameterFixtures()) as ['method' => $method, 'route' => $route]) {
        $this->actingAs($b['owner'])->call($method, routeUrl($route, $b, $a), [
            'name' => 'Taken over', 'role' => $a['role']->public_id, 'permissions' => array_map(fn (Permission $permission) => $permission->value, Permission::cases()),
            'mobile' => '01799999999',
            'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', 'grades_close_on' => '2027-07-15',
            'password' => 'Changed-Pass-123', 'password_confirmation' => 'Changed-Pass-123',
            'enabled' => false,
            'title' => 'Taken over', 'code' => 'TAKEN', 'language' => 'en', 'sequencing' => 'in_order', 'electives_required' => 0,
            'courses' => [['id' => $b['course']->public_id, 'required' => false]],
            'type' => 'reading', 'body' => 'Taken over', 'summary' => 'Taken over',
            'order' => [['module' => $a['module']->public_id, 'lessons' => []]],
            'ids' => [$a['image']->public_id], 'document' => ['type' => 'doc', 'content' => []],
            'note' => 'Taken over', 'lock_version' => 1,
            'kind' => 'link', 'url' => 'https://example.org/taken-over', 'identifier' => 'TAKEN-1', 'rights_note' => 'Taken over',
        ]);
    }

    expect(withinOrganization($a['organization'], fn () => [
        $a['organization']->fresh()->name,
        $a['organization']->memberships()->orderBy('id')->get(['user_id', 'status'])->toArray(),
        DB::table('model_has_roles')->where('organization_id', $a['organization']->id)->orderBy('model_id')->orderBy('role_id')->get()->map(fn ($row) => (array) $row)->all(),
        DB::table('roles')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'name'])->map(fn ($row) => (array) $row)->all(),
        DB::table('role_has_permissions')->whereIn('role_id', DB::table('roles')->where('organization_id', $a['organization']->id)->select('id'))->orderBy('role_id')->orderBy('permission_id')->get()->map(fn ($row) => (array) $row)->all(),
        $a['organization']->invitations()->pluck('code')->all(),
        $a['member']->fresh()->only(['mobile', 'password']),
        DB::table('academic_periods')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'name', 'starts_on', 'ends_on', 'grades_close_on'])->map(fn ($row) => (array) $row)->all(),
        DB::table('media_files')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'scan_state', 'attached_at'])->map(fn ($row) => (array) $row)->all(),
        $a['organization']->fresh()->logo_media_file_id,
        DB::table('support_grants')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'status', 'ends_at'])->map(fn ($row) => (array) $row)->all(),
        DB::table('organization_feature_flags')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'feature', 'enabled'])->map(fn ($row) => (array) $row)->all(),
        DB::table('courses')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'title', 'code', 'owner_id', 'course_category_id'])->map(fn ($row) => (array) $row)->all(),
        DB::table('course_categories')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'name'])->map(fn ($row) => (array) $row)->all(),
        DB::table('programs')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'title', 'code', 'electives_required'])->map(fn ($row) => (array) $row)->all(),
        DB::table('program_courses')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'program_id', 'course_id', 'position', 'required'])->map(fn ($row) => (array) $row)->all(),
        DB::table('course_modules')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'course_id', 'position', 'title'])->map(fn ($row) => (array) $row)->all(),
        DB::table('lessons')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'course_module_id', 'position', 'title', 'type', 'body'])->map(fn ($row) => (array) $row)->all(),
        DB::table('lesson_images')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'lesson_id', 'media_file_id'])->map(fn ($row) => (array) $row)->all(),
        DB::table('courses')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'status', 'latest_version_id', 'review_requested_at'])->map(fn ($row) => (array) $row)->all(),
        DB::table('course_versions')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'course_id', 'number', 'content_hash'])->map(fn ($row) => (array) $row)->all(),
        DB::table('course_events')->where('organization_id', $a['organization']->id)->count(),
        DB::table('lesson_revisions')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'lesson_id', 'number'])->map(fn ($row) => (array) $row)->all(),
        DB::table('lessons')->where('organization_id', $a['organization']->id)->orderBy('id')->pluck('lock_version', 'id')->all(),
        DB::table('resources')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'title', 'kind', 'current_version_id', 'archived_at', 'lock_version'])->map(fn ($row) => (array) $row)->all(),
        DB::table('resource_versions')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'resource_id', 'number', 'media_file_id', 'note'])->map(fn ($row) => (array) $row)->all(),
        DB::table('resource_tags')->where('organization_id', $a['organization']->id)->count(),
    ]))->toBe($before);
});

it('never shows a lesson image of another organization', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();
    Storage::fake('files');
    Storage::disk('files')->put($a['image']->path, 'bytes');

    // A's link, followed by B's owner, finds no organization to enter.
    $this->actingAs($b['owner'])->get(app(FileUrls::class)->download($a['organization'], $a['image']))->assertNotFound();
    // A link made inside B's own organization finds no such file there.
    $this->get(app(FileUrls::class)->download($b['organization'], $a['image']))->assertNotFound();

    // Asked by name inside B, A's image is no different from one that does not exist.
    $this->getJson(route('organization.courses.lesson-images.index', ['organization' => $b['organization'], 'course' => $b['course'], 'ids' => [$a['image']->public_id]]))
        ->assertOk()
        ->assertExactJson(['images' => [$a['image']->public_id => ['state' => 'unavailable', 'url' => null]]]);

    // And a lesson of B cannot start using it.
    $this->put(
        route('organization.courses.lessons.update', ['organization' => $b['organization'], 'course' => $b['course'], 'lesson' => $b['lesson']]),
        ['title' => 'Taken', 'type' => 'text', 'lock_version' => 1, 'body' => json_encode(['type' => 'doc', 'content' => [['type' => 'image', 'attrs' => ['file' => $a['image']->public_id, 'alt' => 'x']]]])],
    )->assertSessionHasErrors('body');

    expect(DB::table('lesson_images')->where('media_file_id', $a['image']->id)->count())->toBe(1);
});

it('never shows a version of another organization\'s course', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();

    $this->actingAs($b['owner']);

    // A's version under B's own course, and A's version lesson under B's own version.
    $this->get(route('organization.courses.versions.show', ['organization' => $b['organization'], 'course' => $b['course'], 'version' => $a['version']]))->assertNotFound();
    $this->get(route('organization.courses.versions.lessons.show', [
        'organization' => $b['organization'], 'course' => $b['course'], 'version' => $b['version'], 'versionLesson' => $a['versionLesson'],
    ]))->assertNotFound();
    // A's course cannot be published, suspended or retired from B.
    foreach (['versions.store', 'suspend', 'retire', 'review.store'] as $name) {
        $this->post(route("organization.courses.{$name}", ['organization' => $b['organization'], 'course' => $a['course']]), ['note' => 'Taken over'])->assertNotFound();
    }

    expect(DB::table('course_versions')->where('course_id', $a['course']->id)->count())->toBe(1)
        ->and(DB::table('courses')->where('id', $a['course']->id)->value('status'))->toBe('published');
});

it('never shows, changes or serves a library resource of another organization', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();

    $this->withoutVite();
    $this->actingAs($b['owner']);

    $address = fn (string $name) => route("organization.resources.{$name}", ['organization' => $b['organization'], 'resource' => $a['resource']]);

    $this->get($address('show'))->assertNotFound();
    $this->get($address('edit'))->assertNotFound();
    $this->get($address('versions.create'))->assertNotFound();
    $this->put($address('update'), ['lock_version' => 1, 'title' => 'Taken over', 'rights_note' => 'Taken over'])->assertNotFound();
    $this->post($address('versions.store'), ['lock_version' => 1, 'note' => 'Taken over'])->assertNotFound();
    $this->post($address('archive'))->assertNotFound();
    $this->post($address('restore'))->assertNotFound();
    $this->delete($address('destroy'))->assertNotFound();

    // A's files through B's address, with a link B's owner could sign for B's own file.
    foreach ($a['resourceFiles'] as $file) {
        $this->get(app(FileUrls::class)->download($b['organization'], $file))->assertNotFound();
    }

    // B's library never lists or finds A's resource.
    $this->get(route('organization.resources.index', ['organization' => $b['organization'], 'search' => $a['resource']->title]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('resources.data', []));

    expect(DB::table('resources')->where('id', $a['resource']->id)->value('title'))->toBe($a['resource']->title)
        ->and(DB::table('resource_versions')->where('resource_id', $a['resource']->id)->count())->toBe(2)
        ->and(DB::table('resources')->where('organization_id', $b['organization']->id)->count())->toBe(1);
});

it('never shows or restores a lesson revision of another organization', function () {
    ['a' => $a, 'b' => $b] = twoOrganizations();

    $this->actingAs($b['owner']);

    $address = fn (string $name) => route("organization.courses.lessons.revisions.{$name}", [
        'organization' => $b['organization'], 'course' => $b['course'], 'lesson' => $b['lesson'], 'revision' => $a['revision'],
    ]);

    // A's revision under B's own lesson.
    $this->get($address('show'))->assertNotFound();
    $this->post($address('restore'), ['lock_version' => 1])->assertNotFound();

    expect(DB::table('lesson_revisions')->where('lesson_id', $a['lesson']->id)->count())->toBe(1)
        ->and(DB::table('lesson_revisions')->where('lesson_id', $b['lesson']->id)->count())->toBe(1);
});
