<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToHttps
{
    /**
     * Redirect all HTTP requests to HTTPS in production (or when FORCE_HTTPS=true).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $shouldForce = app()->environment('production') || (bool) env('FORCE_HTTPS', false);

        // For local development with Laragon SSL, check if we should force HTTPS
        if ($shouldForce && !$request->isSecure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}