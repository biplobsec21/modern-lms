<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\Branch;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Two organizations, A and B, each with an owner, an administrator, a member,
 * a branch and a pending invitation, plus one person who belongs to both.
 * Names carry a random marker so a leak is easy to spot in page data.
 *
 * @return array{
 *     a: array{organization: Organization, owner: User, admin: User, member: User, branch: Branch, invitation: Invitation},
 *     b: array{organization: Organization, owner: User, admin: User, member: User, branch: Branch, invitation: Invitation},
 *     shared: User,
 * }
 */
function twoOrganizations(): array
{
    $build = function (string $label): array {
        $marker = Str::upper(Str::random(8));
        $organization = Organization::factory()->create(['name' => "{$label} Institute {$marker}"]);

        $people = [];

        foreach (['owner' => SystemRole::Owner, 'admin' => SystemRole::Administrator, 'member' => SystemRole::Learner] as $key => $role) {
            $people[$key] = User::factory()->create(['name' => "{$label} {$key} {$marker}"]);
            $organization->addMember($people[$key], $role);
            $people[$key]->rememberOrganization($organization);
        }

        // A custom role of this organization, held by its member.
        $role = customRole($organization, "{$label} Auditor {$marker}", [Permission::ViewAudit]);
        grantRole($people['member'], $organization, $role);

        return [
            'organization' => $organization,
            ...$people,
            'role' => $role,
            'branch' => Branch::factory()->create(['organization_id' => $organization->id, 'name' => "{$label} Branch {$marker}"]),
            'period' => AcademicPeriod::factory()->create(['organization_id' => $organization->id, 'name' => "{$label} Intake {$marker}"]),
            'invitation' => Invitation::factory()->create([
                'organization_id' => $organization->id,
                'invited_by' => $people['owner']->id,
                'invitee_id' => User::factory()->create(['name' => "{$label} Invitee {$marker}"])->id,
            ]),
        ];
    };

    $a = $build('Alpha');
    $b = $build('Bravo');

    $shared = User::factory()->create(['name' => 'Shared Person']);
    $a['organization']->addMember($shared, SystemRole::Learner);
    $b['organization']->addMember($shared, SystemRole::Learner);

    return ['a' => $a, 'b' => $b, 'shared' => $shared];
}
