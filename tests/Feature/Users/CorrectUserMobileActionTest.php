<?php

declare(strict_types=1);

use App\Actions\Users\CorrectUserMobile;
use App\Domain\Access\AccessDenied;
use App\Domain\Identity\MobileNumber;
use App\Domain\Users\CannotCorrectMobile;
use App\Domain\Users\MobileNumberTaken;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\SystemRole;
use App\Events\Users\UserMobileCorrected;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;

require_once __DIR__.'/Support.php';

function bdMobile(string $input): MobileNumber
{
    return MobileNumber::parse($input, 'BD');
}

it('corrects the number of a user who has never signed in, who can then sign in with it', function () {
    Event::fake([UserMobileCorrected::class]);

    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($organization, SystemRole::Learner, ['mobile' => '+8801711111111', 'first_signed_in_at' => null]);

    app(CorrectUserMobile::class)->handle($admin, $organization, $user, bdMobile('01812345678'));

    $user->refresh();

    expect($user->mobile)->toBe('+8801812345678')
        ->and($user->mobile_verified_at)->toBeNull()
        ->and(User::findByMobile('01812345678')?->is($user))->toBeTrue()
        ->and(User::findByMobile('01711111111'))->toBeNull()
        ->and(Auth::validate(['mobile' => '+8801812345678', 'password' => 'password']))->toBeTrue()
        ->and(Auth::validate(['mobile' => '+8801711111111', 'password' => 'password']))->toBeFalse();

    Event::assertDispatchedTimes(UserMobileCorrected::class, 1);
    Event::assertDispatched(fn (UserMobileCorrected $event) => $event->organizationId === $organization->id
        && $event->userId === $user->id
        && $event->actorId === $admin->id);
});

it('refuses once the user has signed in', function () {
    Event::fake([UserMobileCorrected::class]);

    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($organization, SystemRole::Learner, ['mobile' => '+8801711111111']);
    $user->forceFill(['first_signed_in_at' => now()])->save();

    expect(fn () => app(CorrectUserMobile::class)->handle($admin, $organization, $user, bdMobile('01812345678')))
        ->toThrow(CannotCorrectMobile::class, 'This user has already signed in; they must change their own mobile number.');

    expect($user->refresh()->mobile)->toBe('+8801711111111');

    Event::assertNotDispatched(UserMobileCorrected::class);
});

it('refuses a number that belongs to another account', function () {
    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($organization, SystemRole::Learner, ['mobile' => '+8801711111111']);
    User::factory()->create(['mobile' => '+8801812345678']);

    expect(fn () => app(CorrectUserMobile::class)->handle($admin, $organization, $user, bdMobile('01812345678')))
        ->toThrow(MobileNumberTaken::class, 'This mobile number already belongs to an account.');

    expect($user->refresh()->mobile)->toBe('+8801711111111');
});

it('does nothing when the number is unchanged', function () {
    Event::fake([UserMobileCorrected::class]);

    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($organization, SystemRole::Learner, ['mobile' => '+8801711111111']);

    app(CorrectUserMobile::class)->handle($admin, $organization, $user, bdMobile('01711111111'));

    expect($user->refresh()->mobile)->toBe('+8801711111111')
        ->and($user->mobile_verified_at)->not->toBeNull();

    Event::assertNotDispatched(UserMobileCorrected::class);
});

it('refuses someone holding a permission the actor lacks', function () {
    ['organization' => $organization, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();
    $before = $owner->mobile;

    expect(fn () => app(CorrectUserMobile::class)->handle($admin, $organization, $owner, bdMobile('01812345678')))
        ->toThrow(AccessDenied::class, 'You cannot manage someone who holds permissions you do not have.');

    expect($owner->refresh()->mobile)->toBe($before);
});

it('refuses a user of another organization', function () {
    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
    ['member' => $otherMember] = organizationWithStaff('Other Org');
    $before = $otherMember->mobile;

    expect(fn () => app(CorrectUserMobile::class)->handle($admin, $organization, $otherMember, bdMobile('01812345678')))
        ->toThrow(NotAMemberOfOrganization::class);

    expect($otherMember->refresh()->mobile)->toBe($before);
});

it('refuses an account that is not the organization\'s alone (ACC-03)', function (string $how) {
    Event::fake([UserMobileCorrected::class]);

    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($organization, SystemRole::Learner, ['mobile' => '+8801711111111', 'first_signed_in_at' => null]);
    shareBeyondOrganization($user, $how);

    expect(fn () => app(CorrectUserMobile::class)->handle($admin, $organization, $user, bdMobile('01812345678')))
        ->toThrow(AccessDenied::class, 'Your organization cannot change how this account signs in.');

    expect($user->refresh()->mobile)->toBe('+8801711111111');
    Event::assertNotDispatched(UserMobileCorrected::class);
})->with('accounts shared beyond the organization');
