<?php

declare(strict_types=1);

/*
 * Inviting an existing account by mobile number (ORG-06, ACC-04, ACC-05,
 * SEC-16): who can be invited, the notice, binding to the invited account,
 * accepting, declining and revoking.
 */

use App\Actions\Invitations\CreateInvitation;
use App\Domain\Invitations\CannotInvite;
use App\Enums\AuditAction;
use App\Enums\MembershipStatus;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Organizations\OrganizationInvitation;
use App\Support\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/**
 * @return array{organization: Organization, owner: User, admin: User, invitee: User, home: Organization}
 */
function invitationSetup(): array
{
    $organization = Organization::factory()->create();
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $organization->addMember($owner, SystemRole::Owner);
    $organization->addMember($admin, SystemRole::Administrator);

    // An account that belongs to another organization.
    $invitee = User::factory()->create(['mobile' => '+8801712345678', 'email' => null]);
    $home = Organization::factory()->create();
    $home->addMember($invitee, SystemRole::Teacher);

    return ['organization' => $organization, 'owner' => $owner, 'admin' => $admin, 'invitee' => $invitee, 'home' => $home];
}

function invite(User $actor, Organization $organization, string $mobile, SystemRole $role = SystemRole::Teacher): TestResponse
{
    return test()->actingAs($actor)->post(route('organization.invitations.store', $organization), [
        'mobile' => $mobile,
        'role' => roleTemplate($role)->public_id,
    ]);
}

function pendingInvitation(Organization $organization, User $invitee, User $inviter, SystemRole $role = SystemRole::Teacher, array $attributes = []): Invitation
{
    return Invitation::factory()->create([
        'organization_id' => $organization->id,
        'invitee_id' => $invitee->id,
        'mobile' => $invitee->mobile,
        'role_id' => roleTemplate($role)->id,
        'invited_by' => $inviter->id,
        'expires_at' => now()->addDays(3),
        ...$attributes,
    ]);
}

