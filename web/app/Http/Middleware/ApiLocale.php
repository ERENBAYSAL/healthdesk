<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiLocale
{
    public const SUPPORTED = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    /** API dili Accept-Language basligindan secilir; desteklenmeyen ya da bos ise Turkce. */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = 'tr';

        foreach (explode(',', (string) $request->header('Accept-Language', '')) as $part) {
            $code = strtolower(substr(trim(explode(';', $part)[0]), 0, 2));

            if (in_array($code, self::SUPPORTED, true)) {
                $locale = $code;
                break;
            }
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
