@props(['appointment'])

<section class="hd-card mb-6 flex flex-wrap items-center justify-between gap-5 border-teal-300 p-5 sm:p-6">
    <div class="flex min-w-0 items-center gap-4">
        <x-avatar :name="$appointment->doctor->user->name" :photo="$appointment->doctor->photo_url" class="h-14 w-14 text-base" />
        <div class="min-w-0">
            <h3 class="font-bold text-navy-900">{{ __('care.attendance_title') }}</h3>
            <p class="font-mono-data text-sm font-semibold text-teal-700">{{ $appointment->scheduled_at->translatedFormat('j F, l H:i') }}, {{ $appointment->doctor->user->name }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ __('care.attendance_desc') }}</p>
        </div>
    </div>
    <div class="flex flex-wrap gap-3">
        <form method="POST" action="{{ route('appointments.attend', $appointment) }}">
            @csrf @method('PATCH')
            <button class="hd-btn-primary">{{ \App\Support\Icons::svg('check', 'w-5 h-5', '2') }}{{ __('care.attendance_yes') }}</button>
        </form>
        <x-cancel-appointment :appointment="$appointment" :action="route('appointments.cancel', $appointment)" trigger="hd-btn-secondary" :label="__('care.attendance_no')" />
    </div>
</section>
