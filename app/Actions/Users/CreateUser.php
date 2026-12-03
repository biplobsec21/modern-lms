<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Domain\Users\EmailAddressTaken;
use App\Domain\Users\MobileNumberTaken;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleAssignment;
use App\Domain\Users\RoleNotAssignable;
use App\Events\Users\UserCreated;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    use TranslatesUniqueViolations;

    public function __construct(private readonly RoleAssignment $roles) {}

    /**
     * Create a user in the actor's organization with a temporary password.
     *
     * The caller authorizes the actor; this action enforces the business
     * rules. The new user belongs only to the given organization and must
     * choose their own password at first sign-in.
     *
     * @throws NotAMemberOfOrganization
     * @throws RoleNotAssignable
     * @throws MobileNumberTaken
     * @throws EmailAddressTaken
     */
    public function handle(User $actor, Team $team, CreateUserData $data): User
    {
        $actorRole = $actor->teamRole($team) ?? throw NotAMemberOfOrganization::actor();

        $this->roles->assertCanAssign($actorRole, $data->role);

        $email = $data->email === null || trim($data->email) === '' ? null : trim($data->email);

        return $this->translatingUniqueViolations(fn (): User => DB::transaction(function () use ($actor, $team, $data, $email): User {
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
                'current_team_id' => $team->id,
            ]);

            $user->forceFill([
                'must_change_password' => true,
                'mobile_verified_at' => null,
            ])->save();

            $team->memberships()->create([
                'user_id' => $user->id,
                'role' => $data->role,
            ]);

            UserCreated::dispatch($user->id, $team->id, $actor->id, $data->role->value);

            return $user;
        }));
    }
}
