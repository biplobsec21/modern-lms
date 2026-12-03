<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Routing\Router;

/**
 * Words an organization slug may not be: the configured list plus the first
 * path segment of every registered route that is not itself the organization
 * parameter, so a new top-level page is reserved automatically (TEN-02).
 */
final class ReservedSlugs
{
    public function __construct(private readonly Router $router) {}

    /**
     * @return list<string>
     */
    public function all(): array
    {
        /** @var list<string> $configured */
        $configured = config('tenancy.reserved_slugs', []);

        $segments = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $first = explode('/', trim($route->uri(), '/'))[0];

            if ($first !== '' && ! str_starts_with($first, '{')) {
                $segments[] = strtolower($first);
            }
        }

        return array_values(array_unique([...array_map('strtolower', $configured), ...$segments]));
    }

    public function contains(string $slug): bool
    {
        return in_array(strtolower($slug), $this->all(), true);
    }
}
