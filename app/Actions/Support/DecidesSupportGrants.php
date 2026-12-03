<?php

declare(strict_types=1);

namespace App\Actions\Support;

use App\Domain\Support\SupportGrantRefused;
use App\Enums\SupportGrantState;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Platform\SupportGrants;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Checks shared by the owner's decisions on a grant (PRV-16).
 */
final class DecidesSupportGrants
{
    /**
     * Lock the grant and confirm the person may act on it as an owner.
     *
     * @throws AuthorizationException
     */
    public static function lockAsOwner(SupportGrants $grants, Access $access, User $owner, Organization $organization, SupportGrant $grant): SupportGrant
    {
        if ($grant->organization_id !== $organization->id) {
            throw (new ModelNotFoundException)->setModel(SupportGrant::class);
        }

        if (! $access->isOwner($owner, $organization)) {
            throw new AuthorizationException;
        }

        return $grants->lock($grant);
    }

    /**
     * Lock a grant that is still waiting for a decision.
     *
     * @throws AuthorizationException
     * @throws SupportGrantRefused
     */
    public static function lockPending(SupportGrants $grants, Access $access, User $owner, Organization $organization, SupportGrant $grant): SupportGrant
    {
        $grant = self::lockAsOwner($grants, $access, $owner, $organization, $grant);

        if ($grant->requested_by === $owner->id) {
            throw SupportGrantRefused::ownRequest();
        }

        return match ($grant->state()) {
            SupportGrantState::Pending => $grant,
            SupportGrantState::Lapsed => throw SupportGrantRefused::lapsed(),
            default => throw SupportGrantRefused::notPending(),
        };
    }
}
