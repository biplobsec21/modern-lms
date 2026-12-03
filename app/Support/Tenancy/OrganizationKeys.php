<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Support\Str;

/**
 * Keys and paths for organization data (TEN-07, TEN-08). Every cache, lock
 * and rate-limit key for organization data, and every stored file path,
 * starts with the current organization, and stored file names are generated,
 * never taken from what a person uploaded.
 */
final class OrganizationKeys
{
    public function __construct(private readonly CurrentOrganization $current) {}

    public function cache(string $name): string
    {
        return $this->prefixed('cache', $name);
    }

    public function lock(string $name): string
    {
        return $this->prefixed('lock', $name);
    }

    public function rateLimit(string $name): string
    {
        return $this->prefixed('limit', $name);
    }

    /**
     * A new, generated path under the organization's own folder, for example
     * organizations/01J.../evidence/01J....pdf.
     */
    public function storagePath(string $folder, string $extension): string
    {
        $folder = trim(Str::slug(str_replace('/', '-', $folder)), '-');
        $extension = strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', $extension));

        return sprintf(
            'organizations/%s/%s/%s%s',
            $this->current->get()->public_id,
            $folder === '' ? 'files' : $folder,
            Str::lower((string) Str::ulid()),
            $extension === '' ? '' : ".{$extension}",
        );
    }

    private function prefixed(string $kind, string $name): string
    {
        return "org:{$this->current->get()->public_id}:{$kind}:{$name}";
    }
}
