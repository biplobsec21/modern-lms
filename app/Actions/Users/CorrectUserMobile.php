<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Identity\MobileNumber;
use App\Domain\Users\CannotCorrectMobile;
use App\Domain\Users\MobileNumberTaken;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleAssignment;
use App\Events\Users\UserMobileCorrected;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CorrectUserMobile
{
    use TranslatesUniqueViolations;

    public function __construct(private readonly RoleAssignment $roles) {}

    /**
     * Correct the mobile number of a user who has never signed in.
     *
     * The caller authorizes the actor; this action enforces the business rules.
     *
     * @throws NotAMemberOfOrganization
     * @throws CannotCorrectMobile
     * @throws MobileNumberTaken
     */
    public function handle(User $actor, Team $team, User $target, MobileNumber $mobile): User
    {
        $actorRole = $actor->teamRole($team) ?? throw NotAMemberOfOrganization::actor();
        $targetRole = $target->teamRole($team) ?? throw NotAMemberOfOrganization::user();

        if (! $actor->is($target) && $this->roles->outranks($targetRole, $actorRole)) {
            throw CannotCorrectMobile::userOutranksYou();
        }

        return $this->translatingUniqueViolations(fn (): User => DB::transaction(function () use ($actor, $team, $target, $mobile): User {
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

            $user->forceFill([
                'mobile' => $mobile->e164(),
                'mobile_verified_at' => null,
            ])->save();

            UserMobileCorrected::dispatch($team->id, $user->id, $actor->id);

            return $user;
        }));
    }
}
