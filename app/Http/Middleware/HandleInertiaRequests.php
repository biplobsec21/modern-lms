<?php

namespace App\Http\Middleware;

use App\Data\UserOrganization;
use App\Enums\Feature;
use App\Enums\Permission;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\SupportVisit;
use App\Support\Features\Features;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\UserOrganizations;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Language codes that are written right-to-left.
     *
     * @var list<string>
     */
    private const RTL_LANGUAGES = ['ar', 'dv', 'fa', 'he', 'ku', 'ps', 'sd', 'ug', 'ur', 'yi'];

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $locale = app()->getLocale();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? $this->authUser($user) : null,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentOrganization' => fn () => $user ? $this->currentOrganization($request, $user) : null,
            // Permission keys held in the current organization, for showing
            // navigation and controls only; every action is authorized again
            // on the server (ROL-08).
            'permissions' => fn () => $user ? $this->permissions($request, $user) : [],
            // Keys of the optional modules that are on in the current
            // organization (ORG-11), for showing navigation and controls
            // only; a module's routes refuse on their own while it is off.
            'features' => fn () => $user ? $this->features($request, $user) : [],
            // Set while platform staff look in under a support grant (PRV-16):
            // the persistent read-only banner reads it.
            'supportVisit' => fn () => $this->supportVisit(),
            'organizations' => fn () => $user
                ? app(UserOrganizations::class)->activeFor($user)->map(fn (Organization $organization) => $user->toUserOrganization($organization))->values()
                : [],
            'locale' => $locale,
            'direction' => $this->direction($locale),
            // Interface strings for the active locale only. A "once" prop is sent on the
            // first response and then kept by the client, so later visits do not carry it
            // again; the locale in the key makes a locale change fetch the new strings.
            'translations' => Inertia::once(fn (): array => $this->translations($locale))
                ->as("translations.{$locale}"),
        ];
    }

    /**
     * The signed-in user as the pages see it: an explicit list of fields,
     * never the whole model, and never a secret.
     *
     * @return array{
     *     publicId: string,
     *     name: string,
     *     mobile: string,
     *     email: string|null,
     *     email_verified_at: string|null,
     *     mobile_verified_at: string|null,
     *     must_change_password: bool,
     *     two_factor_enabled: bool,
     *     platformRole: string|null,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    private function authUser(User $user): array
    {
        return [
            'publicId' => $user->public_id,
            'name' => $user->name,
            'mobile' => $user->mobile,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at?->toJSON(),
            'mobile_verified_at' => $user->mobile_verified_at?->toJSON(),
            'must_change_password' => (bool) $user->must_change_password,
            'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
            'platformRole' => $user->platform_role?->value,
            'created_at' => $user->created_at?->toJSON(),
            'updated_at' => $user->updated_at?->toJSON(),
        ];
    }

    /**
     * @return list<string>
     */
    private function permissions(Request $request, User $user): array
    {
        $organization = $this->organization($request, $user);

        return $organization === null ? [] : array_map(
            fn (Permission $permission) => $permission->value,
            app(Access::class)->permissionsIn($user, $organization),
        );
    }

    /**
     * @return list<string>
     */
    private function features(Request $request, User $user): array
    {
        $organization = $this->organization($request, $user);

        return $organization === null ? [] : array_map(
            fn (Feature $feature) => $feature->value,
            app(Features::class)->enabledFor($organization),
        );
    }

    /**
     * @return array{grant: string, organizationName: string, timezone: string, endsAt: string|null, requester: string}|null
     */
    private function supportVisit(): ?array
    {
        $grant = app(SupportVisit::class)->grant();
        $organization = app(CurrentOrganization::class)->getOrNull();

        if ($grant === null || $organization === null) {
            return null;
        }

        return [
            'grant' => $grant->public_id,
            'organizationName' => $organization->name,
            'timezone' => $organization->timezone,
            'endsAt' => $grant->ends_at?->toJSON(),
            'requester' => $grant->requester->name,
        ];
    }

    private function organization(Request $request, User $user): ?Organization
    {
        return app(CurrentOrganization::class)->getOrNull()
            ?? app(UserOrganizations::class)->fromSession($user, $request->session()->get(ResolveOrganization::SESSION_KEY));
    }

    /**
     * The organization the shared navigation shows. Inside /{organization}/
     * it is the one ResolveOrganization selected; elsewhere (account
     * settings) it is the session's organization, but only after the
     * membership is checked again (TEN-09).
     */
    private function currentOrganization(Request $request, User $user): ?UserOrganization
    {
        $organization = $this->organization($request, $user);

        return $organization ? $user->toUserOrganization($organization) : null;
    }

    /**
     * Text direction for a locale such as "en", "bn" or "ar_EG".
     */
    private function direction(string $locale): string
    {
        $language = strtolower((string) preg_replace('/[-_].*$/', '', $locale));

        return in_array($language, self::RTL_LANGUAGES, true) ? 'rtl' : 'ltr';
    }

    /**
     * Interface strings from lang/{locale}.json, layered over the fallback
     * locale so an untranslated key still shows readable text.
     *
     * @return array<string, string>
     */
    private function translations(string $locale): array
    {
        $fallback = (string) config('app.fallback_locale', 'en');

        return [
            ...$this->translationFile($fallback),
            ...($locale === $fallback ? [] : $this->translationFile($locale)),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function translationFile(string $locale): array
    {
        if (preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8})*$/', $locale) !== 1) {
            return [];
        }

        $path = lang_path("{$locale}.json");

        if (! is_file($path)) {
            return [];
        }

        $lines = json_decode((string) file_get_contents($path), true);

        if (! is_array($lines)) {
            return [];
        }

        return array_filter(
            $lines,
            fn (mixed $line, mixed $key): bool => is_string($line) && is_string($key),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
