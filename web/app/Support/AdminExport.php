<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Yonetici ve doktor listelerinin disa aktarma tanimi: Excel, PDF ve CSV ayni sutunlari ve ayni filtreyi kullanir. */
class AdminExport
{
    private const STATUS_TONES = ['pending' => 'amber', 'confirmed' => 'blue', 'completed' => 'green', 'cancelled' => 'red', 'no_show' => 'amber'];

    /**
     * @param  list<array{0: string, 1: string}>  $columns  baslik ve tur (text, date, datetime, money, status)
     * @param  Closure(mixed): list<mixed>  $row
     * @param  list<string>  $filters
     * @param  list<array{0: string, 1: string}>  $summary
     */
    private function __construct(
        public readonly string $file,
        public readonly string $title,
        public readonly array $columns,
        public readonly Builder $query,
        public readonly Closure $row,
        public readonly array $filters,
        public readonly array $summary,
    ) {}

    public static function make(string $type, Request $request): self
    {
        return match ($type) {
            'patients' => self::patients($request),
            'doctors' => self::doctors($request),
            'appointments' => self::appointments($request),
            'payments' => self::payments($request),
            'visits' => self::doctorVisits($request),
            default => throw new \InvalidArgumentException("Bilinmeyen tablo: {$type}"),
        };
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_column($this->columns, 0);
    }

    /** PDF ve CSV icin okunur metin. */
    public static function text(string $kind, mixed $value): string
    {
        return match (true) {
            is_array($value) => (string) $value[0],
            $value === null || $value === '' => '—',
            $kind === 'date' => Carbon::parse($value)->format('d.m.Y'),
            $kind === 'datetime' => Carbon::parse($value)->format('d.m.Y H:i'),
            $kind === 'money' => number_format((float) $value, 2, ',', '.') . ' ₺',
            default => (string) $value,
        };
    }

