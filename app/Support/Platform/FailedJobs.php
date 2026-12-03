<?php

declare(strict_types=1);

namespace App\Support\Platform;

use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Reads `failed_jobs` for the queues page (OPS-07; openspec: background-jobs,
 * design decision 9), newest first. Only the job name, queue, organization,
 * time and exception class leave this class.
 */
final class FailedJobs
{
    public const int PER_PAGE = 25;

    /**
     * @return LengthAwarePaginator<int, FailedJob>
     */
    public function page(): LengthAwarePaginator
    {
        $page = DB::table('failed_jobs')
            ->select(['uuid', 'queue', 'payload', 'exception', 'failed_at'])
            ->orderByDesc('failed_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        $rows = collect($page->items());
        $payloads = $rows->mapWithKeys(fn (stdClass $row): array => [(string) $row->uuid => self::envelope((string) $row->payload)]);

        $organizationIds = $payloads->map(fn (array $payload): ?int => is_int($payload['organization_id'] ?? null) ? $payload['organization_id'] : null)
            ->filter()->unique()->values()->all();
        $slugs = $organizationIds === []
            ? []
            : Organization::query()->whereIn('id', $organizationIds)->pluck('slug', 'id')->all();

        /** @var LengthAwarePaginator<int, FailedJob> */
        return $page->through(function (stdClass $row) use ($payloads, $slugs): FailedJob {
            $payload = $payloads[(string) $row->uuid];
            $organizationId = $payload['organization_id'] ?? null;

            return new FailedJob(
                uuid: (string) $row->uuid,
                job: is_string($payload['displayName'] ?? null) ? $payload['displayName'] : 'Unknown',
                queue: (string) $row->queue,
                organizationSlug: is_int($organizationId) ? ($slugs[$organizationId] ?? null) : null,
                failedAt: CarbonImmutable::parse((string) $row->failed_at),
                exception: self::exceptionClass((string) $row->exception),
            );
        });
    }

    /**
     * The exception class from a stored exception: the text before the first
     * ":" of its first line, only when it looks like a class name. Never any
     * of the message.
     */
    public static function exceptionClass(string $stored): ?string
    {
        $firstLine = strtok($stored, "\n");
        $candidate = trim(explode(':', $firstLine === false ? '' : $firstLine, 2)[0]);

        return preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $candidate) === 1
            ? ltrim($candidate, '\\')
            : null;
    }

    /**
     * The JSON envelope without the command.
     *
     * @return array<string, mixed>
     */
    private static function envelope(string $payload): array
    {
        $decoded = json_decode($payload, true);

        if (! is_array($decoded)) {
            return [];
        }

        unset($decoded['data']);

        return $decoded;
    }
}
