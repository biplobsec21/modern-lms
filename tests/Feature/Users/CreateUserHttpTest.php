<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Events\Users\UserCreated;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\UserOrganizations;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require_once __DIR__.'/Support.php';

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newUserForm(array $overrides = []): array
{
    return [
        'name' => 'Rahim Uddin',
        'mobile' => '01712345678',
        'email' => '',
        'role' => roleTemplate(SystemRole::Learner)->public_id,
        'password' => 'Temp-Pass-12345',
        ...$overrides,
    ];
}

it('lets an owner or administrator create a user who can sign in with the temporary password', function (string $actor) {
    Event::fake([UserCreated::class]);

    $organization = organizationWithStaff();
    $staff = $organization['organization'];

    $response = $this->actingAs($organization[$actor])
        ->post(route('users.store', ['organization' => $staff]), newUserForm(['role' => roleTemplate(SystemRole::Teacher)->public_id]));

    $response->assertRedirect(route('users.index', ['organization' => $staff]));
    $response->assertSessionHasNoErrors();
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'User created.']);

    // The temporary password is never sent back.
    expect(json_encode(session()->all()))->not->toContain('Temp-Pass-12345');

    $user = User::findByMobile('01712345678');

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Rahim Uddin')
        ->and($user->mobile)->toBe('+8801712345678')
        ->and($user->email)->toBeNull()
        ->and($user->must_change_password)->toBeTrue()
        ->and(heldRoleNames($user, $staff))->toBe(['teacher'])
        ->and(app(UserOrganizations::class)->activeFor($user)->count())->toBe(1)
        ->and(Hash::check('Temp-Pass-12345', $user->password))->toBeTrue();

    Auth::logout();

    expect(Auth::attempt(['mobile' => '+8801712345678', 'password' => 'Temp-Pass-12345']))->toBeTrue()
        ->and(Auth::id())->toBe($user->id);

    Event::assertDispatched(fn (UserCreated $event) => $event->userId === $user->id
        && $event->organizationId === $staff->id
        && $event->actorId === $organization[$actor]->id);
})->with(['owner', 'admin']);

it('accepts an optional email address', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    $this->actingAs($admin)
        ->post(route('users.store', ['organization' => $staff]), newUserForm(['email' => 'Rahim@Example.com']))
        ->assertSessionHasErrors('email');

    $this->actingAs($admin)
        ->post(route('users.store', ['organization' => $staff]), newUserForm(['email' => 'rahim@example.com']))
        ->assertSessionHasNoErrors();

    expect(User::findByMobile('01712345678')?->email)->toBe('rahim@example.com');
});

it('refuses a member without the administrator role and creates nothing', function () {
    Event::fake([UserCreated::class]);

    ['organization' => $staff, 'member' => $member] = organizationWithStaff();
    $before = User::count();

    $this->actingAs($member)
        ->post(route('users.store', ['organization' => $staff]), newUserForm())
        ->assertForbidden();

    // Refused before validation: invalid input does not turn the 403 into field errors.
    $this->actingAs($member)
        ->post(route('users.store', ['organization' => $staff]), [])
        ->assertForbidden();

    expect(User::count())->toBe($before);

    Event::assertNotDispatched(UserCreated::class);
});

it('refuses creating a user in another organization', function () {
    ['admin' => $admin] = organizationWithStaff();
    ['organization' => $otherOrganization] = organizationWithStaff('Other Org');
    $before = User::count();

    $this->actingAs($admin)
        ->post(route('users.store', ['organization' => $otherOrganization]), newUserForm())
        ->assertNotFound();

    expect(User::count())->toBe($before)
        ->and($otherOrganization->members()->count())->toBe(3);
});

it('ignores an organization or owner sent in the request body', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    ['organization' => $otherOrganization] = organizationWithStaff('Other Org');

    $this->actingAs($admin)
        ->post(route('users.store', ['organization' => $staff]), newUserForm([
            'organization_id' => $otherOrganization->id,
            'current_organization_id' => $otherOrganization->id,
            'must_change_password' => false,
        ]))
        ->assertSessionHasNoErrors();

    $user = User::findByMobile('01712345678');

    expect($user->current_organization_id)->toBe($staff->id)
        ->and($user->belongsToOrganization($otherOrganization))->toBeFalse()
        ->and($user->must_change_password)->toBeTrue();
});

it('gives a mobile field error when the number already belongs to an account, in any format', function (string $input) {
    Event::fake([UserCreated::class]);

    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    // The existing account is in another organization: numbers are unique across the platform.
    ['organization' => $otherOrganization] = organizationWithStaff('Other Org');
    organizationUser($otherOrganization, SystemRole::Learner, ['mobile' => '+8801712345678']);
    $before = User::count();

    $this->actingAs($admin)
        ->from(route('users.create', ['organization' => $staff]))
        ->post(route('users.store', ['organization' => $staff]), newUserForm(['mobile' => $input]))
        ->assertRedirect(route('users.create', ['organization' => $staff]))
        ->assertSessionHasErrors(['mobile' => 'This mobile number already belongs to an account.']);

    expect(User::count())->toBe($before);

    Event::assertNotDispatched(UserCreated::class);
})->with(['01712345678', '+8801712345678', '+880 1712-345678', '8801712345678', '01712 345 678']);

