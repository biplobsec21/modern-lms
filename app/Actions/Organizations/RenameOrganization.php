<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Organizations\InvalidOrganizationName;
use App\Domain\Organizations\OrganizationNaming;
use App\Enums\AuditAction;
use App\Events\Organizations\OrganizationRenamed;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class RenameOrganization
{
    public function __construct(
        private readonly OrganizationNaming $naming,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Rename an organization on behalf of the given user. The slug, and so
     * every address of the organization, stays as it is (TEN-02).
     *
     * The caller authorizes the actor; this action enforces the business rule.
     *
     * @throws InvalidOrganizationName
     */
    public function handle(User $actor, Organization $organization, string $name): Organization
    {
        $name = $this->naming->normalize($name);

        $this->naming->assertAcceptable($name);

        return DB::transaction(function () use ($actor, $organization, $name) {
            $organization = Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            if ($organization->name === $name) {
                return $organization;
            }

            $previousName = $organization->name;

            $organization->update(['name' => $name]);

            $this->audit->record(
                $organization,
                AuditAction::OrganizationRenamed,
                AuditSubject::for($organization),
                AuditChanges::between(['name' => $previousName], ['name' => $organization->name]),
                actor: $actor,
            );

            OrganizationRenamed::dispatch($organization->id, $actor->id, $previousName, $organization->name);

            return $organization;
        });
    }
}
