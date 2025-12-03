<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Add baseline security headers (CSP can be tuned per project needs).
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer-when-downgrade');
        $response->headers->set('X-XSS-Protection', '0'); // modern browsers ignore, rely on CSP

        // Only set HSTS when using HTTPS to avoid lock-in during local dev
        if ($request->isSecure()) {
            // max-age=6 months, includeSubDomains optional; preload optional (enable after validation)
            $response->headers->set('Strict-Transport-Security', 'max-age=15552000; includeSubDomains');
        }

        // Basic CSP allowing required CDNs (Bootstrap, Font Awesome, Google Fonts) - HTTPS only
        // Adjust per your production asset strategy (prefer self-hosting or Vite in the long term)
        $csp = [
            "default-src 'self'",
            // Allow JS from self and known CDNs (HTTPS only)
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://code.jquery.com",
            // Allow CSS from self and CDNs + inline (Bootstrap/FontAwesome/Google Fonts) (HTTPS only)
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com",
            // Images (HTTPS preferred)
            "img-src 'self' data: blob: https:",
            // Fonts (Google Fonts) (HTTPS only)
            "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com",
            // XHR / fetch
            "connect-src 'self'",
            // Framing
            "frame-ancestors 'self'",
            // Force HTTPS for all resources
            'upgrade-insecure-requests',
        ];
        $response->headers->set('Content-Security-Policy', implode('; ', $csp));

        return $response;
    }
}