<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Access\AccessDenied;
use App\Domain\Identity\MobileNumber;
use App\Domain\Users\CannotCorrectMobile;
use App\Domain\Users\MobileNumberTaken;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\AuditAction;
use App\Events\Users\UserMobileCorrected;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Guard;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Auth\UserSessions;
use App\Support\Tenancy\AccountOwnership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CorrectUserMobile
{
    use TranslatesUniqueViolations;

    public function __construct(
        private readonly Guard $guard,
        private readonly AccountOwnership $ownership,
        private readonly UserSessions $sessions,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Correct the mobile number of a user who has never signed in.
     *
     * The caller authorizes the actor; this action enforces the business
     * rules: never your own account, never someone holding a permission you
     * lack (ROL-06), and only an account that is the organization's alone
     * (ACC-03).
     *
     * @throws AccessDenied
     * @throws NotAMemberOfOrganization
     * @throws CannotCorrectMobile
     * @throws MobileNumberTaken
     */
    public function handle(User $actor, Organization $organization, User $target, MobileNumber $mobile): User
    {
        $this->guard->assertCanManage($actor, $organization, $target);

        return $this->translatingUniqueViolations(fn (): User => DB::transaction(function () use ($actor, $organization, $target, $mobile): User {
            $user = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

            $this->ownership->assertSoleTo($user, $organization);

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
                'remember_token' => Str::random(60),
            ])->save();

            $this->sessions->end($user->id);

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
