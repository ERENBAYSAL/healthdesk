@php
    $options = $doctors->mapWithKeys(fn ($doctor) => [$doctor->id => [
        'name' => (string) $doctor->user?->name,
        'specialty' => $doctor->specialty,
        'label' => __('specialties.' . $doctor->specialty),
    ]]);
    $config = [
        'doctors' => $options,
        'doctorId' => $options->has(old('doctor_id')) ? old('doctor_id') : null,
        'patientId' => $patient->id,
        'url' => route('staff.slots'),
        'locale' => app()->getLocale(),
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <h2 class="hd-page-title">{{ __('staff.book_for', ['name' => $patient->user->name]) }}</h2>
            <a href="{{ route('staff.patients.index') }}" class="hd-btn-secondary">{{ __('staff.back_to_patients') }}</a>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('staff.appointments.store') }}" x-data="staffBooking(@js($config))" class="space-y-6">
        @csrf
        <input type="hidden" name="patient_id" value="{{ $patient->id }}">
        <input type="hidden" name="doctor_id" :value="doctorId">
        <input type="hidden" name="scheduled_at" :value="scheduledAt">

        <section class="hd-card flex flex-wrap items-center gap-x-10 gap-y-5 p-5 sm:p-6">
            <div class="flex min-w-0 items-center gap-4">
                <x-avatar :name="$patient->user->name" class="h-16 w-16 text-lg" />
                <div class="min-w-0">
                    <p class="truncate text-lg font-bold text-navy-900">{{ $patient->user->name }}</p>
                    <p class="truncate text-sm text-slate-500">{{ $patient->contactLabel() }}</p>
                </div>
            </div>
            <dl class="grid min-w-0 flex-1 basis-80 grid-cols-2 gap-5 text-sm lg:grid-cols-4">
                @foreach([
                    [__('admin.phone'), $patient->phone, null],
                    ['SGK', __($patient->has_sgk ? 'audit.value_yes' : 'audit.value_no'), null],
                    [__('visit.last_visit'), $lastVisit?->scheduled_at->format('d.m.Y') ?? __('visit.none_yet'), $lastVisit?->doctor->user->name],
                    [__('visit.next_visit'), $nextVisit?->scheduled_at->format('d.m.Y H:i') ?? __('visit.none_yet'), $nextVisit?->doctor->user->name],
                ] as [$label, $value, $note])
                    <div class="min-w-0"><dt class="hd-term">{{ $label }}</dt><dd class="truncate font-semibold text-navy-900">{{ $value }}</dd>@if($note)<dd class="truncate text-xs text-slate-500">{{ $note }}</dd>@endif</div>
                @endforeach
            </dl>
        </section>

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <section class="hd-card p-5 sm:p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h3 class="hd-card-title">{{ __('staff.pick_doctor') }}</h3>
                <div class="flex w-full flex-wrap gap-3 sm:w-auto sm:flex-nowrap">
                    <input type="search" x-model="query" @keydown.enter.prevent placeholder="{{ __('staff.doctor_search') }}" aria-label="{{ __('staff.doctor_search') }}" class="hd-input min-w-0 flex-1 sm:w-56">
                    <select x-model="specialty" aria-label="{{ __('doctors.all_specialties') }}" class="hd-input sm:!w-60">
                        <option value="">{{ __('doctors.all_specialties') }}</option>
                        @foreach($options->pluck('label', 'specialty')->sort() as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="grid max-h-[27rem] gap-3 overflow-y-auto p-0.5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($doctors as $doctor)
                    <button type="button" x-show="matches({{ $doctor->id }})" @click="pickDoctor({{ $doctor->id }})" :aria-pressed="doctorId === '{{ $doctor->id }}'"
                            :class="doctorId === '{{ $doctor->id }}' && 'hd-picked'" class="hd-card flex items-center gap-3 p-3 text-start !shadow-none hover:border-teal-300">
                        <x-avatar :name="$doctor->user?->name ?? ''" :photo="$doctor->photo_url" class="h-12 w-12 text-sm" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-navy-900">{{ $doctor->user?->name }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ __('specialties.' . $doctor->specialty) }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
            <p x-show="!anyMatch" x-cloak class="text-sm text-slate-500">{{ __('staff.no_doctor_match') }}</p>
        </section>

        <section class="hd-card p-5 sm:p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h3 class="hd-card-title">{{ __('staff.pick_date') }}</h3>
                <label class="flex items-center gap-3 text-sm text-slate-500">
                    {{ __('visit.other_date') }}
                    <input type="date" :value="date" @change="pickDate($event.target.value)" class="hd-input !w-auto"
                           min="{{ today()->toDateString() }}" max="{{ today()->addDays(\App\Support\SlotFinder::HORIZON_DAYS)->toDateString() }}">
                </label>
            </div>
            <div class="grid grid-cols-5 gap-2 sm:gap-3 xl:grid-cols-10">
                @foreach($days as $day)
                    <button type="button" @click="pickDate('{{ $day->toDateString() }}')" :aria-pressed="date === '{{ $day->toDateString() }}'"
                            :class="date === '{{ $day->toDateString() }}' && 'hd-picked'" class="hd-card flex min-w-0 flex-col items-center px-1 py-3 !shadow-none hover:border-teal-300">
                        <span class="text-xs text-slate-500">{{ $day->translatedFormat('D') }}</span>
                        <span class="font-display text-xl font-extrabold text-navy-900">{{ $day->format('j') }}</span>
                        <span class="text-xs text-slate-500">{{ $day->translatedFormat('M') }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        <section class="hd-card p-5 sm:p-6">
            <h3 class="hd-card-title mb-4">{{ __('staff.pick_time') }}</h3>
            <p x-show="!doctorId || !date" class="text-sm text-slate-500">{{ __('staff.choose_first') }}</p>
            <p x-show="loading" x-cloak class="text-sm text-slate-500">{{ __('staff.loading') }}</p>
            <p x-show="doctorId && date && !loading && slots.length === 0" x-cloak class="text-sm text-slate-500" x-text="message || @js(__('staff.no_slots'))"></p>
            <div x-show="slots.length" x-cloak class="space-y-5">
                @foreach(['morning', 'afternoon'] as $part)
                    <div x-show="part('{{ $part }}').length">
                        <p class="hd-term !mb-2">{{ __('staff.' . $part) }}</p>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-6 xl:grid-cols-12">
                            <template x-for="slot in part('{{ $part }}')" :key="slot.starts_at">
                                <button type="button" @click="scheduledAt = slot.starts_at" :aria-pressed="scheduledAt === slot.starts_at" x-text="slot.time"
                                        :class="scheduledAt === slot.starts_at ? 'border-teal-600 bg-teal-600 text-white' : 'border-slate-200 text-navy-900 hover:border-teal-300'"
                                        class="rounded-xl border py-2.5 text-center font-mono-data text-sm font-semibold transition-colors"></button>
                            </template>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="hd-passport flex flex-wrap items-center justify-between gap-6 p-6 sm:p-7" aria-label="{{ __('staff.summary') }}">
            <dl class="grid min-w-0 flex-1 basis-80 gap-5 text-sm sm:grid-cols-3">
                @foreach([['booking.step2_label', 'doctor?.name'], ['booking.step3_label', 'dateLabel'], ['booking.step4_label', 'time']] as [$label, $value])
                    <div class="min-w-0"><dt class="text-white/65">{{ __($label) }}</dt><dd class="mt-1 truncate text-lg font-bold" x-text="{{ $value }} || @js(__('staff.not_chosen'))"></dd></div>
                @endforeach
            </dl>
            <button type="submit" class="hd-btn-primary w-full !px-8 !py-3 sm:w-auto" :disabled="!scheduledAt" :class="!scheduledAt && 'cursor-not-allowed opacity-50'">{{ __('nav.book_appointment') }}</button>
        </section>
    </form>
</x-app-layout>
