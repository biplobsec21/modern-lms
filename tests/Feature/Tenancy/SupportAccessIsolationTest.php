<?php

declare(strict_types=1);

/*
 * Support grants open exactly one organization, read-only (ROL-12, PRV-16,
 * TEN-10). The fixture's platform support person holds an active grant for
 * organization A only.
 */

use App\Enums\AuditAction;
use App\Models\AuditEntry;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Support.php';

pest()->group('isolation');

/**
 * Text from organization B that must never appear in a response about A.
 *
 * @param  array<string, mixed>  $b
 * @return list<string>
 */
function organizationBMarkers(array $b): array
{
    return [
        $b['organization']->name,
        $b['owner']->name,
        $b['admin']->name,
        $b['member']->name,
        $b['branch']->name,
        $b['period']->name,
        $b['supportGrant']->reason,
    ];
}

it('answers not found to the grant holder on every route of another organization', function () {
    ['b' => $b, 'support' => $support] = twoOrganizations();

    foreach (organizationRoutes(routeParameterFixtures()) as ['name' => $name, 'method' => $method, 'route' => $route]) {
        $response = $this->actingAs($support)->call($method, routeUrl($route, $b, $b));

        expect($response->getStatusCode())->toBe(404, "{$method} {$name} of organization B answered {$response->getStatusCode()} to A's grant holder.");
    }
});

it('records only page visits while the grant holder walks every page of A, and shows nothing of B', function () {
    ['a' => $a, 'b' => $b, 'support' => $support] = twoOrganizations();
    $markers = organizationBMarkers($b);
    $before = withinOrganization($a['organization'], fn () => AuditEntry::query()->max('id')) ?? 0;

    foreach (organizationRoutes(routeParameterFixtures()) as ['name' => $name, 'method' => $method, 'route' => $route]) {
        if ($method !== 'GET') {
            continue;
        }

        $response = $this->actingAs($support)->get(routeUrl($route, $a, $a));

        expect($response->getStatusCode())->toBeIn([200, 403], "GET {$name} answered {$response->getStatusCode()} to the grant holder.");

        foreach ($markers as $marker) {
            expect((string) $response->getContent())->not->toContain($marker, "GET {$name} showed organization B's \"{$marker}\".");
        }
    }

    $written = withinOrganization($a['organization'], fn () => AuditEntry::query()->where('id', '>', $before)->get());

    expect($written)->not->toBeEmpty()
        ->and($written->pluck('action')->unique()->values()->all())->toBe([AuditAction::SupportPageViewed->value])
        ->and($written->pluck('support_grant_id')->unique()->values()->all())->toBe([$a['activeGrant']->id]);
});

it('refuses every change to A and changes nothing', function () {
    ['a' => $a, 'support' => $support] = twoOrganizations();
    $snapshot = fn (): array => withinOrganization($a['organization'], fn () => [
        $a['organization']->fresh()->only(['name', 'timezone', 'locale', 'logo_media_file_id', 'status']),
        $a['organization']->memberships()->orderBy('id')->get(['user_id', 'status'])->toArray(),
        DB::table('model_has_roles')->where('organization_id', $a['organization']->id)->orderBy('model_id')->orderBy('role_id')->get()->map(fn ($row) => (array) $row)->all(),
        DB::table('roles')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'name'])->map(fn ($row) => (array) $row)->all(),
        $a['organization']->invitations()->orderBy('id')->get(['id', 'expires_at'])->toArray(),
        $a['member']->fresh()->only(['mobile', 'password']),
        DB::table('academic_periods')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'name'])->map(fn ($row) => (array) $row)->all(),
        DB::table('support_grants')->where('organization_id', $a['organization']->id)->orderBy('id')->get(['id', 'status', 'ends_at'])->map(fn ($row) => (array) $row)->all(),
    ]);
    $before = $snapshot();

    foreach (organizationRoutes(routeParameterFixtures()) as ['name' => $name, 'method' => $method, 'route' => $route]) {
        if ($method === 'GET') {
            continue;
        }

        $response = $this->actingAs($support)->call($method, routeUrl($route, $a, $a), [
            'name' => 'Taken over', 'role' => $a['role']->public_id, 'note' => 'x',
            'mobile' => '01799999999', 'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', 'grades_close_on' => '2027-07-15',
            'password' => 'Changed-Pass-123', 'password_confirmation' => 'Changed-Pass-123',
        ]);

        expect($response->getStatusCode())->toBe(403, "{$method} {$name} answered {$response->getStatusCode()} to the grant holder.");
    }

    expect($snapshot())->toBe($before)
        ->and(withinOrganization($a['organization'], fn () => AuditEntry::query()->where('action', AuditAction::SupportChangeRefused->value)->count()))->toBeGreaterThan(0);
});

it('keeps member names out of the console pages', function () {
    ['a' => $a, 'b' => $b, 'support' => $support] = twoOrganizations();

    foreach ([route('platform.organizations.index'), route('platform.support.index')] as $url) {
        $content = (string) $this->actingAs($support)->get($url)->assertOk()->getContent();

        foreach ([$a['owner']->name, $a['member']->name, $b['owner']->name, $b['member']->name, $a['owner']->mobile, $b['supportGrant']->reason] as $marker) {
            expect($content)->not->toContain($marker, "{$url} showed \"{$marker}\".");
        }
    }
});
