<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\TimeOff;
use App\Support\TextSearch;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StaffHomeController extends Controller
{
    private const UNPAID_LIMIT = 6;

    public function index(): View
    {
        $appointments = Appointment::with(['patient.user', 'patient.guardian.user', 'doctor.user', 'invoice'])
            ->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])
            ->orderBy('scheduled_at')->orderBy('id')
            ->get();

        $left = $appointments->filter(fn (Appointment $a) => in_array($a->status, ['pending', 'confirmed'], true) && $a->scheduled_at->isFuture());
        $unpaid = Invoice::where('status', '!=', 'paid')->whereHas('appointment');
        $off = TimeOff::offDatesBetween(today(), today()->addDays(6));

        return view('staff.home', [
            'appointments' => $appointments,
            'next' => $left->first(),
            'leftCount' => $left->count(),
            'unpaidCount' => (clone $unpaid)->count(),
            'unpaid' => $unpaid->with(['appointment.patient.user', 'appointment.doctor.user'])->oldest()->oldest('id')->limit(self::UNPAID_LIMIT)->get(),
            'newPatients' => Patient::where('created_at', '>=', now()->startOfWeek())->count(),
            'week' => $this->week($off['all']),
            'doctors' => $this->doctors($appointments, $off),
            'closed' => $this->isClosed(today(), $off['all']),
        ]);
    }

    /** Bugunden baslayarak yedi gunun randevu sayilari. */
    private function week(array $closedDates): Collection
    {
        $counts = Appointment::whereIn('status', ['pending', 'confirmed', 'completed'])
            ->whereBetween('scheduled_at', [today(), today()->addDays(6)->endOfDay()])
            ->pluck('scheduled_at')
            ->countBy(fn ($at) => $at->toDateString());

        return collect(range(0, 6))->map(fn (int $i) => today()->addDays($i))->map(fn ($day) => [
            'day' => $day,
            'count' => $counts[$day->toDateString()] ?? 0,
            'closed' => $this->isClosed($day, $closedDates),
        ]);
    }

    /** Doktorlar: bugunku randevu sayisi cok olan once, izinliler en sonda. */
    private function doctors(Collection $appointments, array $off): Collection
    {
        $counts = $appointments->whereNotIn('status', ['cancelled'])->countBy('doctor_id');

        return Doctor::with('user')->get()
            ->map(fn (Doctor $doctor) => [
                'doctor' => $doctor,
                'count' => $counts[$doctor->id] ?? 0,
                'leave' => in_array(today()->toDateString(), $off[(string) $doctor->id] ?? [], true),
            ])
            ->sortBy(fn (array $row) => [$row['leave'], -$row['count'], TextSearch::fold((string) $row['doctor']->user?->name)])
            ->values();
    }

    private function isClosed($day, array $closedDates): bool
    {
        return ! in_array($day->dayOfWeekIso, config('clinic.open_days'), true) || in_array($day->toDateString(), $closedDates, true);
    }
}
