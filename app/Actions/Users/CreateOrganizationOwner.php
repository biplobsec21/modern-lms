<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Actions\Organizations\CreateOrganization;
use App\Domain\Identity\MobileNumber;
use App\Domain\Organizations\InvalidOrganizationName;
use App\Domain\Organizations\OrganizationNaming;
use App\Domain\Users\EmailAddressTaken;
use App\Domain\Users\MobileNumberTaken;
use App\Enums\AuditAction;
use App\Enums\SystemRole;
use App\Events\Users\UserCreated;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

class CreateOrganizationOwner
{
    use TranslatesUniqueViolations;

    public function __construct(
        private readonly CreateOrganization $createOrganization,
        private readonly OrganizationNaming $naming,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Create an organization together with its first administrator (the owner).
     *
     * Called by the lms:create-admin command (no acting user: the system) and
     * by a platform administrator in the console (the signed-in person is the
     * actor) (ORG-01). The owner must choose their own password at first
     * sign-in.
     *
     * @throws InvalidOrganizationName
     * @throws MobileNumberTaken
     * @throws EmailAddressTaken
     */
    public function handle(
        string $name,
        MobileNumber $mobile,
        string $organizationName,
        #[SensitiveParameter] string $temporaryPassword,
        ?string $email = null,
    ): User {
        $organizationName = $this->naming->normalize($organizationName);

        $this->naming->assertAcceptable($organizationName);

        return $this->translatingUniqueViolations(fn (): User => DB::transaction(function () use ($name, $mobile, $organizationName, $temporaryPassword, $email): User {
            if (User::query()->where('mobile', $mobile->e164())->exists()) {
                throw MobileNumberTaken::byAnotherAccount();
            }

            $user = new User([
                'name' => $name,
                'mobile' => $mobile->e164(),
                'email' => $email,
                'password' => $temporaryPassword,
            ]);

            $user->forceFill([
                'must_change_password' => true,
                'mobile_verified_at' => null,
            ])->save();

            $organization = $this->createOrganization->handle($user, $organizationName);

            $this->audit->record($organization, AuditAction::UserCreated, AuditSubject::for($user), AuditChanges::between([], [
                'name' => $user->name,
                'mobile' => $user->mobile,
                'email' => $user->email,
                'role' => SystemRole::Owner,
            ]));

            UserCreated::dispatch($user->id, $organization->id, null, SystemRole::Owner->value);

            return $user;
        }));
    }
}
