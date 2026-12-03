<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation rules for organization-owned tables, already confined to the
 * current organization (TEN-05). Plain Rule::exists() / Rule::unique() on a
 * tenant table would look across organizations; the isolation suite fails
 * when anything else validates against a tenant table.
 */
final class OrganizationRules
{
    public function __construct(private readonly CurrentOrganization $current) {}

    /**
     * The value names a record of the current organization (by public id by
     * default). A record of another organization is "not found".
     */
    public function exists(string $table, string $column = 'public_id'): Exists
    {
        return (new Exists($table, $column))->where('organization_id', $this->current->id());
    }

    /**
     * The value is not yet used within the current organization.
     */
    public function unique(string $table, string $column): Unique
    {
        return (new Unique($table, $column))->where('organization_id', $this->current->id());
    }
}
