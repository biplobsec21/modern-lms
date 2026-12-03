<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\UserOrganizations;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the interface language of the request before any page data is
 * built (ORG-02, ORG-03):
 *
 * 1. the organization in the address, when the person may enter it;
 * 2. otherwise the organization their session points at (account pages);
 * 3. otherwise the platform default.
 *
 * Only organizations the person is an active member of count, so a "not
 * found" page never reveals another organization's language. A personal
 * language preference (ACC-06) will come before step 1.
 */
class SetLocale
{
    public function __construct(private readonly UserOrganizations $organizations) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->organization($request)?->locale;

        // Always set, so no language carries over from an earlier request
        // in a long-running process.
        if ($locale === null || ! array_key_exists($locale, config()->array('lms.locales'))) {
            $locale = config()->string('app.locale');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    private function organization(Request $request): ?Organization
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        $available = $this->organizations->activeFor($user);
        $inAddress = $request->route('organization');

        if ($inAddress !== null) {
            $slug = $inAddress instanceof Organization ? $inAddress->slug : $inAddress;

            return $available->firstWhere('slug', $slug);
        }

        $sessionId = $request->hasSession() ? $request->session()->get(ResolveOrganization::SESSION_KEY) : null;

        return is_numeric($sessionId) ? $available->firstWhere('id', (int) $sessionId) : null;
    }
}
