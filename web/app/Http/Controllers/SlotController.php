<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Support\SlotFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class SlotController extends Controller
{
    public function index(Request $request, Doctor $doctor): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'patient') {
            return response()->json(['message' => __('api.patients_only')], 403);
        }

        $validator = Validator::make($request->query(), [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . today()->addDays(SlotFinder::HORIZON_DAYS)->toDateString()],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $patient = $user->patient;

        if (! $patient) {
            return response()->json(['message' => __('api.complete_profile_first')], 422);
        }

        $date = Carbon::createFromFormat('Y-m-d', (string) $request->query('date'), config('app.timezone'))->startOfDay();
        $result = SlotFinder::forDate($patient, $doctor, $date);

        return response()->json([
            'date' => $date->toDateString(),
            'doctor_id' => $doctor->id,
            'slots' => $result['slots'],
            'message' => $result['message'],
        ]);
    }
}
