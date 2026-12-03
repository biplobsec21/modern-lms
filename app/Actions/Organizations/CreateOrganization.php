<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Organizations\InvalidOrganizationName;
use App\Domain\Organizations\OrganizationNaming;
use App\Domain\Organizations\OrganizationSlugs;
use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Provision a new organization with its owner. Operator-only (ORG-01): the
 * `lms:create-admin` command now, the platform console later. There is no
 * web route that reaches this action.
 */
class CreateOrganization
{
    public function __construct(
        private readonly OrganizationNaming $naming,
        private readonly OrganizationSlugs $slugs,
    ) {}

    /**
     * @throws InvalidOrganizationName
     */
    public function handle(User $owner, string $name): Organization
    {
        $name = $this->naming->normalize($name);

        $this->naming->assertAcceptable($name);

        return DB::transaction(function () use ($owner, $name): Organization {
            $organization = Organization::query()->create([
                'name' => $name,
                'slug' => $this->slugs->forNewOrganization($name),
            ]);

            $organization->addMember($owner, OrganizationRole::Owner);

            $owner->rememberOrganization($organization);

            return $organization;
        });
    }
}
