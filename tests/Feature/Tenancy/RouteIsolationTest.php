<?php

declare(strict_types=1);

/*
 * Route sweep (TEN-02, TEN-05, TEN-10): every route under /{organization}/,
 * for every method, is tried with another organization's address and with
 * another organization's child identifiers. A new route whose parameters the
 * sweep cannot fill fails the suite and names the route.
 */

use App\Enums\Permission;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/Support.php';

pest()->group('isolation');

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
    ];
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
        if ($route->parameterNames() === ['organization']) {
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
    ]);

    foreach (organizationRoutes(routeParameterFixtures()) as ['method' => $method, 'route' => $route]) {
        $this->actingAs($b['owner'])->call($method, routeUrl($route, $b, $a), [
            'name' => 'Taken over', 'role' => $a['role']->public_id, 'permissions' => array_map(fn (Permission $permission) => $permission->value, Permission::cases()),
            'mobile' => '01799999999',
            'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', 'grades_close_on' => '2027-07-15',
            'password' => 'Changed-Pass-123', 'password_confirmation' => 'Changed-Pass-123',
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
    ]))->toBe($before);
});
