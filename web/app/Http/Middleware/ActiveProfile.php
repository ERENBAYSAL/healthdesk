<?php

namespace App\Http\Middleware;

use App\Models\Patient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Veli cocugu adina islem yaparken $user->patient cocugun kaydini gosterir.
 * Boylece randevu, tahlil, fatura ve asistan ekranlari ve yetki kurallari ek kod olmadan cocuk icin calisir.
 */
class ActiveProfile
{
    public const SESSION_KEY = 'active_profile';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        View::share(['actingChild' => null, 'ownPatient' => null, 'familyChildren' => collect()]);

        if (! $user || $user->role !== 'patient' || ! ($own = $user->ownPatient())) {
            return $next($request);
        }

        // 18 yasini dolduranlar velisinin hesabindan yonetilemez.
        $children = $own->children()->with('user')->orderBy('birth_date')->get()->filter(fn (Patient $child) => $child->isMinor())->values();

        if ($request->isMethod('GET') && $request->has('profile')) {
            $wanted = $children->firstWhere('id', $request->integer('profile'));
            $wanted ? $request->session()->put(self::SESSION_KEY, $wanted->id) : $request->session()->forget(self::SESSION_KEY);
            $request->session()->forget('assistant_context');

            return redirect()->to($request->fullUrlWithoutQuery(['profile']));
        }

        $child = $children->firstWhere('id', $request->session()->get(self::SESSION_KEY));

        $user->setRelation('patient', $child ?? $own);

        View::share(['actingChild' => $child, 'ownPatient' => $own, 'familyChildren' => $children]);

        return $next($request);
    }
}
