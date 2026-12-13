<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only active customer accounts use the customer portal; employee accounts get 403 (they have their own portals). */
class EnsurePortalUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->is_active) {
            auth()->logout();

            return redirect()->route('portal.login');
        }
        if (! $user->isCustomer()) {
            abort(403);
        }
        app()->setLocale($user->locale ?: 'en');

        return $next($request);
    }
}
