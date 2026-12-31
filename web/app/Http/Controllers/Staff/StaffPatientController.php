<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\User;
use App\Support\Audit;
use App\Support\TemporaryPasswords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffPatientController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';

        $patients = Patient::with(['user', 'guardian.user'])->withVisitDates()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('tc_no', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(24)->withQueryString();

        return view('staff.patients', ['patients' => $patients, 'totals' => Patient::totals()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'tc_no' => 'required|digits:11|unique:patients',
            'birth_date' => 'required|date|before:tomorrow',
            'phone' => 'required|string',
        ]);

        $patient = DB::transaction(function () use ($request) {
            // Kalici sifre tahmin edilemez; hasta e-postayla gelen gecici sifreyle girer ya da "sifremi unuttum" kullanir.
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make(Str::random(40)),
                'role' => 'patient',
            ]);

            return Patient::create([
                'user_id' => $user->id,
                'tc_no' => $request->tc_no,
                'birth_date' => $request->birth_date,
                'phone' => $request->phone,
            ]);
        });

        $patient->loadMissing('user');
        TemporaryPasswords::issue($patient->user);

        Audit::record('created', 'patient', $patient->id);

        return redirect()->route('staff.patients.index')->with('status', __('flash.patient_added'));
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        // E-posta ve sifre bilerek alinmaz: bunlarla hesap ele gecirilebilir.
        $request->validate([
            'name' => 'required|string|max:255',
            'tc_no' => ['required', 'digits:11', Rule::unique('patients', 'tc_no')->ignore($patient->id)],
            'birth_date' => 'required|date|before:tomorrow',
            'phone' => 'required|string',
        ]);

        $hadSgk = (bool) $patient->has_sgk;
        $hasSgk = $request->boolean('has_sgk');

        DB::transaction(function () use ($request, $patient, $hasSgk) {
            $patient->user->update(['name' => $request->name]);

            $patient->update([
                'tc_no' => $request->tc_no,
                'birth_date' => $request->birth_date,
                'phone' => $request->phone,
                'has_sgk' => $hasSgk,
            ]);
        });

        if ($hadSgk !== $hasSgk) {
            Audit::record('updated', 'patient', $patient->id, ['has_sgk' => [$hadSgk ? '1' : '0', $hasSgk ? '1' : '0']]);
        }

        return redirect()->route('staff.patients.index')->with('status', __('flash.patient_updated'));
    }
}
