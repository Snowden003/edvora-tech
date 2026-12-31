<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockSensitivePaths
{
    /**
     * Reject path traversal attempts and requests for dotfiles (except .well-known).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $rawPath = parse_url($request->getRequestUri(), PHP_URL_PATH);

        if (! is_string($rawPath) || $rawPath === '') {
            $rawPath = '/';
        }

        $decoded = $rawPath;

        // Decode twice so double-encoded traversal payloads cannot slip through.
        for ($i = 0; $i < 2; $i++) {
            $candidate = rawurldecode($decoded);
            if ($candidate === $decoded) {
                break;
            }
            $decoded = $candidate;
        }

        if (str_contains($rawPath, '%00') || str_contains($decoded, "\0")) {
            return $this->notFound();
        }

        $normalized = str_replace('\\', '/', $decoded);

        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                return $this->notFound();
            }

            if ($segment[0] === '.' && $segment !== '.well-known') {
                return $this->notFound();
            }
        }

        return $next($request);
    }

    private function notFound(): Response
    {
        return response('Not Found', 404, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
