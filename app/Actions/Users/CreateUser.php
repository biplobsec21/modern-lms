<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Access\AccessDenied;
use App\Domain\Users\EmailAddressTaken;
use App\Domain\Users\MobileNumberTaken;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\AuditAction;
use App\Events\Users\UserCreated;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Guard;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    use TranslatesUniqueViolations;

    public function __construct(
        private readonly Guard $guard,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Create a user in the actor's organization with a temporary password.
     *
     * The caller authorizes the actor; this action enforces the business
     * rules. The new user belongs only to the given organization and must
     * choose their own password at first sign-in. The first role must be one
     * the actor may grant (ROL-06).
     *
     * @throws NotAMemberOfOrganization
     * @throws AccessDenied
     * @throws MobileNumberTaken
     * @throws EmailAddressTaken
     */
    public function handle(User $actor, Organization $organization, CreateUserData $data): User
    {
        if ($actor->activeMembershipIn($organization) === null) {
            throw NotAMemberOfOrganization::actor();
        }

        $this->guard->assertCanGrant($actor, $organization, $data->role);

        $email = $data->email === null || trim($data->email) === '' ? null : trim($data->email);

        return $this->translatingUniqueViolations(fn (): User => DB::transaction(function () use ($actor, $organization, $data, $email): User {
            if (User::query()->where('mobile', $data->mobile->e164())->exists()) {
                throw MobileNumberTaken::byAnotherAccount();
            }

            if ($email !== null && User::query()->where('email', $email)->exists()) {
                throw EmailAddressTaken::byAnotherAccount();
            }

            $user = new User([
                'name' => $data->name,
                'mobile' => $data->mobile->e164(),
                'email' => $email,
                'password' => $data->temporaryPassword,
                'current_organization_id' => $organization->id,
            ]);

            $user->forceFill([
                'must_change_password' => true,
                'mobile_verified_at' => null,
            ])->save();

            $organization->addMember($user, $data->role);

            $this->audit->record($organization, AuditAction::UserCreated, AuditSubject::for($user), AuditChanges::between([], [
                'name' => $user->name,
                'mobile' => $user->mobile,
                'email' => $user->email,
                'role' => $data->role->name,
            ]), actor: $actor);

            UserCreated::dispatch($user->id, $organization->id, $actor->id, $data->role->name);

            return $user;
        }));
    }
}
