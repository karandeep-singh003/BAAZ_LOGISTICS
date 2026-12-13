<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline browser hardening for every public + portal response.
 * The edge (Cloudflare WAF / CDN) adds DDoS + bot protection in production; see docs/DEPLOYMENT.md.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin*', 'livewire*', 'filament*')) {
            // Filament manages its own assets/inline scripts; it still must never be indexed
            return $this->private($next($request));
        }

        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $dev = app()->isLocal() ? ' http://127.0.0.1:5173 http://localhost:5173 ws://127.0.0.1:5173 ws://localhost:5173' : '';
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-$nonce' https://www.googletagmanager.com https://checkout.razorpay.com".$dev,
            "style-src 'self' 'unsafe-inline'".$dev,
            "img-src 'self' data: blob: https://www.google-analytics.com https://www.googletagmanager.com",
            "font-src 'self' data:".$dev,
            "connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com https://api.razorpay.com".$dev,
            'frame-src https://www.google.com https://maps.google.com https://api.razorpay.com https://checkout.razorpay.com',
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), payment=(self)');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->is('portal', 'portal/*', 'portals', 'portals/*', 'api/*', 't/*')) {
            $this->private($response);
        }
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }

    /** Internal and personal pages: never indexed, cached or followed by search engines. */
    private function private(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
