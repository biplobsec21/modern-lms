<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Actions\Platform\ForgetFailedJob;
use App\Actions\Platform\RetryFailedJob;
use App\Domain\Platform\FailedJobGone;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Platform\FailedJob;
use App\Support\Platform\FailedJobs;
use App\Support\Platform\QueueFigures;
use App\Support\Platform\QueueStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The platform console's queues page (OPS-06, OPS-07; openspec:
 * background-jobs, "Queue status page"): queue health and failed jobs, for
 * platform administrators only.
 */
class QueueController extends Controller
{
    public function index(QueueStatus $status, FailedJobs $failedJobs): Response
    {
        $page = $failedJobs->page();

        return Inertia::render('platform/queues/index', [
            'status' => [
                'workersRunning' => $status->workersRunning(),
                'queues' => array_map(fn (QueueFigures $queue): array => [
                    'name' => $queue->name,
                    'pending' => $queue->pending,
                    'waitSeconds' => $queue->waitSeconds,
                ], $status->queues()),
            ],
            'failedJobs' => [
                'data' => array_map(fn (FailedJob $job): array => [
                    'uuid' => $job->uuid,
                    'job' => class_basename($job->job),
                    'queue' => $job->queue,
                    'organization' => $job->organizationSlug,
                    'failedAt' => $job->failedAt->toJSON(),
                    'exception' => $job->exception === null ? null : class_basename($job->exception),
                ], $page->items()),
                'meta' => [
                    'current_page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                    'from' => $page->firstItem(),
                    'to' => $page->lastItem(),
                    'prev_page_url' => $page->previousPageUrl(),
                    'next_page_url' => $page->nextPageUrl(),
                ],
            ],
        ]);
    }

    public function retry(Request $request, string $uuid, RetryFailedJob $retry): RedirectResponse
    {
        return $this->run(fn (User $user) => $retry->handle($user, $uuid), $request, __('The job is queued again.'));
    }

    public function destroy(Request $request, string $uuid, ForgetFailedJob $forget): RedirectResponse
    {
        return $this->run(fn (User $user) => $forget->handle($user, $uuid), $request, __('The failed job was deleted.'));
    }

    /**
     * @param  callable(User): void  $action
     */
    private function run(callable $action, Request $request, string $success): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $action($user);
            Inertia::flash('toast', ['type' => 'success', 'message' => $success]);
        } catch (FailedJobGone $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __($exception->getMessage())]);
        }

        return to_route('platform.queues.index');
    }
}
