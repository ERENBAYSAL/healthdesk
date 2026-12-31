<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        if (! $this->canOpen($request->session()->get('url.intended'), $request->user()->role)) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Giristen once acilmak istenen sayfa bu role kapaliysa (ornek: randevu sayfasi ve yonetici) panele gidilir.
     */
    private function canOpen(?string $url, string $role): bool
    {
        if ($url === null) {
            return true;
        }

        try {
            $middleware = Route::getRoutes()->match(Request::create($url))->gatherMiddleware();
        } catch (HttpExceptionInterface) {
            return true;
        }

        foreach ($middleware as $name) {
            if (! is_string($name)) {
                continue;
            }

            if ($name === 'admin' && $role !== 'admin') {
                return false;
            }

            if (str_starts_with($name, 'role:') && ! in_array($role, explode(',', substr($name, 5)), true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
