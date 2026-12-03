<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\PlatformRole;
use App\Models\PlatformAuditEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
 * Only an operator grants or revokes platform roles, and each change is in
 * the platform history (ROL-12, AUD-06).
 */

it('grants, changes and revokes a platform role, recording each in the platform history only', function () {
    $user = User::factory()->create(['mobile' => '+8801711000001']);

    $this->artisan('lms:platform-staff', ['mobile' => '01711000001', 'role' => 'support'])->assertSuccessful();
    expect($user->refresh()->platform_role)->toBe(PlatformRole::Support);

    $this->artisan('lms:platform-staff', ['mobile' => '01711000001', 'role' => 'administrator'])->assertSuccessful();
    expect($user->refresh()->platform_role)->toBe(PlatformRole::Administrator);

    $this->artisan('lms:platform-staff', ['mobile' => '01711000001', '--revoke' => true])->assertSuccessful();
    expect($user->refresh()->platform_role)->toBeNull();

    $entries = PlatformAuditEntry::query()->orderBy('id')->get();

    expect($entries->pluck('action')->all())->toBe([
        AuditAction::PlatformRoleGranted->value,
        AuditAction::PlatformRoleGranted->value,
        AuditAction::PlatformRoleRevoked->value,
    ])
        ->and($entries->pluck('actor_id')->unique()->all())->toBe([null])
        ->and($entries->pluck('actor_name')->unique()->all())->toBe([null])
        ->and($entries->first()->subject_public_id)->toBe($user->public_id)
        ->and($entries->first()->changes)->toBe(['platform_role' => ['from' => null, 'to' => 'support']])
        ->and(DB::table('audit_logs')->count())->toBe(0);
});

it('records nothing when the role is already held', function () {
    User::factory()->platformStaff()->create(['mobile' => '+8801711000002']);

    $this->artisan('lms:platform-staff', ['mobile' => '01711000002', 'role' => 'support'])->assertSuccessful();

    expect(PlatformAuditEntry::query()->count())->toBe(0);
});

it('refuses an unknown mobile number and creates nothing', function () {
    $users = User::query()->count();

    $this->artisan('lms:platform-staff', ['mobile' => '01711999999', 'role' => 'support'])->assertFailed();

    expect(User::query()->count())->toBe($users)
        ->and(PlatformAuditEntry::query()->count())->toBe(0);
});

it('refuses an unknown role', function () {
    $user = User::factory()->create(['mobile' => '+8801711000003']);

    $this->artisan('lms:platform-staff', ['mobile' => '01711000003', 'role' => 'owner'])->assertFailed();
    $this->artisan('lms:platform-staff', ['mobile' => '01711000003'])->assertFailed();

    expect($user->refresh()->platform_role)->toBeNull();
});
