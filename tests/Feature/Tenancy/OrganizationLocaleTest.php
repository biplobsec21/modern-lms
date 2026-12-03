<?php

declare(strict_types=1);

/*
 * The organization's default language on its pages (ORG-02, ORG-03): the
 * address organization, then the session's for account pages, then the
 * platform default. Never the language of an organization the person may
 * not enter.
 */

use App\Enums\MembershipStatus;
use App\Enums\SystemRole;
use App\Http\Middleware\ResolveOrganization;
use App\Models\Organization;
use App\Models\User;

pest()->group('isolation');

beforeEach(function () {
    $this->withoutVite();
    config(['app.locale' => 'en']);
    app()->setLocale('en');
});

function bangla(string $key): string
{
    /** @var array<string, string> $lines */
    $lines = json_decode((string) file_get_contents(lang_path('bn.json')), true);

    return $lines[$key];
}

/**
 * @return array{user: User, bangla: Organization, english: Organization}
 */
function bilingualMember(): array
{
    $user = User::factory()->create();
    $bangla = Organization::factory()->create(['locale' => 'bn']);
    $english = Organization::factory()->create(['locale' => 'en']);
    $bangla->addMember($user, SystemRole::Owner);
    $english->addMember($user, SystemRole::Owner);

    return ['user' => $user, 'bangla' => $bangla, 'english' => $english];
}

it('shows a Bangla organization\'s pages and messages in Bangla', function () {
    ['user' => $user, 'bangla' => $organization] = bilingualMember();

    $this->actingAs($user)
        ->get(route('dashboard', $organization))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('locale', 'bn')
            ->where('translations.Dashboard', bangla('Dashboard')));

    $this->actingAs($user)
        ->patch(route('organization.settings.update', $organization), profileForm($organization, ['contact_email' => 'office@example.com']))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => bangla('Organization updated.')]);
});

it('confirms a language change in the language just chosen', function (string $from, string $to, Closure $message) {
    ['user' => $user, 'english' => $organization] = bilingualMember();
    $organization->forceFill(['locale' => $from])->save();

    $this->actingAs($user)
        ->patch(route('organization.settings.update', $organization), profileForm($organization, ['locale' => $to]))
        ->assertInertiaFlash('toast.message', $message());
})->with([
    'English to Bangla' => ['en', 'bn', fn () => bangla('Organization updated.')],
    'Bangla to English' => ['bn', 'en', fn () => 'Organization updated.'],
]);

it('switches to English in an English organization', function () {
    ['user' => $user, 'bangla' => $bangla, 'english' => $english] = bilingualMember();

    $this->actingAs($user)->get(route('dashboard', $bangla))->assertInertia(fn ($page) => $page->where('locale', 'bn'));

    $this->actingAs($user)
        ->get(route('dashboard', $english))
        ->assertInertia(fn ($page) => $page->where('locale', 'en')->where('translations.Dashboard', 'Dashboard'));
});

it('follows the session\'s organization on account pages', function () {
    ['user' => $user, 'bangla' => $organization] = bilingualMember();

    $this->actingAs($user)
        ->withSession([ResolveOrganization::SESSION_KEY => $organization->id])
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

it('uses the platform default on the sign-in page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('locale', 'en'));
});

it('ignores a session organization the person may no longer enter', function () {
    ['user' => $user, 'bangla' => $organization] = bilingualMember();
    withinOrganization($organization, fn () => $organization->memberships()->where('user_id', $user->id)->update(['status' => MembershipStatus::Suspended->value]));

    $this->actingAs($user)
        ->withSession([ResolveOrganization::SESSION_KEY => $organization->id])
        ->get(route('profile.edit'))
        ->assertInertia(fn ($page) => $page->where('locale', 'en'));
});

it('never answers in the language of an organization the person may not enter', function (string $who) {
    $organization = Organization::factory()->create(['locale' => 'bn']);
    $user = User::factory()->inOrganization()->create();

    if ($who === 'suspended member') {
        $organization->addMember($user, SystemRole::Teacher, MembershipStatus::Suspended);
    }

    $this->actingAs($user)->get(route('dashboard', $organization))->assertNotFound();

    expect(app()->getLocale())->toBe('en');
})->with(['outsider', 'suspended member']);

it('shares the organization\'s time zone and language with its pages', function () {
    ['user' => $user, 'bangla' => $organization] = bilingualMember();
    $organization->update(['timezone' => 'Asia/Kolkata']);

    $this->actingAs($user)
        ->get(route('dashboard', $organization))
        ->assertInertia(fn ($page) => $page
            ->where('currentOrganization.timezone', 'Asia/Kolkata')
            ->where('currentOrganization.locale', 'bn'));
});
