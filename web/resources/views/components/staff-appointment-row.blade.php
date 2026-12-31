@props(['appointment'])

@php
    $patient = $appointment->patient;
    $doctor = $appointment->doctor;
    $invoice = $appointment->invoice;
@endphp

<div class="hd-record !flex-col !items-stretch md:!flex-row md:!items-center">
    <div class="grid min-w-0 flex-1 gap-4 md:grid-cols-[4.5rem_minmax(0,1fr)_minmax(0,1fr)] md:items-center">
        <span class="w-fit rounded-xl px-3 py-2 text-center font-mono-data text-base font-bold {{ $appointment->scheduled_at->isPast() ? 'bg-slate-100 text-slate-500' : 'bg-teal-50 text-teal-700' }}">{{ $appointment->scheduled_at->format('H:i') }}</span>
        <div class="flex min-w-0 items-center gap-3">
            <x-avatar :name="$patient->user->name" class="h-11 w-11 text-sm" />
            <div class="min-w-0">
                <p class="truncate font-semibold text-navy-900">{{ $patient->user->name }}</p>
                <p class="truncate text-sm text-slate-500">{{ $patient->guardian_id ? $patient->contactLabel() : $patient->phone }}</p>
            </div>
        </div>
        <div class="flex min-w-0 items-center gap-3">
            <x-avatar :name="$doctor->user->name" :photo="$doctor->photo_url" class="h-11 w-11 text-sm" />
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-navy-900">{{ $doctor->user->name }}</p>
                <p class="truncate text-sm text-slate-500">{{ __('specialties.' . $doctor->specialty) }}</p>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 md:w-64 md:shrink-0 md:justify-end">
        <span class="hd-badge hd-badge--{{ $appointment->status }}">{{ __('status.' . $appointment->status) }}</span>
        @if($invoice?->status === 'paid')
            <span class="hd-badge hd-badge--completed">{{ __('admin.paid') }}</span>
        @elseif($invoice)
            <x-collect-invoice :invoice="$invoice" :patient="$patient" />
        @endif
        @if(\App\Support\AppointmentTransitions::patientCanCancel($appointment))
            <x-cancel-appointment :appointment="$appointment" :action="route('staff.appointments.cancel', $appointment)" :label="__('mobile.appt_cancel')" :person="$patient->user->name" />
        @endif
    </div>
</div>
