<?php

namespace App\Http\Controllers\Care;

use App\Models\Doctor;
use App\Support\RecordAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SharingController extends Controller
{
    public function index(Request $request): View
    {
        $patient = $this->patient($request);

        return view('care.sharing', ['patient' => $patient, 'doctors' => RecordAccess::doctors($patient)]);
    }

    public function updateDefault(Request $request): RedirectResponse
    {
        $request->validate(['allowed' => 'required|boolean']);
        $patient = $this->patient($request);

        RecordAccess::setDefault($patient, $request->boolean('allowed'));

        return redirect()->route('sharing')->with('status', __('care.sharing_saved'));
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $request->validate(['allowed' => 'required|boolean']);
        $patient = $this->patient($request);
        abort_unless(RecordAccess::set($patient, $doctor->id, $request->boolean('allowed')), 404);

        return redirect()->route('sharing')->with('status', __('care.sharing_saved'));
    }
}
