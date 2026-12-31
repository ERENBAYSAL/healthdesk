<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Appointment;
use App\Support\FamilyAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if ($request->user()->role !== 'patient') {
            abort(403);
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $patient = $user->ownPatient();

        if ($patient) {
            $upcoming = Appointment::whereIn('patient_id', FamilyAccounts::ids($patient))
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('scheduled_at', '>', now())
                ->count();

            if ($upcoming > 0) {
                return back()->withErrors(
                    ['password' => __('flash.delete_blocked_upcoming', ['count' => $upcoming])],
                    'userDeletion'
                );
            }
        }

        Auth::logout();

        // Hesap ve hasta kaydi birlikte silinir (yonetici silmesiyle ayni); cop kutusundan ikisi birden geri alinabilir.
        DB::transaction(function () use ($user, $patient) {
            if ($patient) {
                FamilyAccounts::delete($patient);
                $patient->delete();
            }
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
