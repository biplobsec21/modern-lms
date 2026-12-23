<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;

/**
 * Who may see and change an organization's resource library (RES-01).
 *
 * Three permissions, checked through Access, which asks for an active
 * membership first (ROL-08): "view the resource library" opens the library
 * and its files; "add resources" lets a person add a resource and change
 * one they added; "manage resources" covers every resource. A resource of
 * another organization is never allowed.
 *
 * Whether an archived resource may be changed is a rule of the resource,
 * not of the person, and is checked by the Actions.
 */
class LibraryResourcePolicy
{
    public function __construct(private readonly Access $access) {}

    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ViewResources, $organization);
    }

    public function view(User $user, LibraryResource $resource, Organization $organization): bool
    {
        return $this->within($resource, $organization) && $this->access->allows($user, Permission::ViewResources, $organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::AuthorResources, $organization)
            || $this->access->allows($user, Permission::ManageResources, $organization);
    }

    /**
     * Change the details, supersede, archive, restore or delete: a holder
     * of "manage resources", or a holder of "add resources" on a resource
     * they added.
     */
    public function update(User $user, LibraryResource $resource, Organization $organization): bool
    {
        if (! $this->within($resource, $organization)) {
            return false;
        }

        return $this->access->allows($user, Permission::ManageResources, $organization)
            || ($resource->added_by === $user->id && $this->access->allows($user, Permission::AuthorResources, $organization));
    }

    public function supersede(User $user, LibraryResource $resource, Organization $organization): bool
    {
        return $this->update($user, $resource, $organization);
    }

    public function archive(User $user, LibraryResource $resource, Organization $organization): bool
    {
        return $this->update($user, $resource, $organization);
    }

    public function restore(User $user, LibraryResource $resource, Organization $organization): bool
    {
        return $this->update($user, $resource, $organization);
    }

    public function delete(User $user, LibraryResource $resource, Organization $organization): bool
    {
        return $this->update($user, $resource, $organization);
    }

    private function within(LibraryResource $resource, Organization $organization): bool
    {
        return $resource->organization_id === $organization->id;
    }
}
