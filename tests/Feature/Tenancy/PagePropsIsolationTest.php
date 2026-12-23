<?php

declare(strict_types=1);

/*
 * Page data never carries another organization's identifiers or names, and
 * never an internal numeric id (TEN-10, TEN-11).
 */

use App\Domain\RichText\DocumentImages;
use App\Domain\RichText\DocumentText;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/Support.php';

pest()->group('isolation');

beforeEach(fn () => $this->withoutVite());

/**
 * The paths of every GET page under /{organization}/ for one side of the
 * fixture, with child parameters filled from that same side.
 *
 * @param  array<string, mixed>  $side
 * @return array<string, string>
 */
function organizationPages(array $side): array
{
    $fill = [
        'organization' => $side['organization']->slug,
        'user' => $side['member']->public_id,
        'invitation' => $side['invitation']->public_id,
        'role' => $side['role']->public_id,
        'period' => $side['period']->public_id,
        'course' => $side['course']->public_id,
        'category' => $side['category']->public_id,
        'module' => $side['module']->public_id,
        'lesson' => $side['lesson']->public_id,
        'version' => $side['version']->public_id,
        'versionLesson' => $side['versionLesson']->public_id,
        'revision' => $side['revision']->public_id,
        'program' => $side['program']->public_id,
        'resource' => $side['resource']->public_id,
    ];

    $pages = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (! str_starts_with($route->uri(), '{organization}') || ! in_array('GET', $route->methods(), true)) {
            continue;
        }

        // File downloads are not pages; FileIsolationTest covers them.
        if (in_array('file', $route->parameterNames(), true)) {
            continue;
        }

        // The lesson editor's image status answers in JSON, not as a page;
        // RouteIsolationTest asks it for another organization's image.
        if ($route->getName() === 'organization.courses.lesson-images.index') {
            continue;
        }

        $pages[$route->getName()] = route($route->getName(), array_intersect_key($fill, array_flip($route->parameterNames())), absolute: false);
    }

    return $pages;
}

/**
 * Paths to keys named "id" that hold an integer, anywhere in the data.
 *
 * @return list<string>
 */
function integerIdKeys(mixed $data, string $path = ''): array
{
    if (! is_array($data)) {
        return [];
    }

    $found = [];

    foreach ($data as $key => $value) {
        $here = $path === '' ? (string) $key : "{$path}.{$key}";

        if ($key === 'id' && is_int($value)) {
            $found[] = $here;
        }

        $found = [...$found, ...integerIdKeys($value, $here)];
    }

    return $found;
}

it('shows organization B\'s pages without anything of organization A', function (string $viewer) {
    ['a' => $a, 'b' => $b] = twoOrganizations();

    $foreign = [
        $a['organization']->slug, $a['organization']->public_id, $a['organization']->name,
        $a['branch']->public_id, $a['branch']->name, $a['invitation']->code, $a['invitation']->public_id, $a['invitation']->mobile,
        $a['period']->public_id, $a['period']->name,
        $a['file']->public_id, $a['file']->original_name, $a['file']->path,
        $a['course']->public_id, $a['course']->title, $a['course']->code,
        $a['category']->public_id, $a['category']->name,
        $a['program']->public_id, $a['program']->title, $a['program']->code,
        $a['module']->public_id, $a['module']->title,
        $a['lesson']->public_id, $a['lesson']->title, DocumentText::of($a['lesson']->body), $a['lesson']->instructor_guidance,
        $a['image']->public_id, $a['image']->original_name, $a['image']->path, DocumentImages::parts($a['lesson']->body)[0]['alt'],
        $a['version']->public_id, $a['version']->note, $a['versionLesson']->public_id, $a['revision']->public_id,
        $a['resource']->public_id, $a['resource']->title, $a['resource']->author, $a['resource']->description, $a['resource']->rights_note,
        $a['resourceVersion']->note, $a['resourceVersion']->identifier, $a['resourceFiles'][0]->original_name, $a['resourceFiles'][1]->original_name,
        $a['resourceFiles'][0]->public_id, $a['resourceFiles'][1]->public_id,
    ];

    foreach (['owner', 'admin', 'member'] as $person) {
        array_push($foreign, $a[$person]->public_id, $a[$person]->name, $a[$person]->mobile);
    }

    $pages = organizationPages($b);

    expect($pages)->toHaveKeys(['dashboard', 'organization.settings.edit', 'users.index', 'users.create', 'users.edit']);

    foreach ($pages as $name => $path) {
        $response = $this->actingAs($b[$viewer])->get($path);

        if ($response->getStatusCode() === 403) {
            continue; // This viewer may not open the page at all.
        }

        $response->assertOk();

        $props = $response->inertiaProps();
        $json = json_encode($props, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($foreign as $value) {
            expect(str_contains($json, $value))->toBeFalse("Page [{$name}] shows organization A's value [{$value}] to B's {$viewer}.");
        }

        expect(integerIdKeys($props))->toBe([], "Page [{$name}] carries internal numeric ids.");
    }
})->with(['owner', 'admin', 'member']);

it('names a logo in page data only by slug, public identifier and signature', function () {
    ['b' => $b] = twoOrganizations();

    $props = $this->actingAs($b['member'])
        ->get(route('dashboard', ['organization' => $b['organization']->slug]))
        ->inertiaProps();
    $logoUrl = $props['currentOrganization']['logoUrl'];

    expect($logoUrl)->toMatch('#^http://[^/]+/'.preg_quote($b['organization']->slug, '#').'/files/'.$b['file']->public_id.'\?expires=\d+&signature=[0-9a-f]{64}$#')
        ->and($logoUrl)->not->toContain($b['file']->path)
        ->and($logoUrl)->not->toContain('/'.$b['file']->id.'?');
});
