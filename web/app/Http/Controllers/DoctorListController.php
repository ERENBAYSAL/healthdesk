<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Support\TextSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorListController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->search) ? trim($request->search) : '';
        $specialtyFilter = is_string($request->specialty) ? $request->specialty : '';

        $doctors = Doctor::with('user')
            ->when($specialtyFilter !== '', fn ($query) => $query->where('specialty', $specialtyFilter))
            ->orderBy('specialty')
            ->orderBy('id')
            ->get();

        // Veritabani "Ç/ç", "I/ı" gibi harfleri eslestiremedigi icin ad ve bolum burada karsilastirilir.
        if ($search !== '') {
            $doctors = $doctors->filter(fn (Doctor $doctor) => TextSearch::matches(
                $search,
                (string) $doctor->user?->name,
                $doctor->specialty,
                __('specialties.' . $doctor->specialty),
            ))->values();
        }

        $specialties = Doctor::select('specialty')->distinct()->orderBy('specialty')->pluck('specialty');

        if (! $request->user()) {
            return view('doctors.index-guest', compact('doctors', 'specialties', 'search'));
        }

        return view('doctors.index', compact('doctors', 'specialties', 'search'));
    }
}
