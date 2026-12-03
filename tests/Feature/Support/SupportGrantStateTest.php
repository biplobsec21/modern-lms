<?php

declare(strict_types=1);

use App\Enums\SupportGrantState;
use App\Enums\SupportGrantStatus;
use App\Models\SupportGrant;
use Illuminate\Support\Carbon;

/*
 * A grant's state is its stored status read against the clock (PRV-16).
 */

function grantAt(array $attributes): SupportGrant
{
    return (new SupportGrant)->forceFill([
        'requested_at' => Carbon::parse('2027-01-10 09:00:00'),
        'duration_hours' => 4,
        ...$attributes,
    ]);
}

it('lapses a pending request exactly 24 hours after it was made', function () {
    $grant = grantAt(['status' => SupportGrantStatus::Pending]);

    expect($grant->state(Carbon::parse('2027-01-11 08:59:59')))->toBe(SupportGrantState::Pending)
        ->and($grant->state(Carbon::parse('2027-01-11 09:00:00')))->toBe(SupportGrantState::Lapsed);
});

it('is active until its end time and expired from it', function () {
    $grant = grantAt([
        'status' => SupportGrantStatus::Approved,
        'starts_at' => Carbon::parse('2027-01-10 10:30:00'),
        'ends_at' => Carbon::parse('2027-01-10 14:30:00'),
    ]);

    expect($grant->state(Carbon::parse('2027-01-10 14:29:59')))->toBe(SupportGrantState::Active)
        ->and($grant->state(Carbon::parse('2027-01-10 14:30:00')))->toBe(SupportGrantState::Expired);
});

it('keeps closed states whatever the time', function (SupportGrantStatus $status, SupportGrantState $state) {
    expect(grantAt(['status' => $status])->state(Carbon::parse('2027-01-10 09:30:00')))->toBe($state)
        ->and($state->isOpen())->toBeFalse();
})->with([
    [SupportGrantStatus::Denied, SupportGrantState::Denied],
    [SupportGrantStatus::Cancelled, SupportGrantState::Cancelled],
    [SupportGrantStatus::Ended, SupportGrantState::Ended],
]);
