<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TemporaryPasswords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;

class PasswordApiController extends Controller
{
    private const MAX_REQUESTS = 3;

    private const WINDOW_SECONDS = 3600;

    /** Kayitli adrese gecici sifre gonderir; adres kayitli olsun olmasin ayni yanit verilir. */
    public function forgot(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), ['email' => ['required', 'email']]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $email = (string) $request->input('email');
        $key = 'temp-password:' . sha1(Str::lower($email) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_REQUESTS)) {
            return response()->json([
                'message' => __('auth.temp_too_many', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]),
            ], 429);
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);

        $user = User::where('email', $email)->first();

        if ($user) {
            TemporaryPasswords::issue($user);
        }

        return response()->json(['message' => __('auth.temp_sent')]);
    }

    public function change(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed', 'different:current_password'],
        ], ['password.different' => __('ui.password_same')]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (! Hash::check((string) $request->current_password, $user->password)) {
            $message = Lang::has('validation.current_password') ? __('validation.current_password') : 'The current password is incorrect.';

            return response()->json(['errors' => ['current_password' => [$message]]], 422);
        }

        // Kullanici modelindeki degisiklik denetim kaydina otomatik yazilir (yalnizca alan adi).
        $user->update(['password' => Hash::make((string) $request->password)]);
        TemporaryPasswords::clearFor($user);

        // Bu cihaz disindaki tum oturumlar kapatilir.
        $current = $user->currentAccessToken();

        if ($current instanceof PersonalAccessToken) {
            $user->tokens()->where('id', '!=', $current->id)->delete();
        }

        return response()->json(['updated' => true]);
    }
}
