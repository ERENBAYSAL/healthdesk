<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\Measurement;
use App\Models\Prescription;
use App\Support\Attention;
use App\Support\MedicationSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'staff') {
            return redirect()->route('staff.home');
        }

        if ($user->role === 'patient') {
            $patient = $user->patient;
            $appointments = $patient
                ? $patient->appointments()->with('doctor.user')->orderBy('scheduled_at')->get()
                : collect();

            $waitlistNotifications = $patient
                ? $patient->waitlistEntries()->where('status', 'notified')->with('doctor.user')->get()
                : collect();

            $upcomingCount = $appointments
                ->whereIn('status', ['pending', 'confirmed'])
                ->filter(fn ($a) => $a->scheduled_at->isFuture())
                ->count();

            $completedCount = $appointments->where('status', 'completed')->count();

            $unpaidInvoices = $patient
                ? Invoice::where('status', '!=', 'paid')->whereHas('appointment', fn ($q) => $q->where('patient_id', $patient->id))->get()
                : collect();

            $latestPrescription = $patient
                ? Prescription::with(['items', 'appointment.doctor.user'])
                    ->whereHas('appointment', fn ($q) => $q->where('patient_id', $patient->id))
                    ->latest()->first()
                : null;

            return view('dashboard', [
                'patient' => $patient,
                'unpaidInvoices' => $unpaidInvoices,
                'latestPrescription' => $latestPrescription,
                'todayMedicines' => $patient ? MedicationSchedule::forDay($patient) : collect(),
                'latestMeasurements' => $patient ? Measurement::where('patient_id', $patient->id)->orderByDesc('measured_at')->get()->unique('type')->values() : collect(),
                'recentLabs' => $patient ? $patient->labResults()->orderByDesc('tested_at')->take(4)->get() : collect(),
                'appointments' => $appointments,
                'patientProfileMissing' => ! $patient,
                'waitlistNotifications' => $waitlistNotifications,
                'upcomingCount' => $upcomingCount,
                'completedCount' => $completedCount,
            ]);
        }

        if ($user->role === 'doctor') {
            $doctor = $user->doctor;
            $relations = ['patient.user', 'prescription'];
            $todayAppointments = collect();
            $upcomingAppointments = collect();

            if ($doctor) {
                $dayStart = now()->startOfDay();
                $dayEnd = now()->endOfDay();

                $today = $doctor->appointments()->with($relations)
                    ->whereBetween('scheduled_at', [$dayStart, $dayEnd])
                    ->orderBy('scheduled_at')
                    ->get();

                // Gunu gecmis ama hala sonuclanmamis (onayli) randevular da burada gorunur: tamamla ya da gelmedi isaretlenmeli.
                $overdue = $doctor->appointments()->with($relations)
                    ->where('status', 'confirmed')
                    ->where('scheduled_at', '<', $dayStart)
                    ->orderByDesc('scheduled_at')
                    ->take(10)
                    ->get()
                    ->reverse();

                $todayAppointments = $overdue->concat($today)->values();

                $upcomingAppointments = $doctor->appointments()->with($relations)
                    ->where('scheduled_at', '>', $dayEnd)
                    ->orderBy('scheduled_at')
                    ->take(8)
                    ->get();
            }

            $doctorStats = null;

            if ($doctor) {
                $todayCount = $doctor->appointments()->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])->count();
                $weekCount = $doctor->appointments()
                    ->whereBetween('scheduled_at', [now()->startOfWeek(), now()->endOfWeek()])
                    ->count();
                $totalPatients = $doctor->appointments()->distinct('patient_id')->count('patient_id');
                $totalAppts = $doctor->appointments()->count();
                $completedAppts = $doctor->appointments()->where('status', 'completed')->count();
                $completionRate = $totalAppts > 0 ? round(($completedAppts / $totalAppts) * 100) : 0;

                $nextAppointment = $doctor->appointments()
                    ->where('status', 'confirmed')
                    ->where('scheduled_at', '>=', now())
                    ->orderBy('scheduled_at')
                    ->with('patient.user')
                    ->first();

                $doctorStats = [
                    'today' => $todayCount,
                    'week' => $weekCount,
                    'totalPatients' => $totalPatients,
                    'completionRate' => $completionRate,
                    'nextAppointment' => $nextAppointment,
                ];
            }

            return view('dashboard', [
                'appointments' => collect(),
                'todayAppointments' => $todayAppointments,
                'upcomingAppointments' => $upcomingAppointments,
                'doctorProfileMissing' => ! $doctor,
                'doctorStats' => $doctorStats,
                'attention' => $doctor ? Attention::for($doctor) : collect(),
                'labTestOptions' => array_keys(LabResultWebController::referenceRanges()),
                'withoutNote' => $doctor ? $this->withoutNote($doctor) : collect(),
            ]);
        }

        return view('dashboard', ['appointments' => collect()]);
    }

    /** Son 30 gunde tamamlanmis ama muayene notu yazilmamis randevular. */
    private function withoutNote(Doctor $doctor): Collection
    {
        return $doctor->appointments()->with('patient.user')
            ->where('status', 'completed')
            ->whereBetween('scheduled_at', [now()->subDays(30), now()])
            ->whereNotIn('id', Encounter::where('doctor_id', $doctor->id)->select('appointment_id'))
            ->orderByDesc('scheduled_at')->limit(6)->get();
    }
}
