<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Identity\MobileNumber;
use App\Domain\Users\CannotCorrectMobile;
use App\Domain\Users\MobileNumberTaken;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleAssignment;
use App\Enums\AuditAction;
use App\Events\Users\UserMobileCorrected;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class CorrectUserMobile
{
    use TranslatesUniqueViolations;

    public function __construct(
        private readonly RoleAssignment $roles,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Correct the mobile number of a user who has never signed in.
     *
     * The caller authorizes the actor; this action enforces the business rules.
     *
     * @throws NotAMemberOfOrganization
     * @throws CannotCorrectMobile
     * @throws MobileNumberTaken
     */
    public function handle(User $actor, Organization $organization, User $target, MobileNumber $mobile): User
    {
        $actorRole = $actor->organizationRole($organization) ?? throw NotAMemberOfOrganization::actor();
        $targetRole = $target->organizationRole($organization) ?? throw NotAMemberOfOrganization::user();

        if (! $actor->is($target) && $this->roles->outranks($targetRole, $actorRole)) {
            throw CannotCorrectMobile::userOutranksYou();
        }

        return $this->translatingUniqueViolations(fn (): User => DB::transaction(function () use ($actor, $organization, $target, $mobile): User {
            $user = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($user->first_signed_in_at !== null) {
                throw CannotCorrectMobile::alreadySignedIn();
            }

            if ($user->mobile === $mobile->e164()) {
                return $user;
            }

            if (User::query()->where('mobile', $mobile->e164())->whereKeyNot($user->id)->exists()) {
                throw MobileNumberTaken::byAnotherAccount();
            }

            $previousMobile = $user->mobile;

            $user->forceFill([
                'mobile' => $mobile->e164(),
                'mobile_verified_at' => null,
            ])->save();

            $this->audit->record(
                $organization,
                AuditAction::UserMobileCorrected,
                AuditSubject::for($user),
                AuditChanges::between(['mobile' => $previousMobile], ['mobile' => $user->mobile]),
                actor: $actor,
            );

            UserMobileCorrected::dispatch($organization->id, $user->id, $actor->id);

            return $user;
        }));
    }
}
