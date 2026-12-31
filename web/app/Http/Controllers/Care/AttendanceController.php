<?php

namespace App\Http\Controllers\Care;

use App\Models\Appointment;
use App\Support\AppointmentTransitions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /** "Gelecegim" yaniti. "Gelemeyecegim" mevcut iptal yolunu kullanir, boylece saat bekleyen hastaya acilir. */
    public function confirm(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_unless($appointment->patient_id === $this->patient($request)->id, 403);

        if (! AppointmentTransitions::attendanceOpen($appointment)) {
            return back()->withErrors(['status' => __('care.attendance_closed')]);
        }

        $appointment->forceFill(['attendance_confirmed_at' => now()])->save();

        return redirect()->route('dashboard')->with('status', __('care.attendance_saved'));
    }
}
