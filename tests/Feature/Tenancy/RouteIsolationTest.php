<?php

declare(strict_types=1);

/*
 * Route sweep (TEN-02, TEN-05, TEN-10): every route under /{organization}/,
 * for every method, is tried with another organization's address and with
 * another organization's child identifiers. A new route whose parameters the
 * sweep cannot fill fails the suite and names the route.
 */

use App\Enums\Permission;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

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
    ]))->toBe($before);
});
