<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureInertiaRequestsGetFullPages
{
    /**
     * Blade-only pages cannot be rendered by Inertia. When one of them is
     * requested with the Inertia header (for example, from an Inertia <Link>),
     * return a location response so the client performs a normal full visit
     * instead of opening its invalid-response dialog.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->headers->has('X-Inertia') || ! $request->isMethod('GET')) {
            return $response;
        }

        if ($response->headers->has('X-Inertia')
            || $response->isRedirection()
            || $response->getStatusCode() >= 400
            || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        return Inertia::location($request->fullUrl());
    }
}
