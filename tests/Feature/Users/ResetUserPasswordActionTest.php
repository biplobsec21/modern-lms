<?php

declare(strict_types=1);

use App\Actions\Users\ResetUserPassword;
use App\Domain\Access\AccessDenied;
use App\Domain\Users\CannotResetPassword;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Enums\AuditAction;
use App\Enums\SystemRole;
use App\Events\Users\UserPasswordReset;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\Users\TemporaryPasswordSet;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/Support.php';

function storedSessionFor(User $user, string $id): void
{
    DB::table('sessions')->insert([
        'id' => $id,
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => '',
        'last_activity' => now()->getTimestamp(),
    ]);
}

it('sets the temporary password, forces a change and ends the user\'s sessions', function () {
    Event::fake([UserPasswordReset::class]);

    ['organization' => $organization, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $previousToken = $member->remember_token;

    storedSessionFor($member, 'member-phone');
    storedSessionFor($member, 'member-laptop');
    storedSessionFor($admin, 'admin-laptop');

    app(ResetUserPassword::class)->handle($admin, $organization, $member, 'New-Temp-Pass-99');

    $member->refresh();

    expect($member->must_change_password)->toBeTrue()
        ->and(Hash::check('New-Temp-Pass-99', $member->password))->toBeTrue()
        ->and(Hash::check('password', $member->password))->toBeFalse()
        ->and($member->remember_token)->not->toBe($previousToken)
        ->and(Auth::validate(['mobile' => $member->mobile, 'password' => 'New-Temp-Pass-99']))->toBeTrue();

    expect(DB::table('sessions')->where('user_id', $member->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $admin->id)->count())->toBe(1);

    Event::assertDispatchedTimes(UserPasswordReset::class, 1);
    Event::assertDispatched(fn (UserPasswordReset $event) => $event->organizationId === $organization->id
        && $event->userId === $member->id
        && $event->actorId === $admin->id
        && ! str_contains(serialize($event), 'New-Temp-Pass-99'));
});

it('refuses resetting your own password this way', function () {
    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();

    storedSessionFor($admin, 'admin-laptop');

    expect(fn () => app(ResetUserPassword::class)->handle($admin, $organization, $admin, 'New-Temp-Pass-99'))
        ->toThrow(CannotResetPassword::class, 'Change your own password from your security settings.');

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue()
        ->and($admin->must_change_password)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $admin->id)->count())->toBe(1);
});

it('refuses resetting the password of someone holding a permission the actor lacks', function () {
    ['organization' => $organization, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    expect(fn () => app(ResetUserPassword::class)->handle($admin, $organization, $owner, 'New-Temp-Pass-99'))
        ->toThrow(AccessDenied::class, 'You cannot manage someone who holds permissions you do not have.');

    expect(Hash::check('password', $owner->refresh()->password))->toBeTrue()
        ->and($owner->must_change_password)->toBeFalse();
});

it('lets an administrator reset another administrator and the owner reset anyone', function () {
    ['organization' => $organization, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();
    $otherAdmin = organizationUser($organization, SystemRole::Administrator);

    app(ResetUserPassword::class)->handle($admin, $organization, $otherAdmin, 'New-Temp-Pass-99');
    app(ResetUserPassword::class)->handle($owner, $organization, $admin, 'New-Temp-Pass-98');

    expect($otherAdmin->refresh()->must_change_password)->toBeTrue()
        ->and($admin->refresh()->must_change_password)->toBeTrue();
});

it('refuses a user of another organization', function () {
    ['organization' => $organization, 'admin' => $admin] = organizationWithStaff();
    ['member' => $otherMember] = organizationWithStaff('Other Org');

    storedSessionFor($otherMember, 'other-phone');

    expect(fn () => app(ResetUserPassword::class)->handle($admin, $organization, $otherMember, 'New-Temp-Pass-99'))
        ->toThrow(NotAMemberOfOrganization::class);

    expect(Hash::check('password', $otherMember->refresh()->password))->toBeTrue()
        ->and($otherMember->must_change_password)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $otherMember->id)->count())->toBe(1);
});

it('refuses an account that is not the organization\'s alone (ACC-03)', function (string $how) {
    Notification::fake();

    ['organization' => $organization, 'admin' => $admin, 'member' => $member] = organizationWithStaff();
    shareBeyondOrganization($member, $how);
    storedSessionFor($member, 'member-phone');

    expect(fn () => app(ResetUserPassword::class)->handle($admin, $organization, $member, 'New-Temp-Pass-99'))
        ->toThrow(AccessDenied::class, 'Your organization cannot change how this account signs in. The person can use "Forgot password", or contact platform support.');

    expect(Hash::check('password', $member->refresh()->password))->toBeTrue()
        ->and($member->must_change_password)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $member->id)->count())->toBe(1)
        ->and(auditEntries($organization, AuditAction::UserPasswordReset))->toBeEmpty();

    Notification::assertNothingSent();
})->with('accounts shared beyond the organization');

it('allows it when nothing outside the organization still counts', function () {
    ['organization' => $organization, 'admin' => $admin, 'member' => $member] = organizationWithStaff();
    ['organization' => $other] = organizationWithStaff('Elsewhere Institute');

    Invitation::factory()->expired()->create(['organization_id' => $other->id, 'invitee_id' => $member->id]);
    Invitation::factory()->accepted()->create(['organization_id' => $other->id, 'invitee_id' => $member->id]);
    Invitation::factory()->create(['organization_id' => $organization->id, 'invitee_id' => $member->id]);

    app(ResetUserPassword::class)->handle($admin, $organization, $member, 'New-Temp-Pass-99');

    expect($member->refresh()->must_change_password)->toBeTrue();
});

it('tells the holder, without the password', function () {
    Notification::fake();

    ['organization' => $organization, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    app(ResetUserPassword::class)->handle($admin, $organization, $member, 'New-Temp-Pass-99');

    Notification::assertSentTo($member, TemporaryPasswordSet::class, function (TemporaryPasswordSet $notification) use ($member) {
        $text = $notification->toSms($member).' '.implode(' ', $notification->toMail($member)->introLines);

        return str_contains($text, 'Acme Training')
            && ! str_contains($text, 'New-Temp-Pass-99')
            && ! str_contains(serialize($notification), 'New-Temp-Pass-99');
    });
});
