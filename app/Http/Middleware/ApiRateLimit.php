<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ApiRateLimit
{
    /**
     * تحديد عدد المحاولات المسموحة لتسجيل الدخول
     */
    public function handle(Request $request, Closure $next, $maxAttempts = 5, $decayMinutes = 15): Response
    {
        $key = $this->resolveRequestSignature($request);
        $attempts = Cache::get($key, 0);

        if ($attempts >= $maxAttempts) {
            return response()->json([
                'message' => 'تم تجاوز الحد المسموح من المحاولات. حاول مرة أخرى بعد ' . $decayMinutes . ' دقيقة.',
                'retry_after' => $decayMinutes * 60
            ], 429);
        }

        $response = $next($request);

        // إذا فشل تسجيل الدخول، زيادة العداد
        if ($response->getStatusCode() === 401) {
            Cache::put($key, $attempts + 1, now()->addMinutes($decayMinutes));
        }

        // إذا نجح تسجيل الدخول، مسح العداد
        if ($response->getStatusCode() === 200) {
            Cache::forget($key);
        }

        return $response;
    }

    /**
     * إنشاء مفتاح فريد للطلب
     */
    protected function resolveRequestSignature(Request $request): string
    {
        return 'login_attempts:' . $request->ip() . ':' . ($request->input('username') ?? 'unknown');
    }
}