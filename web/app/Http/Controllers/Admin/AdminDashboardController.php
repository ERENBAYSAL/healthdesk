<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\TriageResult;
use App\Models\User;
use App\Services\WaitlistNotifier;
use App\Support\AdminExport;
use App\Support\BookingRules;
use App\Support\FamilyAccounts;
use App\Support\Specialties;
use App\Support\TemporaryPasswords;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $range = $request->get('range', '7');

        if ($range === 'month') {
            $end = now();
            $totalDays = (int) now()->startOfMonth()->diffInDays($end);
        } elseif ($range === '30') {
            $end = now();
            $totalDays = 29;
        } else {
            $range = '7';
            $end = now();
            $totalDays = 6;
        }

        $weeklyData = collect(range($totalDays, 0))->map(function ($daysAgo) use ($end, $totalDays) {
            $date = $end->copy()->subDays($daysAgo);

            return [
                'label' => $totalDays <= 6 ? $date->translatedFormat('D') : $date->format('d.m'),
                'count' => Appointment::whereDate('scheduled_at', $date->format('Y-m-d'))->count(),
            ];
        });

        $maxCount = max($weeklyData->max('count'), 1);

        $topDoctors = Doctor::withCount(['appointments' => fn ($query) => $query->where('status', '!=', 'cancelled')])
            ->with('user')
            ->orderByDesc('appointments_count')
            ->take(5)
            ->get();

        $monthlyRevenue = Invoice::where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $unpaidInvoicesCount = Invoice::where('status', '!=', 'paid')->count();

        $newPatientsWeek = Patient::where('created_at', '>=', now()->subWeek())->count();

        $sgkCoveredTotal = Invoice::where('status', 'paid')->sum('sgk_covered_amount');
        $patientPaidTotal = Invoice::where('status', 'paid')->sum('patient_payable_amount');
        $sgkPatientCount = Patient::where('has_sgk', true)->count();

        $triageTotal = TriageResult::count();
        $triageBySpecialty = TriageResult::selectRaw('specialty, count(*) as total')
            ->groupBy('specialty')
            ->orderByDesc('total')
            ->take(5)
            ->get();
        $triageByUrgency = [
            'critical' => TriageResult::where('urgency_level', 'critical')->count(),
            'moderate' => TriageResult::where('urgency_level', 'moderate')->count(),
            'low' => TriageResult::where('urgency_level', 'low')->count(),
        ];

        return view('admin.dashboard', [
            'selectedRange' => $range,
            'patientCount' => Patient::count(),
            'doctorCount' => Doctor::count(),
            'appointmentCount' => Appointment::count(),
            'pendingCount' => Appointment::where('status', 'pending')->count(),
            'weeklyData' => $weeklyData,
            'maxCount' => $maxCount,
            'topDoctors' => $topDoctors,
            'monthlyRevenue' => $monthlyRevenue,
            'unpaidInvoicesCount' => $unpaidInvoicesCount,
            'newPatientsWeek' => $newPatientsWeek,
            'triageTotal' => $triageTotal,
            'triageBySpecialty' => $triageBySpecialty,
            'triageByUrgency' => $triageByUrgency,
            'sgkCoveredTotal' => $sgkCoveredTotal,
            'patientPaidTotal' => $patientPaidTotal,
            'sgkPatientCount' => $sgkPatientCount,
        ]);
    }

    public function patients(Request $request): View
    {
        $patients = AdminExport::patientQuery($request)
            ->withCount('appointments')
            ->with(['appointments' => fn ($visits) => $visits->with('doctor.user')->orderByDesc('scheduled_at')->limit(4)])
            ->paginate(24)->withQueryString();

        $debts = Invoice::where('invoices.status', '!=', 'paid')
            ->join('appointments', 'appointments.id', '=', 'invoices.appointment_id')
            ->whereIn('appointments.patient_id', $patients->pluck('id'))
            ->groupBy('appointments.patient_id')
            ->selectRaw('appointments.patient_id, sum(invoices.patient_payable_amount) as debt')
            ->pluck('debt', 'patient_id');

        return view('admin.patients', [
            'patients' => $patients,
            'totals' => Patient::totals(),
            'debts' => $debts,
            'filter' => AdminExport::patientFilter($request),
        ]);
    }

    public function doctors(Request $request): View
    {
        $doctors = Doctor::with('user')
            ->when($request->search, function ($query, $search) {
                $query->where('specialty', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            })
            ->orderByDesc('created_at')
            ->get();

        return view('admin.doctors', compact('doctors'));
    }

    public function appointments(Request $request): View
    {
        $appointments = Appointment::with(['patient.user', 'doctor.user', 'invoice'])
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->whereHas('patient.user', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('doctor.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('admin.appointments', compact('appointments'));
    }

    public function markInvoicePaid(Invoice $invoice): RedirectResponse
    {
        if ($invoice->status !== 'paid') {
            $invoice->markAsPaid();
        }

        return redirect()->route('admin.appointments')->with('status', __('flash.invoice_marked_paid'));
    }

    public function storeDoctor(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', Password::defaults()],
            'specialty' => ['required', 'string', Rule::in(Specialties::keys())],
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'doctor',
            ]);

            Doctor::create([
                'user_id' => $user->id,
                'specialty' => $request->specialty,
                'consultation_fee' => $request->input('consultation_fee') ?? 500,
            ]);
        });

        return redirect()->route('admin.doctors')->with('status', __('flash.doctor_added'));
    }

    public function storePatient(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', Password::defaults()],
            'tc_no' => 'required|digits:11|unique:patients',
            'birth_date' => 'required|date|before:tomorrow',
            'phone' => 'required|string',
        ]);

        DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'patient',
            ]);

            Patient::create([
                'user_id' => $user->id,
                'tc_no' => $request->tc_no,
                'birth_date' => $request->birth_date,
                'phone' => $request->phone,
            ]);
        });

        return redirect()->route('admin.patients')->with('status', __('flash.patient_added'));
    }

    public function updatePatient(Request $request, Patient $patient): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($patient->user_id)],
            'tc_no' => ['required', 'digits:11', Rule::unique('patients', 'tc_no')->ignore($patient->id)],
            'birth_date' => 'required|date|before:tomorrow',
            'phone' => 'required|string',
            'new_password' => ['nullable', 'string', Password::defaults()],
        ]);

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if ($request->filled('new_password')) {
            $userData['password'] = Hash::make($request->new_password);
        }

        $patient->user->update($userData);
        $request->filled('new_password') && TemporaryPasswords::clearFor($patient->user);

        // Cocuga gercek bir e-posta verildiginde kayit velisinden ayrilir ve kendi hesabi olur.
        if ($patient->guardian_id !== null && ! FamilyAccounts::isPlaceholder($request->email)) {
            $patient->update(['guardian_id' => null]);
        }

        $patient->update([
            'tc_no' => $request->tc_no,
            'birth_date' => $request->birth_date,
            'phone' => $request->phone,
            'has_sgk' => $request->has('has_sgk'),
        ]);

        return redirect()->route('admin.patients')->with('status', __('flash.patient_updated'));
    }

    public function destroyPatient(Patient $patient): RedirectResponse
    {
        if ($blocked = $this->deleteBlockedByUpcoming('patient_id', $patient->id)) {
            return redirect()->route('admin.patients')->withErrors(['delete' => $blocked]);
        }

        FamilyAccounts::delete($patient);
        $patient->user->delete();
        $patient->delete();

        return redirect()->route('admin.patients')->with('status', __('flash.patient_deleted'));
    }

    public function updateDoctor(Request $request, Doctor $doctor): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($doctor->user_id)],
            'specialty' => ['required', 'string', Rule::in(Specialties::keys())],
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'new_password' => ['nullable', 'string', Password::defaults()],
        ]);

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if ($request->filled('new_password')) {
            $userData['password'] = Hash::make($request->new_password);
        }

        $doctor->user->update($userData);
        $request->filled('new_password') && TemporaryPasswords::clearFor($doctor->user);

        $doctor->update(array_filter([
            'specialty' => $request->specialty,
            'consultation_fee' => $request->input('consultation_fee'),
        ], fn ($value) => $value !== null));

        return redirect()->route('admin.doctors')->with('status', __('flash.doctor_updated'));
    }

    public function destroyDoctor(Doctor $doctor): RedirectResponse
    {
        if ($blocked = $this->deleteBlockedByUpcoming('doctor_id', $doctor->id)) {
            return redirect()->route('admin.doctors')->withErrors(['delete' => $blocked]);
        }

        $doctor->user->delete();
        $doctor->delete();

        return redirect()->route('admin.doctors')->with('status', __('flash.doctor_deleted'));
    }

    private function deleteBlockedByUpcoming(string $column, int $id): ?string
    {
        $upcoming = Appointment::where($column, $id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('scheduled_at', '>', now())
            ->count();

        return $upcoming > 0 ? __('flash.delete_blocked_upcoming', ['count' => $upcoming]) : null;
    }

    public function trash(): View
    {
        $trashedPatients = Patient::onlyTrashed()->with('user')->orderByDesc('deleted_at')->get();
        $trashedDoctors = Doctor::onlyTrashed()->with('user')->orderByDesc('deleted_at')->get();

        return view('admin.trash', compact('trashedPatients', 'trashedDoctors'));
    }

    public function restorePatient(int $id): RedirectResponse
    {
        $patient = Patient::onlyTrashed()->findOrFail($id);
        $patient->restore();
        $patient->user?->restore();
        FamilyAccounts::restore($patient);

        return redirect()->route('admin.trash')->with('status', __('flash.patient_restored'));
    }

    public function restoreDoctor(int $id): RedirectResponse
    {
        $doctor = Doctor::onlyTrashed()->findOrFail($id);
        $doctor->restore();
        $doctor->user?->restore();

        return redirect()->route('admin.trash')->with('status', __('flash.doctor_restored'));
    }

    public function editAppointment(Appointment $appointment): View
    {
        $appointment->load('patient.user', 'doctor.user');

        return view('admin.edit-appointment', compact('appointment'));
    }

    public function updateAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,completed,cancelled,no_show',
            'scheduled_at' => 'required|date',
        ]);

        $previousSlot = $appointment->scheduled_at->copy();
        $wasActive = in_array($appointment->status, ['pending', 'confirmed'], true);

        $newSlot = Carbon::parse($request->scheduled_at);

        // Saat degisiyorsa ve randevu aktif kalacaksa mesai, izin ve cakisma kurallari denetlenir;
        // yalnizca durum degisikligi ya da iptal bu kurallara takilmaz.
        if (in_array($request->status, ['pending', 'confirmed'], true) && ! $newSlot->equalTo($previousSlot)) {
            $violation = BookingRules::slotViolation($appointment->doctor_id, $newSlot);

            if (! $violation && Appointment::where('patient_id', $appointment->patient_id)
                ->where('id', '!=', $appointment->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('scheduled_at', $newSlot)
                ->exists()) {
                $violation = ['key' => 'flash.patient_double_booked', 'replace' => []];
            }

            if ($violation) {
                return back()->withErrors(['scheduled_at' => __($violation['key'], $violation['replace'])])->withInput();
            }
        }

        try {
            $appointment->update([
                'status' => $request->status,
                'scheduled_at' => $request->scheduled_at,
            ]);
        } catch (QueryException $e) {
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            // Ayni doktor ve saatte baska bir randevu var (benzersiz indeks).
            return back()->withErrors(['scheduled_at' => __('flash.slot_taken')])->withInput();
        }

        // Eski saat bosaldiysa (iptal ya da baska saate tasima) bekleme listesindeki siradaki hastaya teklif edilir.
        $cancelled = $appointment->wasChanged('status') && $appointment->status === 'cancelled';
        $moved = $appointment->wasChanged('scheduled_at') && in_array($appointment->status, ['pending', 'confirmed'], true);

        if ($wasActive && ($cancelled || $moved) && $previousSlot->isFuture()) {
            WaitlistNotifier::notifyNext($appointment->doctor_id, $previousSlot);
        }

        return redirect()->route('admin.appointments')->with('status', __('flash.appointment_updated'));
    }

    public function destroyAppointment(Appointment $appointment): RedirectResponse
    {
        $hasRecords = $appointment->prescription()->exists()
            || $appointment->invoice()->exists()
            || LabResult::where('appointment_id', $appointment->id)->exists()
            || Encounter::where('appointment_id', $appointment->id)->exists();

        if ($hasRecords) {
            return redirect()->route('admin.appointments')->with('status', __('flash.appointment_has_records'));
        }

        $appointment->delete();

        return redirect()->route('admin.appointments')->with('status', __('flash.appointment_deleted'));
    }

    public function payments(Request $request): View
    {
        $payments = Invoice::where('status', 'paid')
            ->with('appointment.patient.user', 'appointment.doctor.user')
            ->when($request->search, function ($query, $search) {
                $query->whereHas('appointment.patient.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            })
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(25)->withQueryString();

        $paid = Invoice::where('status', 'paid');

        return view('admin.payments', [
            'payments' => $payments,
            'totals' => [
                'month' => (float) (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
                'sgk' => (float) (clone $paid)->sum('sgk_covered_amount'),
                'patient' => (float) (clone $paid)->sum('patient_payable_amount'),
            ],
        ]);
    }
}
