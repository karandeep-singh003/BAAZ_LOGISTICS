<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * English lives at "/", other languages under a prefix: /hi, /pa, /mr, /gu.
 * The {locale} route parameter is consumed here so controllers never see it.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locales = array_keys(config('baaz.locales'));
        $locale = $request->route('locale');

        if ($locale && in_array($locale, $locales, true)) {
            app()->setLocale($locale);
            URL::defaults(['locale' => $locale]);
            $request->route()->forgetParameter('locale');
        } else {
            app()->setLocale('en');
        }

        return $next($request);
    }
}
