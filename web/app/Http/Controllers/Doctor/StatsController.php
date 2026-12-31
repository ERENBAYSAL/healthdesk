<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Encounter;
use App\Support\TextSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StatsController extends Controller
{
    private const PERIODS = [3, 6, 12];

    public function index(Request $request): View|RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor) {
            return redirect()->route('dashboard');
        }

        $months = in_array($request->integer('months'), self::PERIODS, true) ? $request->integer('months') : 6;
        $start = now()->startOfMonth()->subMonths($months - 1);

        $appointments = $doctor->appointments()->whereBetween('scheduled_at', [$start, now()])->get();
        $done = $appointments->where('status', 'completed');
        $missed = $appointments->where('status', 'no_show')->count();

        // Hastanin bu doktordaki ilk tamamlanan muayenesi "yeni hasta", ikinci ve sonrakiler "tekrar gelen" sayilir.
        $history = $doctor->appointments()->where('status', 'completed')->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')->get(['patient_id', 'scheduled_at'])->groupBy('patient_id');
        $seen = $done->pluck('patient_id')->unique();
        $returning = $seen->filter(fn (int $id) => $history[$id]->count() > 1)->count();
        $firstVisits = $history->map->first()->filter(fn ($visit) => $visit->scheduled_at->gte($start))->values();

        $labels = collect(range(0, $months - 1))->map(fn (int $i) => $start->copy()->addMonths($i));
        $byMonth = fn (Collection $items, string $column, callable $value) => $labels->map(function ($month) use ($items, $column, $value) {
            return ['label' => $month->translatedFormat($month->month === 1 ? 'M y' : 'M'), 'value' => $value($items->filter(fn ($item) => $item->{$column}->isSameMonth($month)))];
        });

        $hours = range((int) config('clinic.start_time'), (int) config('clinic.end_time') - 1);

        return view('doctor.stats', [
            'months' => $months,
            'periods' => self::PERIODS,
            'completed' => $done->count(),
            'patients' => $seen->count(),
            'noShowRate' => $done->count() + $missed > 0 ? (int) round($missed / ($done->count() + $missed) * 100) : null,
            'returningRate' => $seen->isNotEmpty() ? (int) round($returning / $seen->count() * 100) : null,
            'visitsByMonth' => $byMonth($done, 'scheduled_at', fn (Collection $items) => $items->count()),
            'newByMonth' => $byMonth($firstVisits, 'scheduled_at', fn (Collection $items) => $items->count()),
            'byHour' => collect($hours)->map(fn (int $hour) => ['label' => sprintf('%02d', $hour), 'value' => $done->filter(fn ($a) => $a->scheduled_at->hour === $hour)->count()]),
            'byDay' => collect(config('clinic.open_days'))->map(fn (int $day) => ['label' => now()->startOfWeek()->addDays($day - 1)->translatedFormat('D'), 'value' => $done->filter(fn ($a) => $a->scheduled_at->dayOfWeekIso === $day)->count()]),
            'diagnoses' => Encounter::where('doctor_id', $doctor->id)->where('created_at', '>=', $start)->pluck('diagnosis')
                ->groupBy(fn (string $text) => TextSearch::fold(trim($text)))
                ->map(fn (Collection $group) => ['label' => trim($group->first()), 'value' => $group->count()])
                ->sortByDesc('value')->take(6)->values(),
        ]);
    }
}
