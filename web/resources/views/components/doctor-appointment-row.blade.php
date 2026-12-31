@props(['appointment', 'labTestOptions' => []])

<div class="hd-record hd-record--{{ $appointment->status }}">
    <div class="flex min-w-0 items-center gap-4">
        <x-date-box :date="$appointment->scheduled_at" :past="$appointment->scheduled_at->isPast()" />
        <x-avatar :name="$appointment->patient->user->name" class="hidden h-11 w-11 text-sm sm:inline-flex" />
        <div class="min-w-0">
            <a href="{{ route('doctor.patient-history', $appointment->patient) }}" class="font-semibold text-navy-900 hover:underline">{{ $appointment->patient->user->name }}</a>
            <p class="text-sm text-slate-500 font-mono-data">{{ $appointment->scheduled_at->format('d.m.Y H:i') }}</p>
        </div>
    </div>

    <div class="flex items-center gap-2 flex-wrap justify-end">
        @if(\App\Support\AppointmentTransitions::attendanceOpen($appointment))
            <span class="inline-flex items-center gap-1 text-xs font-semibold {{ $appointment->attendance_confirmed_at ? 'text-emerald-700' : 'text-slate-500' }}">
                @if($appointment->attendance_confirmed_at){{ \App\Support\Icons::svg('check', 'w-4 h-4', '2.5') }}@endif
                {{ __($appointment->attendance_confirmed_at ? 'care.attendance_doctor_yes' : 'care.attendance_doctor_wait') }}
            </span>
        @endif
        <span class="hd-badge hd-badge--{{ $appointment->status }}">
            {{ __('status.' . $appointment->status) }}
        </span>

        @if(in_array($appointment->status, ['confirmed', 'completed']))
            <div class="flex gap-2 flex-wrap">
                @if($appointment->status === 'confirmed' && $appointment->scheduled_at->lte(now()))
                    <a href="{{ route('encounters.edit', $appointment) }}" class="inline-flex items-center rounded-xl bg-teal-600 px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-teal-700">{{ __('visit.start') }}</a>
                    <form method="POST" action="{{ route('appointments.updateStatus', $appointment) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="completed">
                        <button class="hd-btn-sm hd-btn-sm--success">{{ __('dashboard.complete') }}</button>
                    </form>
                    <x-confirm-action :action="route('appointments.updateStatus', $appointment)" :fields="['status' => 'no_show']" :label="__('dashboard.mark_no_show')" :title="__('ui.no_show_title')" :message="__('dashboard.confirm_no_show')" trigger="hd-btn-sm hd-btn-sm--neutral" :danger="false" />
                @endif

                @if(!$appointment->prescription)
                    <x-prescription-form-modal :appointment="$appointment" />
                @endif
                <x-lab-result-form-modal :appointment="$appointment" :test-options="$labTestOptions" />
                @if($appointment->status === 'completed')
                    <a href="{{ route('encounters.edit', $appointment) }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('clinical.encounter_title') }}</a>
                @endif

                @if($appointment->status === 'confirmed')
                    <x-cancel-appointment :appointment="$appointment" :action="route('appointments.updateStatus', $appointment)" :fields="['status' => 'cancelled']" :label="__('dashboard.cancel')" :person="$appointment->patient->user->name" />
                @endif
            </div>
        @endif
    </div>
</div>
