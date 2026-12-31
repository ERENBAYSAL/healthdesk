<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mobil uygulamada veli, X-Patient-Id basligiyla cocugu adina islem yapar.
 * $user->patient cocugun kaydini gosterir; yetki kurallari web'deki ActiveProfile ile aynidir.
 */
class ApiActiveProfile
{
    public const HEADER = 'X-Patient-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->role === 'patient') {
            $own = $user->ownPatient();
            $wanted = (int) $request->header(self::HEADER);
            $child = $own !== null && $wanted > 0 && $wanted !== $own->id ? $own->children()->find($wanted) : null;

            // Baskasinin cocugu ya da 18 yasini dolduran cocuk adina islem yapilamaz.
            abort_if($wanted > 0 && $wanted !== $own?->id && ! $child?->isMinor(), 403, __('api.forbidden'));

            $user->setRelation('patient', $child ?? $own);
        }

        return $next($request);
    }
}
