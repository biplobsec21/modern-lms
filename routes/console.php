<?php

use App\Support\Tenancy\InvitationCodes;
use Illuminate\Support\Facades\Schedule;

/*
 * Every entry runs on one server and never overlaps itself (OPS-06; openspec:
 * background-jobs, "Scheduled tasks run once and never overlap").
 * tests/Feature/Console/ScheduleTest.php enforces it.
 */

Schedule::call(fn (InvitationCodes $invitations) => $invitations->deleteExpired())
    ->name('invitations:delete-expired')
    ->daily()
    ->onOneServer()
    ->withoutOverlapping()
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
    ->withoutOverlapping()
    ->description('Check that no audit history was altered');

// Stored files (RES-07, SEC-08): unused uploads, unfinished checks and old
// refused records.
Schedule::command('lms:files:prune')
    ->dailyAt('02:15')
    ->onOneServer()
    ->withoutOverlapping()
    ->description('Clean up unused and refused uploads');

// Background jobs (OPS-06, OPS-07): queue metrics for the queues page, and
// failed jobs and batches kept for 30 days.
Schedule::command('horizon:snapshot')
    ->everyFiveMinutes()
    ->onOneServer()
    ->withoutOverlapping()
    ->description('Record queue metrics');

Schedule::command('queue:prune-failed', ['--hours' => 720])
    ->dailyAt('01:45')
    ->onOneServer()
    ->withoutOverlapping()
    ->description('Remove failed jobs older than 30 days');

Schedule::command('queue:prune-batches', ['--hours' => 720])
    ->dailyAt('01:50')
    ->onOneServer()
    ->withoutOverlapping()
    ->description('Remove job batches older than 30 days');
