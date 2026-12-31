<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Support\FamilyAccounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;

class AccountApiController extends Controller
{
    /** Hasta hesabini siler; web'deki hesap silme ile ayni kurallar (cop kutusundan geri alinabilir). */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'patient') {
            return response()->json(['message' => __('api.patients_only')], 403);
        }

        $validator = Validator::make($request->all(), ['password' => ['required', 'string']]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (! Hash::check((string) $request->input('password'), $user->password)) {
            $message = Lang::has('validation.current_password') ? __('validation.current_password') : 'The current password is incorrect.';

            return response()->json(['errors' => ['password' => [$message]]], 422);
        }

        $patient = $user->ownPatient();

        if ($patient) {
            $upcoming = Appointment::whereIn('patient_id', FamilyAccounts::ids($patient))
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('scheduled_at', '>', now())
                ->count();

            if ($upcoming > 0) {
                return response()->json(['message' => __('flash.delete_blocked_upcoming', ['count' => $upcoming])], 422);
            }
        }

        DB::transaction(function () use ($user, $patient) {
            $user->tokens()->delete();
            if ($patient) {
                FamilyAccounts::delete($patient);
                $patient->delete();
            }
            $user->delete();
        });

        return response()->json(['deleted' => true]);
    }
}
