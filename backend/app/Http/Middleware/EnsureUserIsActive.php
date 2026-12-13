<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Your account has been deactivated. Please contact the admin.',
                ], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors([
                'email' => 'Your account has been deactivated. Please contact the admin.',
            ]);
        }

        if ($user && $user->must_change_password && ! $request->is('change-password')) {
            if ($request->is('api/*') || $request->expectsJson()) {
                if (! $request->is('api/change-password', 'api/logout', 'api/me')) {
                    return response()->json([
                        'message' => 'You must change your temporary password before continuing.',
                        'must_change_password' => true,
                    ], 403);
                }

                return $next($request);
            }

            return redirect('/change-password');
        }

        return $next($request);
    }
}
