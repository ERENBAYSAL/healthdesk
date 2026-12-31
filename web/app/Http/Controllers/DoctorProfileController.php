<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveDoctorProfileRequest;
use App\Models\Doctor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DoctorProfileController extends Controller
{
    public function create(): View
    {
        return view('doctor.complete-profile');
    }

    public function store(SaveDoctorProfileRequest $request): RedirectResponse
    {
        Doctor::updateOrCreate(['user_id' => $request->user()->id], $request->validated());

        return redirect()->route('dashboard')->with('status', __('flash.profile_completed'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor) {
            return redirect()->route('doctor.profile.create');
        }

        $visits = $doctor->appointments()->get(['patient_id', 'status', 'scheduled_at']);
        $active = $visits->whereIn('status', ['pending', 'confirmed']);

        return view('doctor.profile-show', [
            'doctor' => $doctor,
            'total' => $visits->count(),
            'completed' => $visits->where('status', 'completed')->count(),
            'patients' => $visits->pluck('patient_id')->unique()->count(),
            'week' => collect(range(0, 6))->map(fn (int $i) => today()->addDays($i))->map(fn (Carbon $day) => [
                'label' => $day->translatedFormat('j D'),
                'value' => $active->filter(fn ($visit) => $visit->scheduled_at->isSameDay($day))->count(),
            ]),
            'upcoming' => $doctor->appointments()->with('patient.user')->whereIn('status', ['pending', 'confirmed'])
                ->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->limit(4)->get(),
        ]);
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor) {
            return redirect()->route('doctor.profile.create');
        }

        return view('doctor.complete-profile', ['doctor' => $doctor, 'editing' => true]);
    }

    public function update(SaveDoctorProfileRequest $request): RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor) {
            return redirect()->route('doctor.profile.create');
        }

        $doctor->update($request->validated());

        return redirect()->route('doctor.profile.show')->with('status', __('flash.profile_updated'));
    }

    public function calendar(Request $request): View
    {
        $doctor = $request->user()->doctor;

        $weekStart = now()->startOfWeek();

        if ($request->filled('week')) {
            try {
                $weekStart = Carbon::parse((string) $request->query('week'))->startOfWeek();
            } catch (\Throwable) {
                // Gecersiz tarih: bu haftayi goster.
            }
        }

        $weekEnd = $weekStart->copy()->endOfWeek();

        $appointments = $doctor
            ? $doctor->appointments()
                ->with('patient.user')
                ->where('status', 'confirmed')
                ->whereBetween('scheduled_at', [$weekStart, $weekEnd])
                ->orderBy('scheduled_at')
                ->get()
                ->groupBy(fn ($a) => $a->scheduled_at->format('Y-m-d'))
            : collect();

        $todayAgenda = $doctor
            ? $doctor->appointments()
                ->with('patient.user')
                ->where('status', 'confirmed')
                ->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])
                ->orderBy('scheduled_at')
                ->get()
            : collect();

        return view('doctor.calendar', [
            'appointments' => $appointments,
            'todayAgenda' => $todayAgenda,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
        ]);
    }
}