    public static function patientQuery(Request $request): Builder
    {
        return Patient::with(['user', 'guardian.user'])->withVisitDates()
            ->when(self::word($request, 'search'), fn (Builder $query, string $search) => $query->where(fn (Builder $inner) => $inner
                ->where('tc_no', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))))
            ->when(self::patientFilter($request), fn (Builder $query, string $filter) => match ($filter) {
                'sgk' => $query->where('has_sgk', true),
                'new' => $query->where('created_at', '>=', now()->startOfWeek()),
                'booked' => $query->whereHas('appointments', self::upcoming(...)),
                default => $query->whereDoesntHave('appointments', self::upcoming(...)),
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public static function patientFilter(Request $request): ?string
    {
        $filter = self::word($request, 'filter');

        return in_array($filter, ['sgk', 'new', 'booked', 'idle'], true) ? $filter : null;
    }

    private static function upcoming(Builder $visits): void
    {
        $visits->whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>=', now());
    }

    private static function patients(Request $request): self
    {
        $query = self::patientQuery($request);
        $filter = self::patientFilter($request);

        return new self(
            'patients',
            __('nav.patients'),
            [
                [__('admin.name'), 'text'], [__('admin.email'), 'text'], [__('admin.tc_no'), 'text'], [__('patient.birth_date'), 'date'],
                [__('admin.phone'), 'text'], ['SGK', 'status'], [__('visit.last_visit'), 'date'], [__('visit.next_visit'), 'datetime'],
            ],
            $query,
            fn (Patient $patient) => [
                $patient->user?->name, $patient->contactLabel(), $patient->tc_no, $patient->birth_date, $patient->phone,
                $patient->has_sgk ? [__('audit.value_yes'), 'green'] : [__('audit.value_no'), 'gray'], $patient->getAttribute('last_visit'), $patient->getAttribute('next_visit'),
            ],
            array_values(array_filter([self::word($request, 'search'), $filter ? __('admin.patients_' . $filter) : null])),
            [
                [__('admin.total_patients'), (string) self::countOf($query)],
                [__('admin.sgk_patient_count'), (string) self::countOf($query, fn (Builder $q) => $q->where('has_sgk', true))],
                [__('admin.patients_booked'), (string) self::countOf($query, fn (Builder $q) => $q->whereHas('appointments', self::upcoming(...)))],
            ],
        );
    }

    private static function doctors(Request $request): self
    {
        $query = Doctor::with('user')
            ->withCount(['appointments as done_count' => fn (Builder $visits) => $visits->where('status', 'completed')])
            ->when(self::word($request, 'search'), fn (Builder $query, string $search) => $query->where(fn (Builder $inner) => $inner
                ->where('specialty', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        return new self(
            'doctors',
            __('nav.doctors'),
            [[__('admin.name'), 'text'], [__('admin.email'), 'text'], [__('doctor.specialty'), 'text'], [__('admin.phone'), 'text'], [__('admin.done_visits'), 'number']],
            $query,
            fn (Doctor $doctor) => [$doctor->user?->name, $doctor->user?->email, __('specialties.' . $doctor->specialty), $doctor->phone, $doctor->getAttribute('done_count')],
            array_filter([self::word($request, 'search')]),
            [
                [__('admin.total_doctors'), (string) self::countOf($query)],
                [__('doctor.specialty'), (string) (clone $query)->reorder()->pluck('specialty')->unique()->count()],
            ],
        );
    }

    private static function appointments(Request $request): self
    {
        $status = self::word($request, 'status');

        $query = Appointment::with(['patient.user', 'doctor.user', 'invoice'])
            ->when($status, fn (Builder $query, string $value) => $query->where('status', $value))
            ->when(self::word($request, 'search'), fn (Builder $query, string $search) => $query->where(fn (Builder $inner) => $inner
                ->whereHas('patient.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))
                ->orWhereHas('doctor.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))))
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id');

        $counts = (clone $query)->reorder()->pluck('status')->countBy();

        return new self(
            'appointments',
            __('nav.appointments'),
            [[__('admin.patient_col'), 'text'], [__('admin.doctor_col'), 'text'], [__('doctor.specialty'), 'text'], [__('admin.date_col'), 'datetime'], [__('admin.status_col'), 'status'], [__('admin.invoice_col'), 'status']],
            $query,
            fn (Appointment $appointment) => [
                $appointment->patient?->user?->name,
                $appointment->doctor?->user?->name,
                $appointment->doctor ? __('specialties.' . $appointment->doctor->specialty) : null,
                $appointment->scheduled_at,
                [__('status.' . $appointment->status), self::STATUS_TONES[$appointment->status] ?? 'gray'],
                match ($appointment->invoice?->status) {
                    null => [__('admin.no_invoice'), 'gray'],
                    'paid' => [__('admin.paid'), 'green'],
                    default => [__('status.pending'), 'amber'],
                },
            ],
            array_values(array_filter([self::word($request, 'search'), $status ? __('status.' . $status) : null])),
            [
                [__('admin.total_appointments'), (string) $counts->sum()],
                [__('status.completed'), (string) ($counts['completed'] ?? 0)],
                [__('status.cancelled'), (string) ($counts['cancelled'] ?? 0)],
                [__('status.no_show'), (string) ($counts['no_show'] ?? 0)],
            ],
        );
    }

    /** Doktorun kendi randevulari; when=today yalnizca bugunu, saat sirasiyla verir. */
    private static function doctorVisits(Request $request): self
    {
        $doctor = $request->user()->doctor;
        abort_if($doctor === null, 403);

        $status = self::word($request, 'status');
        $today = $request->query('when') === 'today';

        $query = Appointment::with('patient.user')->where('doctor_id', $doctor->id)
            ->when($status, fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($today, fn (Builder $query) => $query->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])->where('status', '!=', 'cancelled'))
            ->when(self::word($request, 'search'), fn (Builder $query, string $search) => $query
                ->whereHas('patient.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%")))
            ->orderBy('scheduled_at', $today ? 'asc' : 'desc')
            ->orderBy('id', $today ? 'asc' : 'desc');

        $counts = (clone $query)->reorder()->pluck('status')->countBy();

        return new self(
            $today ? 'randevular-bugun' : 'randevular',
            (string) $doctor->user->name,
            [[__('admin.patient_col'), 'text'], [__('visit.age_col'), 'number'], [__('admin.phone'), 'text'], [__('patient.chronic_conditions'), 'text'], [__('admin.date_col'), 'datetime'], [__('admin.status_col'), 'status']],
            $query,
            fn (Appointment $appointment) => [
                $appointment->patient?->user?->name,
                $appointment->patient?->birth_date ? Carbon::parse($appointment->patient->birth_date)->age : null,
                $appointment->patient?->phone,
                $appointment->patient?->chronic_conditions,
                $appointment->scheduled_at,
                [__('status.' . $appointment->status), self::STATUS_TONES[$appointment->status] ?? 'gray'],
            ],
            array_values(array_filter([$today ? __('visit.today') : null, self::word($request, 'search'), $status ? __('status.' . $status) : null])),
            [
                [__('admin.total_appointments'), (string) $counts->sum()],
                [__('status.confirmed'), (string) ($counts['confirmed'] ?? 0)],
                [__('status.completed'), (string) ($counts['completed'] ?? 0)],
                [__('status.no_show'), (string) ($counts['no_show'] ?? 0)],
            ],
        );
    }

    private static function payments(Request $request): self
    {
        $query = Invoice::where('status', 'paid')
            ->with('appointment.patient.user', 'appointment.doctor.user')
            ->when(self::word($request, 'search'), fn (Builder $query, string $search) => $query
                ->whereHas('appointment.patient.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%")))
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        $sum = fn (string $column) => self::text('money', (clone $query)->reorder()->sum($column) ?: '0');

        return new self(
            'payments',
            __('admin.payments_title'),
            [
                [__('admin.patient_col'), 'text'], [__('admin.doctor_col'), 'text'], [__('clinical.amount'), 'money'], [__('clinical.sgk_covered_amount'), 'money'],
                [__('clinical.patient_payable_amount'), 'money'], [__('payment.card_number'), 'text'], [__('admin.date_col'), 'datetime'],
            ],
            $query,
            fn (Invoice $payment) => [
                $payment->appointment?->patient?->user?->name,
                $payment->appointment?->doctor?->user?->name,
                (float) $payment->amount,
                (float) $payment->sgk_covered_amount,
                (float) $payment->patient_payable_amount,
                $payment->card_last_four ? '•••• ' . $payment->card_last_four : null,
                $payment->paid_at,
            ],
            array_filter([self::word($request, 'search')]),
            [
                [__('admin.payments_title'), (string) self::countOf($query)],
                [__('clinical.amount'), $sum('amount')],
                [__('clinical.sgk_covered_amount'), $sum('sgk_covered_amount')],
                [__('clinical.patient_payable_amount'), $sum('patient_payable_amount')],
            ],
        );
    }

    private static function countOf(Builder $query, ?Closure $narrow = null): int
    {
        $copy = (clone $query)->reorder();
        $narrow && $narrow($copy);

        return $copy->count();
    }

    private static function word(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
