<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Actions\Teams\CreateTeam;
use App\Domain\Identity\MobileNumber;
use App\Domain\Teams\InvalidTeamName;
use App\Domain\Teams\TeamNaming;
use App\Domain\Users\MobileNumberTaken;
use App\Enums\TeamRole;
use App\Events\Users\UserCreated;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

class CreateOrganizationOwner
{
    use TranslatesUniqueViolations;

    public function __construct(
        private readonly CreateTeam $createTeam,
        private readonly TeamNaming $naming,
    ) {}

    /**
     * Create an organization together with its first administrator (the owner).
     *
     * Operator-only: there is no acting user. The owner must choose their own
     * password at first sign-in.
     *
     * @throws InvalidTeamName
     * @throws MobileNumberTaken
     */
    public function handle(
        string $name,
        MobileNumber $mobile,
        string $organizationName,
        #[SensitiveParameter] string $temporaryPassword,
    ): User {
        $organizationName = $this->naming->normalize($organizationName);

        $this->naming->assertAcceptable($organizationName);

        return $this->translatingUniqueViolations(fn (): User => DB::transaction(function () use ($name, $mobile, $organizationName, $temporaryPassword): User {
            if (User::query()->where('mobile', $mobile->e164())->exists()) {
                throw MobileNumberTaken::byAnotherAccount();
            }

            $user = new User([
                'name' => $name,
                'mobile' => $mobile->e164(),
                'password' => $temporaryPassword,
            ]);

            $user->forceFill([
                'must_change_password' => true,
                'mobile_verified_at' => null,
            ])->save();

            $team = $this->createTeam->handle($user, $organizationName);

            UserCreated::dispatch($user->id, $team->id, null, TeamRole::Owner->value);

            return $user;
        }));
    }
}
