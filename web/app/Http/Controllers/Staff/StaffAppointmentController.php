<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\TimeOff;
use App\Services\WaitlistNotifier;
use App\Support\AppointmentMail;
use App\Support\AppointmentTransitions;
use App\Support\Audit;
use App\Support\BookingRules;
use App\Support\SlotFinder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffAppointmentController extends Controller
{
    private const DAY_COUNT = 10;

    private const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled', 'no_show'];

    public function index(Request $request): View
    {
        $when = in_array($request->query('when'), ['upcoming', 'past', 'all'], true) ? $request->query('when') : 'upcoming';
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $today = now()->startOfDay();

        $appointments = Appointment::with(['patient.user', 'patient.guardian.user', 'doctor.user', 'invoice'])
            ->when($when === 'upcoming', fn ($query) => $query->where('scheduled_at', '>=', $today))
            ->when($when === 'past', fn ($query) => $query->where('scheduled_at', '<', $today))
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->whereHas('patient.user', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('doctor.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('scheduled_at', $when === 'past' ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate(25)->withQueryString();

        return view('staff.appointments', compact('appointments', 'when'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $patientId = $request->query('patient_id');
        $patient = is_scalar($patientId) ? Patient::with('user')->find($patientId) : null;

        if (! $patient) {
            return redirect()->route('staff.patients.index');
        }

        $doctors = Doctor::with('user')->orderBy('specialty')->orderBy('id')->get();

        return view('staff.appointment-create', [
            'patient' => $patient,
            'doctors' => $doctors,
            'days' => $this->openDays(),
            'lastVisit' => $patient->appointments()->with('doctor.user')->where('status', 'completed')->latest('scheduled_at')->first(),
            'nextVisit' => $patient->appointments()->with('doctor.user')->whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>=', now())->oldest('scheduled_at')->first(),
        ]);
    }

    /** Klinigin acik oldugu ilk gunler; daha ilerisi "Baska gun" ile secilir. */
    private function openDays(): Collection
    {
        $last = today()->addDays(SlotFinder::HORIZON_DAYS);
        $closed = TimeOff::offDatesBetween(today(), $last)['all'];

        return collect(range(0, SlotFinder::HORIZON_DAYS))
            ->map(fn (int $i) => today()->addDays($i))
            ->filter(fn (Carbon $day) => in_array($day->dayOfWeekIso, config('clinic.open_days'), true) && ! in_array($day->toDateString(), $closed, true))
            ->reject(fn (Carbon $day) => $day->isToday() && now()->addMinutes((int) config('clinic.slot_minutes'))->format('H:i') >= config('clinic.end_time'))
            ->take(self::DAY_COUNT)->values();
    }

    public function slots(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->whereNull('deleted_at')],
            'doctor_id' => ['required', 'integer', Rule::exists('doctors', 'id')->whereNull('deleted_at')],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . today()->addDays(SlotFinder::HORIZON_DAYS)->toDateString()],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $patient = Patient::findOrFail((int) $request->query('patient_id'));
        $doctor = Doctor::findOrFail((int) $request->query('doctor_id'));
        $date = Carbon::createFromFormat('Y-m-d', (string) $request->query('date'), config('app.timezone'))->startOfDay();
        $result = SlotFinder::forDate($patient, $doctor, $date);

        return response()->json([
            'date' => $date->toDateString(),
            'doctor_id' => $doctor->id,
            'slots' => $result['slots'],
            'message' => $result['message'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->whereNull('deleted_at')],
            'doctor_id' => ['required', 'integer', Rule::exists('doctors', 'id')->whereNull('deleted_at')],
            'scheduled_at' => ['required', 'date', 'after:now'],
        ]);

        $patient = Patient::findOrFail((int) $request->patient_id);
        $scheduledAt = Carbon::parse($request->scheduled_at)->setTimezone(config('app.timezone'));

        // Hastanin kendi aldigi randevuyla ayni kurallar (gelmeme, mesai, izin, dilim, cift randevu).
        if ($violation = BookingRules::violation($patient, (int) $request->doctor_id, $scheduledAt)) {
            return back()->withErrors(['scheduled_at' => __($violation['key'], $violation['replace'])])->withInput();
        }

        try {
            $appointment = DB::transaction(function () use ($request, $patient, $scheduledAt) {
                $conflict = Appointment::where('doctor_id', $request->doctor_id)
                    ->where('scheduled_at', $scheduledAt)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->lockForUpdate()
                    ->exists();

                if ($conflict) {
                    return null;
                }

                return Appointment::create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $request->doctor_id,
                    'scheduled_at' => $scheduledAt,
                    'status' => 'confirmed',
                ]);
            });
        } catch (QueryException $e) {
            // Yalnizca butunluk ihlali "saat dolu" sayilir; diger hatalar gizlenmez.
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            $appointment = null;
        }

        if (! $appointment) {
            return back()->withErrors(['scheduled_at' => __('flash.slot_taken')])->withInput();
        }

        AppointmentMail::sendStatus($appointment, 'confirmed');

        return redirect()->route('staff.appointments.index')->with('status', __('flash.appointment_created'));
    }

    public function cancel(Appointment $appointment): RedirectResponse
    {
        // Hastanin iptaliyle ayni kural: yalnizca baslamamis ve sonuclanmamis randevu.
        if (! AppointmentTransitions::patientCanCancel($appointment)) {
            return back()->withErrors(['status' => __('flash.appointment_cannot_cancel')]);
        }

        $freedSlot = $appointment->scheduled_at;

        $appointment->update(['status' => 'cancelled']);

        AppointmentMail::sendStatus($appointment, 'cancelled');
        WaitlistNotifier::notifyNext($appointment->doctor_id, $freedSlot);

        return back()->with('status', __('flash.appointment_cancelled'));
    }

    public function collect(Invoice $invoice): RedirectResponse
    {
        $invoice->loadMissing('appointment.patient');

        if ($invoice->status === 'paid') {
            return back()->with('status', __('flash.invoice_already_paid'));
        }

        // SGK payi tahsilat anindaki duruma gore yeniden hesaplanir (web'deki kart odemesiyle ayni).
        $split = Invoice::calculateSgkSplit((float) $invoice->amount, (bool) $invoice->appointment->patient->has_sgk);

        // Atomik guncelleme: es zamanli iki istekten yalnizca biri "odendi"ye gecirebilir.
        $updated = Invoice::where('id', $invoice->id)
            ->where('status', '!=', 'paid')
            ->update([
                'status' => 'paid',
                'paid_at' => now(),
                'sgk_covered_amount' => $split['covered'],
                'patient_payable_amount' => $split['payable'],
            ]);

        if ($updated === 0) {
            return back()->with('status', __('flash.invoice_already_paid'));
        }

        Audit::record('updated', 'invoice', $invoice->id, ['status' => ['unpaid', 'paid']]);

        return back()->with('status', __('flash.invoice_marked_paid'));
    }
}