describe('inviting', function () {
    it('invites an existing account by mobile number with a role', function () {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();

        invite($admin, $organization, '01712345678')
            ->assertRedirect(route('organization.settings.edit', $organization))
            ->assertSessionHasNoErrors();

        $invitation = withinOrganization($organization, fn () => Invitation::query()->sole());

        expect($invitation->invitee_id)->toBe($invitee->id)
            ->and($invitation->mobile)->toBe('+8801712345678')
            ->and($invitation->role_id)->toBe(roleTemplate(SystemRole::Teacher)->id)
            ->and($invitation->expires_at->isSameDay(now()->addDays(3)))->toBeTrue()
            ->and($invitation->last_sent_at)->not->toBeNull();

        $entry = auditEntries($organization, AuditAction::InvitationCreated)->sole();
        expect($entry->actor_public_id)->toBe($admin->public_id)
            ->and($entry->subject_public_id)->toBe($invitation->public_id)
            ->and($entry->subject_label)->toBe('+8801712345678')
            ->and($entry->changes)->toBe(['mobile' => ['from' => null, 'to' => '+8801712345678'], 'role' => ['from' => null, 'to' => 'teacher']])
            ->and(json_encode($entry->getAttributes()))->not->toContain($invitation->code);
    });

    it('finds the same account whatever format the number is typed in', function (string $typed) {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();

        invite($admin, $organization, $typed)->assertSessionHasNoErrors();

        expect(withinOrganization($organization, fn () => Invitation::query()->sole()->invitee_id))->toBe($invitee->id);
    })->with(['+8801712345678', '+880 1712-345678', '8801712345678']);

    it('refuses a number no account uses and sends nothing', function () {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin] = invitationSetup();

        invite($admin, $organization, '01899999999')
            ->assertSessionHasErrors(['mobile' => 'No account uses this mobile number. Add the person as a new user instead.']);

        expect(withinOrganization($organization, fn () => Invitation::query()->count()))->toBe(0);
        Notification::assertNothingSent();
    });

    it('refuses an invalid number', function () {
        ['organization' => $organization, 'admin' => $admin] = invitationSetup();

        invite($admin, $organization, 'not-a-number')->assertSessionHasErrors('mobile');
    });

    it('refuses an active member', function () {
        ['organization' => $organization, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();
        $organization->addMember($invitee, SystemRole::Learner);

        invite($admin, $organization, '01712345678')
            ->assertSessionHasErrors(['mobile' => 'This person is already a member of the organization.']);
    });

    it('refuses a suspended member and says to reinstate them', function () {
        ['organization' => $organization, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();
        $organization->addMember($invitee, SystemRole::Learner, MembershipStatus::Suspended);

        invite($admin, $organization, '01712345678')
            ->assertSessionHasErrors(['mobile' => 'This person\'s membership is suspended. Reinstate them instead.']);
    });

    it('refuses a second invitation while one is pending', function () {
        ['organization' => $organization, 'owner' => $owner, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();
        pendingInvitation($organization, $invitee, $owner);

        invite($admin, $organization, '01712345678')
            ->assertSessionHasErrors(['mobile' => 'An invitation is already pending for this person.']);
    });

    it('allows a new invitation once the earlier one expired', function () {
        Notification::fake();
        ['organization' => $organization, 'owner' => $owner, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();
        pendingInvitation($organization, $invitee, $owner, attributes: ['expires_at' => now()->subMinute()]);

        invite($admin, $organization, '01712345678')->assertSessionHasNoErrors();
    });

    it('refuses the second of two invitations racing past the request check', function () {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();

        withinOrganization($organization, fn () => app(CreateInvitation::class)->handle($admin, $organization, $invitee, roleTemplate(SystemRole::Teacher)));

        expect(fn () => withinOrganization($organization, fn () => app(CreateInvitation::class)->handle($admin, $organization, $invitee, roleTemplate(SystemRole::Learner))))
            ->toThrow(CannotInvite::class, 'An invitation is already pending for this person.');

        expect(withinOrganization($organization, fn () => Invitation::query()->count()))->toBe(1);
    });

    it('refuses a member without the invitation permission', function () {
        Notification::fake();
        ['organization' => $organization, 'invitee' => $invitee] = invitationSetup();
        $teacher = User::factory()->create();
        $organization->addMember($teacher, SystemRole::Teacher);

        invite($teacher, $organization, '01712345678')->assertForbidden();

        expect(withinOrganization($organization, fn () => Invitation::query()->count()))->toBe(0);
        Notification::assertNothingSent();
    });

    it('refuses a role holding a permission the inviter lacks', function () {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin] = invitationSetup();
        // Administrators hold every permission but managing roles.
        $roleManager = customRole($organization, 'Role manager', [Permission::ManageRoles]);

        test()->actingAs($admin)->post(route('organization.invitations.store', $organization), [
            'mobile' => '01712345678',
            'role' => $roleManager->public_id,
        ])->assertSessionHasErrors('role');

        expect(auditEntries($organization, AuditAction::InvitationCreated))->toHaveCount(0);
    });

    it('lets only an owner invite to the owner role', function () {
        Notification::fake();
        ['organization' => $organization, 'owner' => $owner, 'admin' => $admin] = invitationSetup();

        invite($admin, $organization, '01712345678', SystemRole::Owner)->assertSessionHasErrors('role');
        invite($owner, $organization, '01712345678', SystemRole::Owner)->assertSessionHasNoErrors();
    });

    it('answers not found for another organization\'s role', function () {
        ['organization' => $organization, 'owner' => $owner] = invitationSetup();
        $foreign = customRole(Organization::factory()->create(), 'Foreign auditor', [Permission::ViewAudit]);

        test()->actingAs($owner)->post(route('organization.invitations.store', $organization), [
            'mobile' => '01712345678',
            'role' => $foreign->public_id,
        ])->assertNotFound();
    });
});

describe('the notice', function () {
    it('sends an SMS to an account with no email', function () {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();

        invite($admin, $organization, '01712345678');

        Notification::assertSentTo($invitee, OrganizationInvitation::class, fn ($notification, array $channels) => $channels === [SmsChannel::class]);
    });

    it('also sends an email when the account has one', function () {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();
        $invitee->forceFill(['email' => 'rahim@example.com'])->save();

        invite($admin, $organization, '01712345678');

        Notification::assertSentTo($invitee, OrganizationInvitation::class, fn ($notification, array $channels) => $channels === [SmsChannel::class, 'mail']);
    });

    it('names the inviter and organization, links to sign-in and shows no permissions', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = withinOrganization($organization, fn () => pendingInvitation($organization, $invitee, $owner));

        $text = withinOrganization($organization, fn () => (new OrganizationInvitation($invitation))->toSms($invitee));
        $mail = withinOrganization($organization, fn () => (new OrganizationInvitation($invitation))->toMail($invitee));

        expect($text)->toContain($owner->name)
            ->toContain($organization->name)
            ->toContain(route('login', ['invitation' => $invitation->code]))
            ->not->toContain(':inviterName')
            ->and($mail->actionUrl)->toBe(route('login', ['invitation' => $invitation->code]));

        foreach (Permission::cases() as $permission) {
            expect($text)->not->toContain($permission->value);
        }
    });

    it('sends the SMS through the configured driver', function () {
        ['organization' => $organization, 'admin' => $admin] = invitationSetup();
        $sent = new ArrayObject;
        app()->instance(SmsSender::class, new class($sent) implements SmsSender
        {
            public function __construct(private readonly ArrayObject $sent) {}

            public function send(string $mobileE164, string $message): void
            {
                $this->sent->append([$mobileE164, $message]);
            }
        });

        invite($admin, $organization, '01712345678');

        expect($sent)->toHaveCount(1)
            ->and($sent[0][0])->toBe('+8801712345678');
    });

    it('sends nothing when the surrounding transaction rolls back', function () {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();

        try {
            DB::transaction(function () use ($organization, $admin, $invitee) {
                withinOrganization($organization, fn () => app(CreateInvitation::class)->handle($admin, $organization, $invitee, roleTemplate(SystemRole::Teacher)));

                throw new RuntimeException('later step failed');
            });
        } catch (RuntimeException) {
            // expected
        }

        Notification::assertNothingSent();
    });
});

describe('responding', function () {
    it('accepts into the organization with the invited role and keeps the first membership', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee, 'home' => $home] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);

        test()->actingAs($invitee)->post(route('invitations.accept', $invitation->code))
            ->assertRedirect(route('dashboard', ['organization' => $organization->slug]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Invitation accepted.']);

        expect($invitee->fresh()->belongsToOrganization($organization))->toBeTrue()
            ->and($invitee->fresh()->belongsToOrganization($home))->toBeTrue()
            ->and($invitation->fresh()->accepted_at)->not->toBeNull()
            ->and(auditEntries($organization)->pluck('action')->all())->toBe(['invitation.accepted', 'member.joined']);
    });

    it('holds staff and learner roles in two organizations with one account', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee, 'home' => $first] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner, SystemRole::Learner);

        test()->actingAs($invitee)->post(route('invitations.accept', $invitation->code));

        expect(heldRoleNames($invitee, $first))->toBe(['teacher'])
            ->and(heldRoleNames($invitee, $organization))->toBe(['learner'])
            ->and(User::query()->where('mobile', '+8801712345678')->count())->toBe(1);
    });

    it('refuses another signed-in account presenting the code, without saying whom it is for', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);
        $stranger = User::factory()->create(['email' => $invitee->email]);

        test()->actingAs($stranger)->post(route('invitations.accept', $invitation->code))
            ->assertSessionHasErrors(['invitation' => 'This invitation is not for your account.']);
        test()->actingAs($stranger)->delete(route('invitations.decline', $invitation->code))
            ->assertSessionHasErrors('invitation');

        expect($stranger->fresh()->belongsToOrganization($organization))->toBeFalse()
            ->and($invitation->fresh()->isPending())->toBeTrue()
            ->and(auditEntries($organization))->toHaveCount(0);
    });

    it('still lets the invitee accept after their number was corrected', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);
        $invitee->forceFill(['mobile' => '+8801811111111'])->save();

        test()->actingAs($invitee)->post(route('invitations.accept', $invitation->code))->assertSessionHasNoErrors();

        expect($invitee->fresh()->belongsToOrganization($organization))->toBeTrue();
    });

    it('declines without a membership', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);

        test()->actingAs($invitee)->delete(route('invitations.decline', $invitation->code))->assertRedirect(route('no-organization'));

        expect($invitee->fresh()->belongsToOrganization($organization))->toBeFalse()
            ->and(Invitation::query()->withoutGlobalScopes()->whereKey($invitation->id)->exists())->toBeFalse()
            ->and(auditEntries($organization, AuditAction::InvitationDeclined)->sole()->actor_public_id)->toBe($invitee->public_id);
    });

    it('refuses an expired invitation', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner, attributes: ['expires_at' => now()->subMinute()]);

        test()->actingAs($invitee)->post(route('invitations.accept', $invitation->code))
            ->assertSessionHasErrors(['invitation' => 'This invitation has expired.']);

        expect($invitee->fresh()->belongsToOrganization($organization))->toBeFalse();
    });

    it('refuses an accepted invitation', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner, attributes: ['accepted_at' => now()]);

        test()->actingAs($invitee)->delete(route('invitations.decline', $invitation->code))->assertSessionHasErrors('invitation');
    });

    it('lists pending invitations on the dashboard and the no-organization page', function () {
        ['organization' => $organization, 'owner' => $owner] = invitationSetup();
        $loner = User::factory()->create();
        $invitation = pendingInvitation($organization, $loner, $owner);

        test()->actingAs($loner)->get(route('no-organization'))
            ->assertInertia(fn ($page) => $page->component('no-organization')
                ->where('pendingInvitations.0.code', $invitation->code)
                ->where('pendingInvitations.0.organization.name', $organization->name)
                ->where('pendingInvitations.0.role', 'Teacher'));
    });
});

