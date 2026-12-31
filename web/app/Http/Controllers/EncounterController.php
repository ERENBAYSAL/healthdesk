<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveEncounterRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorTemplate;
use App\Models\Encounter;
use App\Models\Measurement;
use App\Models\Prescription;
use App\Support\AllergyCheck;
use App\Support\AppointmentMail;
use App\Support\AppointmentTransitions;
use App\Support\Booking;
use App\Support\BookingRules;
use App\Support\Notify;
use App\Support\RecordAccess;
use App\Support\SlotFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Muayene ekrani: gecmis, not, recete ve kontrol randevusu tek sayfada. */
class EncounterController extends Controller
{
    public function edit(Request $request, Appointment $appointment): View|RedirectResponse
    {
        $doctor = $this->ownDoctor($request, $appointment);

        if (! $this->open($appointment)) {
            return $this->notOpen($appointment);
        }

        $appointment->load('patient.user', 'patient.guardian.user', 'prescription.items');
        $patient = $appointment->patient;
        $encounter = Encounter::where('appointment_id', $appointment->id)->first();
        $fullAccess = RecordAccess::allows($patient, $doctor->id);

        return view('encounters.form', [
            'appointment' => $appointment,
            'patient' => $patient,
            'encounter' => $encounter,
            'editable' => $encounter === null || $encounter->isEditable(),
            'finishing' => $appointment->status === 'confirmed',
            'fullAccess' => $fullAccess,
            'labs' => $patient->labResults()->when(! $fullAccess, fn ($q) => $q->where('doctor_id', $doctor->id))->orderByDesc('tested_at')->take(4)->get(),
            'measurements' => $fullAccess ? Measurement::where('patient_id', $patient->id)->orderByDesc('measured_at')->get()->unique('type')->values() : collect(),
            'pastNotes' => Encounter::with('appointment.prescription.items')->where('patient_id', $patient->id)->where('doctor_id', $doctor->id)
                ->where('appointment_id', '!=', $appointment->id)->orderByDesc('created_at')->take(3)->get(),
            'allergies' => AllergyCheck::terms($patient),
            'noteTemplates' => DoctorTemplate::options($doctor->id, 'note'),
            'prescriptionTemplates' => DoctorTemplate::options($doctor->id, 'prescription'),
            'labTestOptions' => array_keys(LabResultWebController::referenceRanges()),
            'nextVisit' => $doctor->appointments()->where('patient_id', $patient->id)->where('status', 'confirmed')->where('scheduled_at', '>', now())->orderBy('scheduled_at')->first(),
        ]);
    }

    public function save(SaveEncounterRequest $request, Appointment $appointment): RedirectResponse
    {
        $doctor = $this->ownDoctor($request, $appointment);

        if (! $this->open($appointment)) {
            return $this->notOpen($appointment);
        }

        $encounter = Encounter::where('appointment_id', $appointment->id)->first();

        if ($encounter && ! $encounter->isEditable()) {
            return redirect()->route('encounters.edit', $appointment)
                ->withErrors(['encounter' => __('flash.encounter_locked')]);
        }

        $followUpAt = $request->filled('follow_up_at') ? Carbon::parse($request->follow_up_at)->setTimezone(config('app.timezone')) : null;

        if ($followUpAt && $violation = BookingRules::violation($appointment->patient, $doctor->id, $followUpAt)) {
            return back()->withErrors(['follow_up_at' => __($violation['key'], $violation['replace'])])->withInput();
        }

        $finishing = $appointment->status === 'confirmed';

        // Hepsi birlikte kaydedilir: kontrol saati o arada dolduysa not ve recete de yazilmaz, form dolu geri gelir.
        $followUp = DB::transaction(function () use ($request, $appointment, $doctor, $encounter, $followUpAt, $finishing) {
            $note = $request->safe()->only(['chief_complaint', 'findings', 'diagnosis', 'plan']);

            $encounter ? $encounter->update($note) : Encounter::create($note + [
                'appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $doctor->id,
            ]);

            if ($request->filled('medicine_name') && ! $appointment->prescription()->exists()) {
                $prescription = Prescription::create(['appointment_id' => $appointment->id, 'notes' => $request->notes]);

                foreach ($request->medicine_name as $index => $name) {
                    $prescription->items()->create(['medicine_name' => $name, 'dosage' => $request->dosage[$index]]);
                }
            }

            $followUp = $followUpAt ? Booking::create($appointment->patient, $doctor->id, $followUpAt) : null;

            if ($followUpAt && ! $followUp) {
                throw ValidationException::withMessages(['follow_up_at' => __('flash.slot_taken')]);
            }

            if ($finishing) {
                $appointment->update(['status' => 'completed']);
            }

            return $followUp;
        });

        if ($finishing) {
            AppointmentMail::sendStatus($appointment, 'completed');
        }

        if ($followUp) {
            Notify::patient($appointment->patient, 'appointment_follow_up', ['name' => $doctor->user->name, 'date' => $followUpAt->format('d.m.Y H:i')]);
            AppointmentMail::sendStatus($followUp, 'confirmed');
        }

        return redirect()->route('dashboard')->with('status', $finishing ? __('visit.finished') : __('flash.encounter_saved'));
    }

    /** Kontrol randevusu icin secilen gunun bos saatleri. */
    public function slots(Request $request, Appointment $appointment): JsonResponse
    {
        $doctor = $this->ownDoctor($request, $appointment);
        $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . today()->addDays(SlotFinder::HORIZON_DAYS)->toDateString()]]);

        return response()->json(SlotFinder::forDate($appointment->patient, $doctor, Carbon::createFromFormat('Y-m-d', $request->query('date'), config('app.timezone'))));
    }

    private function ownDoctor(Request $request, Appointment $appointment): Doctor
    {
        $doctor = $request->user()->doctor;

        abort_unless($doctor && $appointment->doctor_id === $doctor->id, 403);

        return $doctor;
    }

    /** Tamamlanmis ya da saati gelmis onayli randevu. */
    private function open(Appointment $appointment): bool
    {
        return $appointment->status === 'completed' || AppointmentTransitions::allows($appointment, 'completed');
    }

    private function notOpen(Appointment $appointment): RedirectResponse
    {
        return redirect()->route('dashboard')
            ->withErrors(['encounter' => $appointment->status === 'confirmed' ? __('visit.not_started') : __('flash.encounter_requires_completed')]);
    }
}
