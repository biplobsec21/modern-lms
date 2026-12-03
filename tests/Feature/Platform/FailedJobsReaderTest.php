<?php

declare(strict_types=1);

/*
 * Reading failed jobs for the queues page (OPS-07; openspec: background-jobs,
 * design decision 9): name, queue, organization, time and exception class,
 * never the payload or the message.
 */

use App\Models\Organization;
use App\Support\Platform\FailedJob;
use App\Support\Platform\FailedJobs;

describe('the exception class', function () {
    it('takes the class before the first colon of the first line', function () {
        expect(FailedJobs::exceptionClass("App\\Support\\Sms\\SmsDeliveryFailed: Could not deliver to +8801712345678 in /app/x.php:12\nStack trace:"))
            ->toBe('App\\Support\\Sms\\SmsDeliveryFailed')
            ->and(FailedJobs::exceptionClass('Illuminate\\Queue\\MaxAttemptsExceededException: App\\Jobs\\X has been attempted too many times.'))
            ->toBe('Illuminate\\Queue\\MaxAttemptsExceededException');
    });

    it('returns nothing rather than message text for a malformed record', function (string $stored) {
        expect(FailedJobs::exceptionClass($stored))->toBeNull();
    })->with([
        'message only' => ['Your code is 482913 for +8801712345678'],
        'empty' => [''],
        'spaces before the colon' => ['Could not deliver 482913: provider down'],
    ]);
});

it('names the organization of an organization-scoped job by its slug', function () {
    $organization = Organization::factory()->create(['slug' => 'rupsha']);
    insertFailedJob(['organization_id' => $organization->id]);
    insertFailedJob(['organization_id' => 999999]);
    insertFailedJob();

    $slugs = collect(app(FailedJobs::class)->page()->items())->map(fn (FailedJob $job) => $job->organizationSlug)->sort()->values()->all();

    expect($slugs)->toBe([null, null, 'rupsha']);
});

it('lists the newest first, 25 to a page', function () {
    $oldest = insertFailedJob(failedAt: now()->subDays(3));
    foreach (range(1, 25) as $hours) {
        insertFailedJob(failedAt: now()->subHours($hours));
    }
    $newest = insertFailedJob(failedAt: now());

    $first = app(FailedJobs::class)->page();

    expect($first->total())->toBe(27)
        ->and($first->items())->toHaveCount(25)
        ->and($first->items()[0]->uuid)->toBe($newest)
        ->and($first->items()[0]->job)->toBe('App\\Jobs\\Files\\CheckStoredFile')
        ->and($first->items()[0]->exception)->toBe('RuntimeException');

    request()->merge(['page' => 2]);

    expect(collect(app(FailedJobs::class)->page()->items())->last()->uuid)->toBe($oldest);
});

it('shows "Unknown" for a payload without a job name', function () {
    insertFailedJob(['displayName' => null]);

    expect(app(FailedJobs::class)->page()->items()[0]->job)->toBe('Unknown');
});
