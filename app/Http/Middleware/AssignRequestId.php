<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\RequestId;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestId
{
    /**
     * Give the request a correlation ID, add it to the log context and echo it on the response.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $id = RequestId::start($request->headers->get(RequestId::HEADER));

        $response = $next($request);

        $response->headers->set(RequestId::HEADER, $id);

        return $response;
    }
}
