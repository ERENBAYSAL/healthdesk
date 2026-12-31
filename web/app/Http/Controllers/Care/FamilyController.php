<?php

namespace App\Http\Controllers\Care;

use App\Http\Middleware\ActiveProfile;
use App\Models\Patient;
use App\Support\FamilyAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FamilyController extends Controller
{
    public function index(Request $request): View
    {
        $own = $this->own($request);

        return view('care.family', [
            'children' => $own->children()->with(['user', 'appointments' => fn ($q) => $q->with('doctor.user')->whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>', now())->orderBy('scheduled_at')])
                ->orderBy('birth_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $own = $this->own($request);
        $child = FamilyAccounts::register($own, $request->all());

        return redirect()->route('family')->with('status', __('care.child_added', ['name' => $child->user->name]));
    }

    /** Yanlislikla eklenen kayit silinir. Randevusu olan cocugun saglik gecmisi vardir, buradan silinmez. */
    public function destroy(Request $request, Patient $child): RedirectResponse
    {
        abort_unless($child->guardian_id === $this->own($request)->id, 403);

        if (! FamilyAccounts::remove($child)) {
            return back()->withErrors(['child' => __('care.child_has_records')]);
        }

        $request->session()->forget(ActiveProfile::SESSION_KEY);

        return redirect()->route('family')->with('status', __('care.child_removed'));
    }

    private function own(Request $request): Patient
    {
        $this->patient($request);

        return $request->user()->ownPatient();
    }
}
