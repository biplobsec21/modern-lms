<?php

use App\Support\Tenancy\InvitationCodes;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn (InvitationCodes $invitations) => $invitations->deleteExpired())
    ->daily()
    ->description('Delete expired organization invitations');

// Audit trail (AUD-05, AUD-07). Verify after pruning, so the check covers
// what retention left.
Schedule::command('lms:audit:prune')
    ->dailyAt('02:30')
    ->onOneServer()
    ->withoutOverlapping()
    ->description('Remove audit entries older than their retention period');

Schedule::command('lms:audit:verify')
    ->dailyAt('03:00')
    ->onOneServer()
    ->description('Check that no audit history was altered');
