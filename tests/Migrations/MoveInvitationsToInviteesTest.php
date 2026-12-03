<?php

declare(strict_types=1);

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Email invitations move to the account that uses that email (ORG-06,
 * SEC-16); ones no account matches are deleted. Schema changes commit on
 * MariaDB, so this suite runs outside the per-test transaction.
 */

const INVITEES_MIGRATION = 'database/migrations/2026_12_03_000400_bind_invitations_to_invitees.php';

beforeEach(fn () => $this->artisan('migrate:fresh'));
afterEach(fn () => $this->artisan('migrate:fresh'));

it('moves email invitations to their invitee accounts and back', function () {
    $this->artisan('migrate:rollback', ['--path' => INVITEES_MIGRATION])->assertSuccessful();

    expect(Schema::hasColumn('invitations', 'email'))->toBeTrue()
        ->and(Schema::hasColumn('invitations', 'invitee_id'))->toBeFalse();

    $organization = Organization::factory()->create();
    $inviter = User::factory()->create();
    $invitee = User::factory()->create(['email' => 'Rahim@Example.com', 'mobile' => '+8801712345678']);
    $roleId = DB::table('roles')->where('name', 'learner')->whereNull('organization_id')->value('id');

    foreach (['rahim@example.com', 'nobody@example.com'] as $email) {
        DB::table('invitations')->insert([
            'organization_id' => $organization->id,
            'public_id' => (string) Str::ulid(),
            'code' => Str::random(64),
            'email' => $email,
            'role_id' => $roleId,
            'invited_by' => $inviter->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->artisan('migrate', ['--path' => INVITEES_MIGRATION])->assertSuccessful();

    expect(Schema::hasColumn('invitations', 'email'))->toBeFalse()
        ->and(DB::table('invitations')->get(['invitee_id', 'mobile'])->map(fn ($row) => (array) $row)->all())
        ->toBe([['invitee_id' => $invitee->id, 'mobile' => '+8801712345678']]);

    $this->artisan('migrate:rollback', ['--path' => INVITEES_MIGRATION])->assertSuccessful();

    expect(Schema::hasColumn('invitations', 'invitee_id'))->toBeFalse()
        ->and(DB::table('invitations')->pluck('email')->all())->toBe(['Rahim@Example.com']);
});