describe('revoking', function () {
    it('revokes an invitation so it can no longer be accepted', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);

        test()->actingAs($owner)->delete(route('organization.invitations.destroy', [$organization, $invitation->public_id]))
            ->assertRedirect(route('organization.settings.edit', $organization));

        test()->actingAs($invitee)->post(route('invitations.accept', $invitation->code))->assertSessionHasErrors('invitation');

        expect($invitee->fresh()->belongsToOrganization($organization))->toBeFalse()
            ->and(auditEntries($organization, AuditAction::InvitationCancelled)->sole()->subject_public_id)->toBe($invitation->public_id);
    });

    it('refuses a member without the cancel permission', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);
        $teacher = User::factory()->create();
        $organization->addMember($teacher, SystemRole::Teacher);

        test()->actingAs($teacher)->delete(route('organization.invitations.destroy', [$organization, $invitation->public_id]))->assertForbidden();

        expect($invitation->fresh())->not->toBeNull();
    });

    it('does not address invitations by their code', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);

        test()->actingAs($owner)->delete(route('organization.invitations.destroy', [$organization, $invitation->code]))->assertNotFound();

        expect($invitation->fresh())->not->toBeNull();
    });
});

describe('codes stay with the invitee', function () {
    it('keeps invitation codes out of the settings page', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);

        $response = test()->actingAs($owner)->get(route('organization.settings.edit', $organization));

        $response->assertInertia(fn ($page) => $page->where('invitations.0.publicId', $invitation->public_id)
            ->where('invitations.0.mobile', '+8801712345678')
            ->missing('invitations.0.code'));
        expect($response->getContent())->not->toContain($invitation->code);
    });

    it('generates organization invitation addresses with the public id', function () {
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);

        expect(route('organization.invitations.destroy', [$organization, $invitation]))
            ->toContain($invitation->public_id)
            ->not->toContain($invitation->code);
    });
});

