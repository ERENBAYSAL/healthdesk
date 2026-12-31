<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\TemporaryPasswords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ], ['password.different' => __('ui.password_same')]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        // Sifre degisince diger cihazlardaki oturumlar kapanir (mobil uygulamadaki kuralla ayni); bu oturum acik kalir.
        $request->user()->tokens()->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        // Gecici sifre kaydi (varsa) artik gereksiz: yan menudeki uyari kapanir.
        TemporaryPasswords::clearFor($request->user());

        return back()->with('status', 'password-updated');
    }
}
