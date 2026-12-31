<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TemporaryPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const TOKEN_LIFETIME_DAYS = 30;

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:3', 'max:255', 'regex:/^[\p{L}\s\'-]+$/u'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::defaults()],
            'terms' => ['required', 'accepted'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Rol istemciden alinmaz: genel kayit yalnizca hasta hesabi olusturur.
        // Doktor ve yonetici hesaplarini yalnizca yonetici olusturabilir.
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'patient',
            'terms_accepted_at' => now(),
        ]);

        return response()->json([
            'user' => $user,
            'token' => $this->issueToken($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            // Gecici sifre ikinci secenek olarak denenir (web ile ayni kural).
            $user = TemporaryPasswords::consume((string) $request->email, (string) $request->password);
        }

        if (! $user) {
            return response()->json(['message' => __('api.invalid_credentials')], 401);
        }

        return response()->json([
            'user' => $user,
            'token' => $this->issueToken($user),
            'must_change_password' => TemporaryPasswords::mustChange($user),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('api.logged_out')]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        // Gecici sifreyle girilip kendi sifresi belirlenmediyse uygulama uyari gosterir.
        return response()->json(array_merge($user->toArray(), [
            'must_change_password' => TemporaryPasswords::mustChange($user),
        ]));
    }

    private function issueToken(User $user): string
    {
        return $user->createToken('auth_token', ['*'], now()->addDays(self::TOKEN_LIFETIME_DAYS))->plainTextToken;
    }
}
