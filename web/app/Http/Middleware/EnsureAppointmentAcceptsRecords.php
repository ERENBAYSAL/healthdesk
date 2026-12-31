<?php

namespace App\Http\Middleware;

use App\Models\Appointment;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EnsureAppointmentAcceptsRecords
{
    public function handle(Request $request, Closure $next): Response
    {
        $appointment = $request->route('appointment');

        if (! $appointment instanceof Appointment) {
            $appointment = Appointment::find($appointment);
        }

        // Once sahiplik: baska doktorun randevusuna durum bilgisi sizdirilmaz.
        abort_unless($appointment && Gate::allows('manageRecords', $appointment), 403);

        if (! $appointment->acceptsClinicalRecords()) {
            return redirect()->route('dashboard')
                ->withErrors(['records' => __('flash.records_not_allowed')]);
        }

        return $next($request);
    }
}
