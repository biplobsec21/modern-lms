<?php

declare(strict_types=1);

use App\Actions\Users\CreateUser;
use App\Actions\Users\CreateUserData;
use App\Domain\Access\AccessDenied;
use App\Domain\Identity\MobileNumber;
use App\Domain\Users\EmailAddressTaken;
use App\Domain\Users\MobileNumberTaken;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Events\Users\UserCreated;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy\UserOrganizations;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require_once __DIR__.'/Support.php';

function newUserData(string $mobile = '01712345678', SystemRole|Role $role = SystemRole::Learner, ?string $email = null): CreateUserData
{
    return new CreateUserData(
        name: 'Rahim Uddin',
        mobile: MobileNumber::parse($mobile, 'BD'),
        role: $role instanceof SystemRole ? roleTemplate($role) : $role,
        temporaryPassword: 'Temp-Pass-12345',
        email: $email,
    );
}

it('creates the user in the organization with the role and a temporary password', function () {
    Event::fake([UserCreated::class]);

    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    $user = withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData(role: SystemRole::TrainingManager)));

    $user->refresh();

    expect($user->name)->toBe('Rahim Uddin')
        ->and($user->mobile)->toBe('+8801712345678')
        ->and($user->email)->toBeNull()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->mobile_verified_at)->toBeNull()
        ->and($user->first_signed_in_at)->toBeNull()
        ->and($user->current_organization_id)->toBe($staff->id)
        ->and(heldRoleNames($user, $staff))->toBe(['training_manager'])
        ->and($user->password)->not->toBe('Temp-Pass-12345')
        ->and(Hash::check('Temp-Pass-12345', $user->password))->toBeTrue();

    // The user belongs only to the administrator's organization: no personal organization.
    expect(app(UserOrganizations::class)->activeFor($user)->pluck('id')->all())->toBe([$staff->id])
        ->and(Organization::where('name', 'like', 'Rahim%')->exists())->toBeFalse();

    Event::assertDispatchedTimes(UserCreated::class, 1);
    Event::assertDispatched(fn (UserCreated $event) => $event->userId === $user->id
        && $event->organizationId === $staff->id
        && $event->actorId === $admin->id
        && $event->role === 'training_manager'
        && ! str_contains(serialize($event), 'Temp-Pass-12345'));
});

it('lets the created user sign in with the mobile number and temporary password', function () {
    ['organization' => $staff, 'owner' => $owner] = organizationWithStaff();

    $user = withinOrganization($staff, fn () => app(CreateUser::class)->handle($owner, $staff, newUserData()));

    expect(User::findByMobile('01712345678')?->is($user))->toBeTrue()
        ->and(Auth::validate(['mobile' => '+8801712345678', 'password' => 'wrong-password']))->toBeFalse()
        ->and(Auth::attempt(['mobile' => '+8801712345678', 'password' => 'Temp-Pass-12345']))->toBeTrue()
        ->and(Auth::id())->toBe($user->id);
});

it('stores an optional email address', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    $user = withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData(email: 'rahim@example.com')));

    expect($user->refresh()->email)->toBe('rahim@example.com')
        ->and($user->email_verified_at)->toBeNull();
});

it('refuses a mobile number that already belongs to an account, whatever format it was typed in', function (string $input) {
    Event::fake([UserCreated::class]);

    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    User::factory()->create(['mobile' => '+8801712345678']);
    $before = User::count();

    expect(fn () => withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData($input))))
        ->toThrow(MobileNumberTaken::class, 'This mobile number already belongs to an account.');

    expect(User::count())->toBe($before);

    Event::assertNotDispatched(UserCreated::class);
})->with(['01712345678', '+8801712345678', '+880 1712-345678', '8801712345678']);

it('refuses an email address that already belongs to an account', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    User::factory()->create(['email' => 'taken@example.com']);

    expect(fn () => withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData(email: 'taken@example.com'))))
        ->toThrow(EmailAddressTaken::class);

    expect(User::where('mobile', '+8801712345678')->exists())->toBeFalse();
});

