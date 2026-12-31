<?php

namespace App\Http\Controllers\Care\Api;

use App\Models\Appointment;
use App\Support\AppointmentTransitions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /** "Gelecegim" yaniti. "Gelemeyecegim" randevu iptalidir. */
    public function confirm(Request $request, Appointment $appointment): JsonResponse
    {
        abort_unless($appointment->patient_id === $this->patient($request)->id, 403, __('api.forbidden'));
        abort_unless(AppointmentTransitions::attendanceOpen($appointment), 422, __('care.attendance_closed'));

        $appointment->forceFill(['attendance_confirmed_at' => now()])->save();

        return response()->json(['message' => __('care.attendance_saved')]);
    }
}
