<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

it('creates an owner account and its organization, and prints a temporary password once', function () {
    Log::spy();

    $exitCode = Artisan::call('lms:create-admin', ['name' => 'Karim Ahmed', 'mobile' => '01712345678']);
    $output = Artisan::output();

    expect($exitCode)->toBe(0);

    $user = User::findByMobile('+8801712345678');

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Karim Ahmed')
        ->and($user->mobile)->toBe('+8801712345678')
        ->and($user->email)->toBeNull()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->mobile_verified_at)->toBeNull()
        ->and($user->teams()->count())->toBe(1);

    $team = $user->currentTeam;

    expect($team)->toBeInstanceOf(Team::class)
        ->and($team->name)->toBe("Karim Ahmed's Organization")
        ->and($team->is_personal)->toBeFalse()
        ->and($user->teamRole($team))->toBe(TeamRole::Owner);

    expect(preg_match('/Temporary password: (\S+)/', $output, $matches))->toBe(1)
        ->and(strlen($matches[1]))->toBeGreaterThanOrEqual(20)
        ->and(substr_count($output, $matches[1]))->toBe(1)
        ->and(Hash::check($matches[1], $user->password))->toBeTrue();

    Log::shouldNotHaveReceived('info');
    Log::shouldNotHaveReceived('debug');
});

it('uses the given organization name and password without echoing the password', function () {
    $exitCode = Artisan::call('lms:create-admin', [
        'name' => 'Karim Ahmed',
        'mobile' => '+8801712345678',
        '--team' => 'Dhaka Skills Institute',
        '--password' => 'Chosen-Temp-Pass-1',
    ]);
    $output = Artisan::output();

    $user = User::findByMobile('01712345678');

    expect($exitCode)->toBe(0)
        ->and($user?->currentTeam?->name)->toBe('Dhaka Skills Institute')
        ->and($user->currentTeam->slug)->toBe('dhaka-skills-institute')
        ->and($user->must_change_password)->toBeTrue()
        ->and(Hash::check('Chosen-Temp-Pass-1', $user->password))->toBeTrue()
        ->and($output)->not->toContain('Chosen-Temp-Pass-1');
});

it('rejects a mobile number that is already used, in any format', function () {
    User::factory()->create(['mobile' => '+8801712345678']);
    $users = User::count();
    $teams = Team::count();

    $this->artisan('lms:create-admin', ['name' => 'Karim Ahmed', 'mobile' => '01712-345678'])
        ->expectsOutputToContain('This mobile number already belongs to an account.')
        ->assertFailed();

    expect(User::count())->toBe($users)
        ->and(Team::count())->toBe($teams);
});

it('rejects an invalid mobile number', function (string $mobile) {
    $users = User::count();

    $this->artisan('lms:create-admin', ['name' => 'Karim Ahmed', 'mobile' => $mobile])
        ->expectsOutputToContain('is not a valid mobile number.')
        ->assertFailed();

    expect(User::count())->toBe($users);
})->with(['12345', 'not-a-number', '+14155550100']);

it('rejects an organization name that cannot form a web address and creates nothing', function () {
    $this->artisan('lms:create-admin', ['name' => 'Karim Ahmed', 'mobile' => '01712345678', '--team' => '!!!'])
        ->assertFailed();

    expect(User::findByMobile('01712345678'))->toBeNull();
});
