<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

/**
 * The correlation ID of the current unit of work (request, job or command).
 *
 * It lives in Laravel's Context, so it is written to every log entry and is
 * carried over to jobs queued while it is set.
 */
class RequestId
{
    public const string HEADER = 'X-Request-Id';

    public const string CONTEXT_KEY = 'request_id';

    /**
     * Use the given ID when it is well formed, otherwise generate one.
     */
    public static function start(?string $candidate = null): string
    {
        $id = $candidate !== null && preg_match('/\A[A-Za-z0-9._-]{8,64}\z/', $candidate) === 1
            ? $candidate
            : (string) Str::uuid7();

        Context::add(self::CONTEXT_KEY, $id);

        return $id;
    }

    public static function current(): ?string
    {
        $id = Context::get(self::CONTEXT_KEY);

        return is_string($id) ? $id : null;
    }
}
