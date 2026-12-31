<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ];

        // Gelistirme sunucusu (npm run dev) ve ayrintili hata sayfasi kendi satir ici kodlarini kullanir.
        if (! Vite::isRunningHot() && ! (config('app.debug') && $response->getStatusCode() === 500)) {
            $headers['Content-Security-Policy'] = $this->policy($nonce);
        }

        // HSTS yalnizca canlida ve https uzerinden gonderilir; yerel gelistirmeyi etkilemez.
        if ($request->isSecure() && app()->environment('production')) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /**
     * Yalnizca kendi dosyalarimiz ve bu yanita ozel anahtari tasiyan satir ici betikler calisir; sayfaya sizdirilan betik calismaz.
     * Alpine ifadeleri 'unsafe-eval', style="..." nitelikleri 'unsafe-inline' (yalnizca stil) gerektirir.
     */
    private function policy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