it('turns a lost race on the unique mobile index into the same refusal', function () {
    Event::fake([UserCreated::class]);

    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    // Another request inserts the same number after the up-front check passed.
    User::creating(function (User $user): void {
        DB::table('users')->insert([
            'name' => 'Raced',
            'public_id' => (string) Str::ulid(),
            'mobile' => $user->mobile,
            'password' => 'x',
        ]);
    });

    expect(fn () => withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData())))
        ->toThrow(MobileNumberTaken::class);

    expect(User::where('name', 'Rahim Uddin')->exists())->toBeFalse();

    Event::assertNotDispatched(UserCreated::class);
});

it('lets only an owner give the owner role', function () {
    ['organization' => $staff, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();
    $before = User::count();

    expect(fn () => withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData(role: SystemRole::Owner))))
        ->toThrow(AccessDenied::class, 'Only an owner can grant or revoke the owner role.');

    expect(User::count())->toBe($before);

    $user = withinOrganization($staff, fn () => app(CreateUser::class)->handle($owner, $staff, newUserData(role: SystemRole::Owner)));

    expect(heldRoleNames($user, $staff))->toBe(['owner']);
});

it('refuses a role holding a permission the creator lacks', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    $before = User::count();

    // Administrators hold every permission but managing roles.
    $roleManager = customRole($staff, 'Role manager', [Permission::ManageRoles]);

    expect(fn () => withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData(role: $roleManager))))
        ->toThrow(AccessDenied::class, 'You cannot grant the permission ":permission", because you do not hold it.');

    expect(User::count())->toBe($before);
});

it('refuses another organization\'s custom role', function () {
    ['organization' => $staff, 'owner' => $owner] = organizationWithStaff();
    $foreign = customRole(Organization::factory()->create(), 'Foreign auditor', [Permission::ViewAudit]);
    $before = User::count();

    expect(fn () => withinOrganization($staff, fn () => app(CreateUser::class)->handle($owner, $staff, newUserData(role: $foreign))))
        ->toThrow(AccessDenied::class, 'That role does not exist in this organization.');

    expect(User::count())->toBe($before);
});

it('refuses an actor who is not a member of the organization', function () {
    ['organization' => $staff] = organizationWithStaff();
    ['admin' => $outsider] = organizationWithStaff('Other Org');
    $before = User::count();

    expect(fn () => withinOrganization($staff, fn () => app(CreateUser::class)->handle($outsider, $staff, newUserData())))
        ->toThrow(NotAMemberOfOrganization::class);

    expect(User::count())->toBe($before);
});

it('creates nothing when the membership cannot be written', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    $staff->memberships()->getModel()::creating(fn () => throw new RuntimeException('membership failed'));

    expect(fn () => withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData())))
        ->toThrow(RuntimeException::class, 'membership failed');

    expect(User::where('mobile', '+8801712345678')->exists())->toBeFalse();
});

it('dispatches the event only after the surrounding transaction commits', function () {
    $received = [];
    Event::listen(function (UserCreated $event) use (&$received) {
        $received[] = $event;
    });

    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    DB::transaction(function () use ($admin, $staff, &$received) {
        withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData()));

        expect($received)->toBeEmpty();
    });

    expect($received)->toHaveCount(1);
});

it('never dispatches the event when the surrounding transaction rolls back', function () {
    $received = [];
    Event::listen(function (UserCreated $event) use (&$received) {
        $received[] = $event;
    });

    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();

    try {
        DB::transaction(function () use ($admin, $staff) {
            withinOrganization($staff, fn () => app(CreateUser::class)->handle($admin, $staff, newUserData()));

            throw new RuntimeException('later step failed');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect($received)->toBeEmpty()
        ->and(User::where('mobile', '+8801712345678')->exists())->toBeFalse();
});
