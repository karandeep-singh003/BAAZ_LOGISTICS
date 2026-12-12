<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only active customer accounts use the portal; staff are sent to the admin panel. */
class EnsurePortalUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->is_active) {
            auth()->logout();

            return redirect()->route('portal.login');
        }
        if ($user->isStaff()) {
            return redirect('/admin');
        }
        if (! $user->isCustomer()) {
            abort(403);
        }
        app()->setLocale($user->locale ?: 'en');

        return $next($request);
    }
}
