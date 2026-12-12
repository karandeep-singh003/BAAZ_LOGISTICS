<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * First-touch attribution: remembers UTM tags, landing page and referrer for the session,
 * so every lead records which campaign / page brought it in (see admin → Leads by source).
 */
class CaptureAttribution
{
    public const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->ajax() && ! $request->session()->has('attribution')) {
            $utm = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => Str::limit((string) $request->query($k), 100, '') ?: null])->all();
            $referrer = (string) $request->headers->get('referer');
            if (! $utm['utm_source'] && $referrer && ! str_contains($referrer, $request->getHost())) {
                $utm['utm_source'] = parse_url($referrer, PHP_URL_HOST);
                $utm['utm_medium'] = 'referral';
            }
            $request->session()->put('attribution', $utm + [
                'landing_page' => Str::limit($request->getRequestUri(), 250, ''),
                'referrer' => Str::limit($referrer, 250, '') ?: null,
            ]);
        }

        return $next($request);
    }

    public static function forLead(Request $request): array
    {
        $a = (array) $request->session()->get('attribution', []);
        $a['utm_source'] ??= 'direct';
        $a['utm_medium'] ??= '(none)';
        $a['source_page'] = Str::limit((string) $request->headers->get('referer') ?: $request->getRequestUri(), 250, '');

        return array_intersect_key($a, array_flip([...self::KEYS, 'landing_page', 'referrer', 'source_page']));
    }
}
