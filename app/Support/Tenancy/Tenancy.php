<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Closure;

/**
 * The one approved way to work across organizations (TEN-05).
 *
 * Inside the callback the organization scope is lifted for every tenant
 * model. Only classes on the allow-list in tests/Arch/TenancyTest.php may
 * call it; the architecture tests fail for anyone else.
 */
final class Tenancy
{
    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function acrossOrganizations(Closure $callback): mixed
    {
        $current = app(CurrentOrganization::class);

        $current->enterCrossOrganization();

        try {
            return $callback();
        } finally {
            $current->leaveCrossOrganization();
        }
    }
}
