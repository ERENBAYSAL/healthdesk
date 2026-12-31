<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    /** Personelin yaptigi ve bu sayfada sayilan isler: kayit turu => islem */
    private const WORK = ['patient' => 'created', 'appointment' => 'created', 'invoice' => 'updated'];

    private const ACTIVITY_LIMIT = 10;

    public function index(): View
    {
        $staff = User::where('role', 'staff')->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
        $ids = $staff->pluck('id');

        $month = $this->work()->where('created_at', '>=', now()->startOfMonth())->get(['user_id', 'subject_type']);
        $week = AuditLog::where('actor_role', 'staff')->where('created_at', '>=', today()->subDays(6))->pluck('created_at')
            ->countBy(fn ($at) => $at->toDateString());

        return view('admin.staff', [
            'staff' => $staff,
            'team' => $month->countBy('subject_type'),
            'month' => $month->groupBy('user_id')->map->countBy('subject_type'),
            'last' => AuditLog::whereIn('user_id', $ids)->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id'),
            'week' => collect(range(6, 0))->map(fn (int $ago) => today()->subDays($ago))
                ->map(fn ($day) => ['day' => $day, 'count' => $week[$day->toDateString()] ?? 0]),
            'activity' => $this->activity(),
        ]);
    }

    /** @return Builder<AuditLog> */
    private function work(): Builder
    {
        return AuditLog::where('actor_role', 'staff')->where(function (Builder $query) {
            foreach (self::WORK as $subject => $action) {
                $query->orWhere(fn (Builder $inner) => $inner->where('subject_type', $subject)->where('action', $action));
            }
        });
    }

    /** Son isler, ilgili hastanin adiyla. */
    private function activity(): Collection
    {
        $logs = $this->work()->with('user')->latest('id')->limit(self::ACTIVITY_LIMIT)->get();
        $idsOf = fn (string $type) => $logs->where('subject_type', $type)->pluck('subject_id');

        $names = [
            'patient' => Patient::withTrashed()->with('user')->findMany($idsOf('patient'))->mapWithKeys(fn ($patient) => [$patient->id => $patient->user?->name]),
            'appointment' => Appointment::with('patient.user')->findMany($idsOf('appointment'))->mapWithKeys(fn ($visit) => [$visit->id => $visit->patient?->user?->name]),
            'invoice' => Invoice::with('appointment.patient.user')->findMany($idsOf('invoice'))->mapWithKeys(fn ($invoice) => [$invoice->id => $invoice->appointment?->patient?->user?->name]),
        ];

        return $logs->map(fn (AuditLog $log) => ['log' => $log, 'patient' => $names[$log->subject_type][$log->subject_id] ?? null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', Password::defaults()],
        ]);

        // Personel hesabini yalnizca yonetici olusturur; genel kayit her zaman hasta hesabi acar.
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'staff',
        ]);

        Audit::record('created', 'user', $user->id, ['role' => 'staff']);

        return redirect()->route('admin.staff.index')->with('status', __('staff.added'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'staff', 404);

        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'new_password' => ['nullable', 'string', Password::defaults()],
        ]);

        $user->update(array_filter([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->filled('new_password') ? Hash::make($request->new_password) : null,
        ]));

        return redirect()->route('admin.staff.index')->with('status', __('staff.updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->role === 'staff', 404);

        $user->delete();

        return redirect()->route('admin.staff.index')->with('status', __('staff.removed'));
    }
}
