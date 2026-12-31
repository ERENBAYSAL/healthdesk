<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TemporaryPasswords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    private const MAX_REQUESTS = 3;

    private const WINDOW_SECONDS = 3600;

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kayitli adrese gecici bir sifre gonderir.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = (string) $request->input('email');
        $key = 'temp-password:' . sha1(Str::lower($email) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_REQUESTS)) {
            throw ValidationException::withMessages([
                'email' => __('auth.temp_too_many', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);

        // Adres kayitli olsun olmasin ayni yanit verilir: hesabin varligi disaridan ogrenilemez.
        $user = User::where('email', $email)->first();

        if ($user) {
            TemporaryPasswords::issue($user);
        }

        return back()->with('status', __('auth.temp_sent'));
    }
}
