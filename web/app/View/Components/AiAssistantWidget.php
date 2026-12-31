<?php

namespace App\View\Components;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use App\Support\Assistant\Brain;
use Illuminate\View\Component;
use Illuminate\View\View;

class AiAssistantWidget extends Component
{
    public function render(): View
    {
        return view('components.ai-assistant-widget', ['starters' => Brain::starters(auth()->user())]);
    }

    /** @return array<string, string> kullanicinin kendi verisinden uretilen yanitlar */
    public function answers(User $user): array
    {
        return match (true) {
            $user->role === 'patient' && $user->patient !== null => $this->patientAnswers($user->patient),
            $user->role === 'doctor' && $user->doctor !== null => $this->doctorAnswers($user->doctor),
            $user->role === 'admin' => $this->adminAnswers(),
            default => [],
        };
    }

    private function plainName(string $name): string
    {
        return trim(preg_replace('/^\s*Dr\.?\s+/iu', '', $name));
    }

    private function patientAnswers(Patient $patient): array
    {
        $answers = [];

        $next = Appointment::where('patient_id', $patient->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->with('doctor.user')
            ->first();

        $answers['next_appointment'] = $next
            ? __('assistant.dynamic.next_appointment', [
                'date' => $next->scheduled_at->format('d.m.Y'),
                'time' => $next->scheduled_at->format('H:i'),
                'doctor' => $this->plainName($next->doctor->user->name),
            ])
            : __('assistant.dynamic.next_appointment_none');

        $recent = $patient->appointments()->with('doctor.user')->orderByDesc('scheduled_at')->take(3)->get();
        if ($recent->isEmpty()) {
            $answers['appointment_history'] = __('assistant.dynamic.appointment_history_none');
        } else {
            $list = $recent->map(fn ($a) => sprintf(
                '• %s — %s (%s)',
                $a->scheduled_at->format('d.m.Y'),
                $a->doctor->user->name,
                __('status.' . $a->status)
            ))->implode("\n");
            $answers['appointment_history'] = __('assistant.dynamic.appointment_history', ['list' => $list]);
        }

        $total = $patient->appointments()->count();
        $pending = $patient->appointments()->where('status', 'pending')->count();
        $answers['appointment_count'] = __('assistant.dynamic.appointment_count', [
            'count' => $total,
            'pending' => $pending,
        ]);

        $lastAppointmentWithRx = $patient->appointments()
            ->whereHas('prescription')
            ->with('prescription.items')
            ->orderByDesc('scheduled_at')
            ->first();

        if ($lastAppointmentWithRx && $lastAppointmentWithRx->prescription) {
            $items = $lastAppointmentWithRx->prescription->items
                ->map(fn ($i) => "{$i->medicine_name} ({$i->dosage})")
                ->implode(', ');
            $answers['last_prescription'] = __('assistant.dynamic.last_prescription', [
                'date' => $lastAppointmentWithRx->scheduled_at->format('d.m.Y'),
                'items' => $items,
            ]);
        } else {
            $answers['last_prescription'] = __('assistant.dynamic.last_prescription_none');
        }

        $lastLab = $patient->labResults()->orderByDesc('tested_at')->first();
        $answers['last_lab_result'] = $lastLab
            ? __('assistant.dynamic.last_lab_result', [
                'test' => $lastLab->test_name,
                'result' => $lastLab->result,
                'date' => $lastLab->tested_at->format('d.m.Y'),
            ])
            : __('assistant.dynamic.last_lab_result_none');

        $unpaidCount = $patient->appointments()
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', 'paid'))
            ->count();
        $answers['pending_invoice'] = $unpaidCount > 0
            ? __('assistant.dynamic.pending_invoice', ['count' => $unpaidCount])
            : __('assistant.dynamic.pending_invoice_none');

        $totalPaid = Invoice::whereHas('appointment', fn ($q) => $q->where('patient_id', $patient->id))
            ->where('status', 'paid')
            ->get()
            ->sum(fn ($i) => $i->patient_payable_amount ?? $i->amount);
        $answers['total_paid'] = __('assistant.dynamic.total_paid', ['amount' => number_format((float) $totalPaid, 2)]);

        $lastPaidInvoice = Invoice::whereHas('appointment', fn ($q) => $q->where('patient_id', $patient->id))
            ->where('status', 'paid')
            ->orderByDesc('updated_at')
            ->first();

        $answers['last_payment_date'] = $lastPaidInvoice
            ? __('assistant.dynamic.last_payment_date', ['date' => ($lastPaidInvoice->paid_at ?? $lastPaidInvoice->updated_at)->format('d.m.Y')])
            : __('assistant.dynamic.last_payment_date_none');

        $doctorNames = $patient->appointments()->with('doctor.user')->get()
            ->pluck('doctor.user.name')->filter()->unique()->values();

        $answers['my_doctors'] = $doctorNames->isNotEmpty()
            ? __('assistant.dynamic.my_doctors', ['list' => $doctorNames->implode(', ')])
            : __('assistant.dynamic.my_doctors_none');

        return $answers;
    }

    private function doctorAnswers(Doctor $doctor): array
    {
        $answers = [];

        $todayCount = $doctor->appointments()->whereDate('scheduled_at', today())->count();
        $answers['today_appointments'] = __('assistant.dynamic.today_appointments', ['count' => $todayCount]);

        $next = $doctor->appointments()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->with('patient.user')
            ->first();

        $answers['next_appointment_doctor'] = $next
            ? __('assistant.dynamic.next_appointment_doctor', [
                'date' => $next->scheduled_at->format('d.m.Y'),
                'time' => $next->scheduled_at->format('H:i'),
                'patient' => $next->patient->user->name,
            ])
            : __('assistant.dynamic.next_appointment_none');

        $weekCount = $doctor->appointments()
            ->whereBetween('scheduled_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->count();
        $answers['week_appointments'] = __('assistant.dynamic.week_appointments', ['count' => $weekCount]);

        $totalPatients = $doctor->appointments()->distinct('patient_id')->count('patient_id');
        $answers['total_patients'] = __('assistant.dynamic.total_patients', ['count' => $totalPatients]);

        $totalAppts = $doctor->appointments()->count();
        $completedAppts = $doctor->appointments()->where('status', 'completed')->count();
        $rate = $totalAppts > 0 ? round(($completedAppts / $totalAppts) * 100) : 0;
        $answers['completion_rate'] = __('assistant.dynamic.completion_rate', ['rate' => $rate]);

        return $answers;
    }

    private function adminAnswers(): array
    {
        $answers = [];

        $answers['system_overview'] = __('assistant.dynamic.system_overview', [
            'patients' => Patient::count(),
            'doctors' => Doctor::count(),
            'pending' => Appointment::where('status', 'pending')->count(),
        ]);

        $monthlyRevenue = Invoice::where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');
        $answers['monthly_revenue'] = __('assistant.dynamic.monthly_revenue', ['amount' => number_format((float) $monthlyRevenue, 2)]);

        $topDoctor = Doctor::withCount(['appointments' => fn ($query) => $query->where('status', '!=', 'cancelled')])
            ->orderByDesc('appointments_count')->first();
        $answers['top_doctor'] = ($topDoctor && $topDoctor->appointments_count > 0)
            ? __('assistant.dynamic.top_doctor', [
                'name' => $this->plainName($topDoctor->user->name),
                'count' => $topDoctor->appointments_count,
            ])
            : __('assistant.dynamic.top_doctor_none');

        $newPatients = Patient::where('created_at', '>=', now()->subWeek())->count();
        $answers['new_patients_week'] = __('assistant.dynamic.new_patients_week', ['count' => $newPatients]);

        return $answers;
    }
}
