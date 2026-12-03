<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Domain\DomainException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class DomainExceptionResponse
{
    /**
     * Turn an unmet business rule into a clear message for the user:
     * a 409 for JSON clients, otherwise a redirect back with an error toast.
     */
    public function __invoke(DomainException $exception, Request $request): Response
    {
        $message = __($exception->getMessage(), $exception->replacements());

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], Response::HTTP_CONFLICT);
        }

        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return back();
    }
}