it('gives the same mobile field error when the number is taken between validation and insert', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    User::creating(function (User $user): void {
        DB::table('users')->insert(['name' => 'Raced', 'public_id' => (string) Str::ulid(), 'mobile' => $user->mobile, 'password' => 'x']);
    });

    $this->actingAs($admin)
        ->post(route('users.store', ['organization' => $staff]), newUserForm())
        ->assertSessionHasErrors(['mobile' => 'This mobile number already belongs to an account.']);

    expect(User::where('name', 'Rahim Uddin')->exists())->toBeFalse();
});

it('returns field errors for invalid input', function (array $overrides, string $field) {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    $overrides = array_map(fn (mixed $value) => $value instanceof Closure ? $value() : $value, $overrides);
    $before = User::count();

    $this->actingAs($admin)
        ->post(route('users.store', ['organization' => $staff]), newUserForm($overrides))
        ->assertSessionHasErrors($field);

    expect(User::count())->toBe($before);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'missing mobile' => [['mobile' => ''], 'mobile'],
    'not a mobile number' => [['mobile' => '12345'], 'mobile'],
    'foreign number' => [['mobile' => '+14155550100'], 'mobile'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'missing role' => [['role' => ''], 'role'],
    'owner role' => [['role' => fn () => roleTemplate(SystemRole::Owner)->public_id], 'role'],
    'role beyond the creator\'s permissions' => [['role' => fn () => customRole(Organization::query()->latest('id')->firstOrFail(), 'Role manager', [Permission::ManageRoles])->public_id], 'role'],
    'missing password' => [['password' => ''], 'password'],
    'weak password' => [['password' => 'short'], 'password'],
]);

it('answers not found for a role that is not one of the organization\'s', function (Closure $role) {
    ['organization' => $staff, 'owner' => $owner] = organizationWithStaff();
    $before = User::count();

    $this->actingAs($owner)
        ->post(route('users.store', ['organization' => $staff]), newUserForm(['role' => $role()]))
        ->assertNotFound();

    expect(User::count())->toBe($before);
})->with([
    'unknown id' => [fn () => '01JUNKNOWNROLE000000000000'],
    'another organization\'s custom role' => [fn () => customRole(Organization::factory()->create(), 'Foreign auditor', [Permission::ViewAudit])->public_id],
]);

it('refuses an email address that already belongs to an account', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($admin)
        ->post(route('users.store', ['organization' => $staff]), newUserForm(['email' => 'taken@example.com']))
        ->assertSessionHasErrors(['email' => 'This email address already belongs to an account.']);

    expect(User::findByMobile('01712345678'))->toBeNull();
});

describe('offering to invite an existing account (ACC-04)', function () {
    /**
     * @return array{organization: Organization, admin: User, existing: User}
     */
    function existingAccountSetup(): array
    {
        ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
        ['organization' => $other] = organizationWithStaff('Other Org');
        $existing = organizationUser($other, SystemRole::Learner, ['mobile' => '+8801712345678']);

        return ['organization' => $organization, 'admin' => $admin, 'existing' => $existing];
    }

    it('offers the invitation to an administrator who may send invitations', function () {
        ['organization' => $organization, 'admin' => $admin] = existingAccountSetup();

        $this->actingAs($admin)
            ->from(route('users.create', ['organization' => $organization]))
            ->post(route('users.store', ['organization' => $organization]), newUserForm(['mobile' => '01712-345678']))
            ->assertSessionHasErrors(['mobile' => 'This mobile number already belongs to an account.'])
            ->assertInertiaFlash('existingAccount', ['mobile' => '+8801712345678']);
    });

    it('offers nothing to someone who may create users but not send invitations', function () {
        ['organization' => $organization] = existingAccountSetup();
        $creator = organizationUser($organization, SystemRole::Learner);
        revokeRoles($creator, $organization);
        grantRole($creator, $organization, customRole($organization, 'User clerk', [Permission::ViewUsers, Permission::CreateUser]));

        $this->actingAs($creator)
            ->post(route('users.store', ['organization' => $organization]), newUserForm())
            ->assertSessionHasErrors('mobile')
            ->assertInertiaFlashMissing('existingAccount');
    });

    it('offers nothing when the account is already a member here', function () {
        ['organization' => $organization, 'admin' => $admin, 'existing' => $existing] = existingAccountSetup();
        $organization->addMember($existing, SystemRole::Learner);

        $this->actingAs($admin)
            ->post(route('users.store', ['organization' => $organization]), newUserForm())
            ->assertSessionHasErrors('mobile')
            ->assertInertiaFlashMissing('existingAccount');
    });

    it('invites the existing account with the chosen role when the offer is taken, creating no user', function () {
        ['organization' => $organization, 'admin' => $admin, 'existing' => $existing] = existingAccountSetup();
        $before = User::count();
        $role = roleTemplate(SystemRole::Teacher);

        $this->actingAs($admin)
            ->from(route('users.create', ['organization' => $organization]))
            ->post(route('organization.invitations.store', ['organization' => $organization]), ['mobile' => '+8801712345678', 'role' => $role->public_id])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('organization.settings.edit', ['organization' => $organization]));

        $invitation = Invitation::query()->withoutGlobalScopes()->where('organization_id', $organization->id)->sole();

        expect($invitation->invitee_id)->toBe($existing->id)
            ->and($invitation->role_id)->toBe($role->id)
            ->and($invitation->accepted_at)->toBeNull()
            ->and(User::count())->toBe($before);
    });
});
