<?php

namespace App\Http\Controllers;

use App\Services\PatientTimeline;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientTimelineController extends Controller
{
    private const PER_PAGE = 20;

    public function show(Request $request): View
    {
        $patient = $request->user()->patient;

        $request->session()->put('medical_records_last_seen', now());

        $all = $patient ? PatientTimeline::for($patient) : collect();

        $last = max(1, (int) ceil($all->count() / self::PER_PAGE));
        $page = min(max(1, (int) $request->query('page', 1)), $last);

        return view('medical-records-timeline', [
            'events' => $all->forPage($page, self::PER_PAGE)->values(),
            'page' => $page,
            'last' => $last,
        ]);
    }
}