describe('resending', function () {
    function resend(User $actor, Organization $organization, Invitation $invitation): TestResponse
    {
        return test()->actingAs($actor)
            ->from(route('organization.settings.edit', $organization))
            ->post(route('organization.invitations.resend', [$organization, $invitation->public_id]));
    }

    it('sends again with a new code and expiry, and the old link stops working', function () {
        Notification::fake();
        ['organization' => $organization, 'owner' => $owner, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner, attributes: ['expires_at' => now()->addHour(), 'last_sent_at' => now()->subHour()]);
        $oldCode = $invitation->code;

        resend($admin, $organization, $invitation)
            ->assertRedirect(route('organization.settings.edit', $organization))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Invitation resent.']);

        $invitation->refresh();
        expect($invitation->code)->not->toBe($oldCode)
            ->and($invitation->expires_at->isSameDay(now()->addDays(3)))->toBeTrue();
        Notification::assertSentTo($invitee, OrganizationInvitation::class, fn (OrganizationInvitation $notification) => $notification->invitation->code === $invitation->code);

        test()->actingAs($invitee)->post(route('invitations.accept', $oldCode))->assertSessionHasErrors('invitation');
        test()->actingAs($invitee)->post(route('invitations.accept', $invitation->code))->assertSessionHasNoErrors();

        $entry = auditEntries($organization, AuditAction::InvitationResent)->sole();
        expect($entry->actor_public_id)->toBe($admin->public_id)
            ->and($entry->subject_public_id)->toBe($invitation->public_id)
            ->and($entry->subject_label)->toBe('+8801712345678')
            ->and(json_encode($entry->getAttributes()))->not->toContain($oldCode)->not->toContain($invitation->code);
    });

    it('makes an expired invitation pending again', function () {
        Notification::fake();
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner, attributes: ['expires_at' => now()->subDay(), 'last_sent_at' => now()->subDays(4)]);

        resend($owner, $organization, $invitation)->assertSessionHasNoErrors();

        expect($invitation->fresh()->isPending())->toBeTrue();
    });

    it('refuses a second resend within a minute and sends nothing', function () {
        Notification::fake();
        $this->freezeSecond();
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner, attributes: ['last_sent_at' => now()->subHour()]);

        resend($owner, $organization, $invitation);
        $code = $invitation->fresh()->code;

        $this->travel(30)->seconds();
        resend($owner, $organization, $invitation)
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Please wait 30 seconds before resending this invitation.']);

        expect($invitation->fresh()->code)->toBe($code);
        Notification::assertSentToTimes($invitee, OrganizationInvitation::class, 1);

        $this->travel(31)->seconds();
        resend($owner, $organization, $invitation)->assertSessionHasNoErrors();
        Notification::assertSentToTimes($invitee, OrganizationInvitation::class, 2);
    });

    it('refuses an accepted invitation', function () {
        Notification::fake();
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner, attributes: ['accepted_at' => now()]);

        resend($owner, $organization, $invitation)
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'This invitation has already been accepted.']);

        Notification::assertNothingSent();
    });

    it('refuses a member without the invitation permission', function () {
        Notification::fake();
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);
        $teacher = User::factory()->create();
        $organization->addMember($teacher, SystemRole::Teacher);

        resend($teacher, $organization, $invitation)->assertForbidden();

        Notification::assertNothingSent();
        expect(auditEntries($organization, AuditAction::InvitationResent))->toHaveCount(0);
    });

    it('re-checks the role against the resender\'s permissions', function () {
        Notification::fake();
        ['organization' => $organization, 'owner' => $owner, 'admin' => $admin, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner, SystemRole::Owner);

        resend($admin, $organization, $invitation)
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Only an owner can grant or revoke the owner role.']);

        Notification::assertNothingSent();
    });

    it('answers not found for another organization\'s invitation under either address', function () {
        Notification::fake();
        ['organization' => $organization, 'owner' => $owner, 'invitee' => $invitee] = invitationSetup();
        $invitation = pendingInvitation($organization, $invitee, $owner);
        $other = Organization::factory()->create();
        $otherOwner = User::factory()->create();
        $other->addMember($otherOwner, SystemRole::Owner);

        resend($otherOwner, $organization, $invitation)->assertNotFound();
        resend($otherOwner, $other, $invitation)->assertNotFound();

        Notification::assertNothingSent();
    });
});

describe('rate limits', function () {
    it('refuses the eleventh invitation request in a minute', function () {
        Notification::fake();
        ['organization' => $organization, 'admin' => $admin] = invitationSetup();

        foreach (range(1, 10) as $attempt) {
            invite($admin, $organization, '01899999999')->assertSessionHasErrors('mobile');
        }

        invite($admin, $organization, '01712345678')->assertTooManyRequests();

        expect(withinOrganization($organization, fn () => Invitation::query()->count()))->toBe(0);
        Notification::assertNothingSent();
    });
});
