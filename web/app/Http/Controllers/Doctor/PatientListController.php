<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Support\Attention;
use App\Support\TextSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class PatientListController extends Controller
{
    private const PER_PAGE = 20;

    /** Bu kadar aydir gelmeyen ve yeni randevusu olmayan hasta "uzun suredir gelmeyen" sayilir. */
    private const AWAY_MONTHS = 3;

    public function index(Request $request): View|RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor) {
            return redirect()->route('dashboard');
        }

        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $filter = in_array($request->query('filter'), ['upcoming', 'attention', 'away'], true) ? $request->query('filter') : 'all';
        $attention = Attention::for($doctor);

        $visits = $doctor->appointments()->whereIn('status', ['confirmed', 'completed'])->orderBy('scheduled_at')->get()->groupBy('patient_id');

        $rows = Patient::with('user')->whereIn('id', $visits->keys())->get()
            ->map(fn (Patient $patient) => [
                'patient' => $patient,
                'count' => $visits[$patient->id]->where('status', 'completed')->count(),
                'last' => $visits[$patient->id]->where('status', 'completed')->last()?->scheduled_at,
                'next' => $visits[$patient->id]->first(fn ($a) => $a->status === 'confirmed' && $a->scheduled_at->isFuture())?->scheduled_at,
            ])
            ->filter(fn (array $row) => $search === '' || TextSearch::matches($search, (string) $row['patient']->user?->name, (string) $row['patient']->phone))
            ->filter(fn (array $row) => match ($filter) {
                'upcoming' => $row['next'] !== null,
                'attention' => $attention->contains(fn (array $a) => $a['patient']->id === $row['patient']->id),
                'away' => $row['next'] === null && $row['last']?->lt(now()->subMonths(self::AWAY_MONTHS)),
                default => true,
            })
            ->sortBy(fn (array $row) => TextSearch::fold((string) $row['patient']->user?->name))->values();

        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('doctor.patients', [
            'rows' => (new LengthAwarePaginator($rows->forPage($page, self::PER_PAGE)->values(), $rows->count(), self::PER_PAGE, $page, ['path' => $request->url()]))->withQueryString(),
            'attention' => $attention,
            'filter' => $filter,
            'search' => $search,
        ]);
    }
}
