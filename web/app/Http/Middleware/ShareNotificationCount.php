<?php

namespace App\Http\Middleware;

use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Prescription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareNotificationCount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role === 'patient' && $user->patient) {
            $lastSeen = $request->session()->get('medical_records_last_seen');
            $patientId = $user->patient->id;

            $prescriptionCount = Prescription::whereHas('appointment', fn ($q) => $q->where('patient_id', $patientId))
                ->when($lastSeen, fn ($q) => $q->where('created_at', '>', $lastSeen))
                ->count();

            $labCount = LabResult::where('patient_id', $patientId)
                ->when($lastSeen, fn ($q) => $q->where('created_at', '>', $lastSeen))
                ->count();

            $invoiceCount = Invoice::whereHas('appointment', fn ($q) => $q->where('patient_id', $patientId))
                ->when($lastSeen, fn ($q) => $q->where('created_at', '>', $lastSeen))
                ->count();

            $encounterCount = Encounter::where('patient_id', $patientId)
                ->when($lastSeen, fn ($q) => $q->where('created_at', '>', $lastSeen))
                ->count();

            View::share('medicalRecordsNotificationCount', $prescriptionCount + $labCount + $invoiceCount + $encounterCount);
        } else {
            View::share('medicalRecordsNotificationCount', 0);
        }

        View::share('unreadNotificationCount', $user ? $user->unreadNotifications()->count() : 0);

        return $next($request);
    }
}
