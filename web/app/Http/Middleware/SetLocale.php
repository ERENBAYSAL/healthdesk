<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /** Sitenin varsayilan dili; web disinda (zamanlanmis komutlar) olusturulan e-postalar da bu dilde hazirlanir. */
    public const DEFAULT_LOCALE = 'tr';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', self::DEFAULT_LOCALE);
        app()->setLocale($locale);

        return $next($request);
    }
}
