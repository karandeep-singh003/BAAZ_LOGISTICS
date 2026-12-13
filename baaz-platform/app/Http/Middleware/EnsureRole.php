<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side guard for every internal portal page and JSON endpoint.
 *
 *   Route::middleware('role:sales')            only sales (+ the owner)
 *   Route::middleware('role:sales,marketing')  either
 *
 * Signed out (or no OTP step this session)  -> 401  (JSON body for API calls, the sign-in form for browsers)
 * Signed in with another role               -> 403
 * The owner (admin) may open every portal.
 */
class EnsureRole
{
    public const SESSION_KEY = 'internal_verified_user';

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $verified = $user && (int) $request->session()->get(self::SESSION_KEY) === $user->id;
        if (! $user || ! $user->is_active || ($user->isInternal() && ! $verified)) {
            if ($user && ! $user->is_active) {
                Auth::logout();
            }

            return $this->unauthenticated($request);
        }

        if (! $user->hasRole('admin', ...$roles)) {
            abort(403, 'This area is not part of your role.');
        }
        // drivers see their portal in their own language (switchable); office portals stay in English
        if ($user->hasRole('driver') || in_array('driver', $roles, true) && $request->session()->has('team_locale')) {
            $locale = $request->session()->get('team_locale', $user->locale ?: 'hi');
            app()->setLocale(array_key_exists($locale, config('baaz.locales')) ? $locale : 'en');
        }

        return $next($request);
    }

    private function unauthenticated(Request $request): Response
    {
        if ($request->expectsJson() || $request->is('portals/api/*')) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return response()->view('internal.login', ['step' => 'password'], 401);
    }
}
