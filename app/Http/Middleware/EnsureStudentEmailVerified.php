<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentEmailVerified
{
    /**
     * Require students to verify their email address with a one-time code.
     * Teachers/admins are managed internally and are not blocked here.
     */
    public function handle(Request $request, Closure $next, string $redirectToRoute = 'otp.show'): Response
    {
        $user = $request->user();

        if ($user && $user->role === 'student' && ! $user->hasVerifiedEmail()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your email address is not verified. Please verify it with the code sent to your email.',
                    'errors' => [
                        'code' => ['Your email address is not verified.'],
                    ],
                    'data' => null,
                ], 403);
            }

            return redirect()->guest(route($redirectToRoute));
        }

        return $next($request);
    }
}
