<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\TimeOff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimeOffController extends Controller
{
    public function index(): View
    {
        $timeOffs = TimeOff::with('doctor.user')
            ->whereDate('ends_on', '>=', today())
            ->orderBy('starts_on')
            ->get();

        $doctors = Doctor::with('user')->get()->sortBy(fn ($doctor) => $doctor->user?->name)->values();

        // Takvimde her gunun randevu sayisi: izin yalnizca randevusu olmayan gunlere eklenebilir.
        $visits = Appointment::whereIn('status', ['pending', 'confirmed'])
            ->where('scheduled_at', '>', now())
            ->get(['doctor_id', 'scheduled_at'])
            ->groupBy(fn (Appointment $visit) => $visit->scheduled_at->toDateString())
            ->map(fn ($day) => $day->countBy('doctor_id'));

        return view('admin.time-offs', [
            'timeOffs' => $timeOffs,
            'doctors' => $doctors,
            'today' => $timeOffs->filter(fn (TimeOff $off) => $off->starts_on->lte(today()))->values(),
            'next' => $timeOffs->first(fn (TimeOff $off) => $off->starts_on->gt(today())),
            'calendar' => [
                'today' => today()->toDateString(),
                'openDays' => config('clinic.open_days'),
                'visits' => $visits,
                'offs' => $timeOffs->map(fn (TimeOff $off) => [
                    'from' => $off->starts_on->toDateString(),
                    'to' => $off->ends_on->toDateString(),
                    'doctor' => $off->doctor_id,
                    'name' => $off->doctor_id === null ? ($off->reason ?: __('admin.off_holidays')) : preg_replace('/^Dr\.\s*/u', '', $off->doctor?->user->name ?? '—'),
                ]),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $upcoming = Appointment::whereIn('status', ['pending', 'confirmed'])
            ->where('scheduled_at', '>', now())
            ->whereDate('scheduled_at', '>=', $data['starts_on'])
            ->whereDate('scheduled_at', '<=', $data['ends_on'])
            ->when($data['doctor_id'] ?? null, fn ($query, $id) => $query->where('doctor_id', $id))
            ->count();

        if ($upcoming > 0) {
            return back()
                ->withErrors(['starts_on' => __('flash.time_off_has_appointments', ['count' => $upcoming])])
                ->withInput();
        }

        TimeOff::create([
            'doctor_id' => $data['doctor_id'] ?? null,
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'reason' => $data['reason'] ?? null,
        ]);

        return redirect()->route('admin.time-offs.index')->with('status', __('flash.time_off_added'));
    }

    public function destroy(TimeOff $timeOff): RedirectResponse
    {
        $timeOff->delete();

        return redirect()->route('admin.time-offs.index')->with('status', __('flash.time_off_deleted'));
    }
}
