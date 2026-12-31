@php
    $config = [
        'doctorId' => (int) (old('doctor_id') ?? request('doctor_id') ?? 0),
        'doctors' => (object) $doctors->mapWithKeys(fn ($doctor) => [$doctor->id => ['name' => $doctor->user->name, 'specialty' => $doctor->specialty]])->all(),
        'booked' => (object) $doctors->mapWithKeys(fn ($doctor) => [$doctor->id => $doctor->appointments->map(fn ($visit) => $visit->scheduled_at->format('Y-m-d H:i'))])->all(),
        'timeOff' => $timeOff,
        'openDays' => config('clinic.open_days'),
        'start' => config('clinic.start_time'),
        'end' => config('clinic.end_time'),
        'slot' => (int) config('clinic.slot_minutes'),
        'locale' => app()->getLocale(),
        'url' => route('appointments.bookedSlots'),
    ];
    $person = $actingChild?->user?->name ?? auth()->user()->name;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('booking.title') }}</h2>
    </x-slot>

    @if($errors->any())
        <div id="booking-errors" class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
            @foreach($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif

    @if($doctors->isEmpty())
        <x-blank icon="doctor" :message="__('booking.no_doctors')" />
    @else
        <form method="POST" action="{{ route('appointments.store') }}" class="hd-book" x-data="patientBooking(@js($config))" @submit="submitting = true">
            @csrf
            <input type="hidden" name="doctor_id" :value="doctorId">
            <input type="hidden" name="scheduled_at" :value="scheduledAt">

            <div class="min-w-0 space-y-6">
                @if($familyChildren->isNotEmpty())
                    <nav class="hd-card flex flex-wrap items-center gap-3 p-4 sm:px-6" aria-label="{{ __('care.booking_for') }}">
                        <span class="me-1 font-semibold text-navy-900">{{ __('care.booking_for') }}</span>
                        @foreach([[0, __('care.myself'), !$actingChild, auth()->user()->name], ...$familyChildren->map(fn ($child) => [$child->id, $child->user->name, $actingChild?->id === $child->id, $child->user->name])->all()] as [$profileId, $personName, $current, $fullName])
                            <a href="{{ route('appointments.book', array_filter(['doctor_id' => request('doctor_id')]) + ['profile' => $profileId]) }}" @if($current) aria-current="true" @endif class="hd-person"><x-avatar :name="$fullName" class="h-8 w-8 text-[11px]" />{{ $personName }}</a>
                        @endforeach
                    </nav>
                @endif

                <section class="hd-card p-5 sm:p-7">
                    <h3 class="hd-book-title">{{ __('booking.pick_specialty') }}</h3>
                    <div class="hd-specs">
                        @foreach($specialties as $spec)
                            <button type="button" class="hd-spec" @click="chooseSpecialty(@js($spec['key']))" :aria-pressed="specialty === @js($spec['key'])">
                                @if($icon = \App\Support\Illustrations::specialty($spec['key']))<img src="{{ $icon }}" alt="">@endif
                                <span><strong>{{ __('specialties.' . $spec['key']) }}</strong><small>{{ __('booking.doctors_count', ['count' => $spec['count']]) }}</small></span>
                            </button>
                        @endforeach
                    </div>
                </section>

                <section class="hd-card scroll-mt-24 p-5 sm:p-7" x-ref="doctors" :class="!specialty && 'hd-book-wait'">
                    <h3 class="hd-book-title">{{ __('booking.pick_doctor') }}</h3>
                    <p x-show="!specialty" class="text-slate-500">{{ __('booking.pick_doctor_hint') }}</p>
                    <div class="hd-docs" x-show="specialty" x-cloak>
                        @foreach($doctors as $doctor)
                            <button type="button" class="hd-doc" x-show="specialty === @js($doctor->specialty)" @click="chooseDoctor({{ $doctor->id }})" :aria-pressed="doctorId === {{ $doctor->id }}">
                                <x-doctor-portrait :doctor="$doctor" class="aspect-square w-28 shrink-0 self-stretch sm:w-36" />
                                <span class="min-w-0 flex-1 p-4">
                                    <strong>{{ $doctor->user->name }}</strong>
                                    @if($doctor->bio)<span class="line-clamp-2 text-sm text-slate-500">{{ $doctor->bio }}</span>@endif
                                    <small x-data="{ get free() { return firstFree({{ $doctor->id }}) } }"><template x-if="free"><span>{{ __('booking.first_free') }}: <b x-text="free"></b></span></template><template x-if="!free"><span>{{ __('booking.none_free') }}</span></template></small>
                                </span>
                            </button>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('doctor_id')" class="mt-4" />
                </section>

                <section class="hd-card scroll-mt-24 p-5 sm:p-7" x-ref="when" :class="!doctor && 'hd-book-wait'">
                    <h3 class="hd-book-title">{{ __('booking.pick_when') }}</h3>
                    <p x-show="!doctor" class="text-slate-500">{{ __('booking.pick_when_hint') }}</p>
                    <div x-show="doctor" x-cloak>
                        <div class="hd-days">
                            <template x-for="day in days" :key="day.iso">
                                <button type="button" class="hd-dayb" @click="chooseDate(day)" :disabled="!freeCount(doctorId, day)" :aria-pressed="date === day.iso">
                                    <span x-text="format(day.iso, { weekday: 'short' })"></span>
                                    <b x-text="day.date.getDate()"></b>
                                    <span x-text="format(day.iso, { month: 'short' })"></span>
                                    <small x-text="freeCount(doctorId, day) ? @js(__('booking.free_count')).replace(':count', freeCount(doctorId, day)) : (slots(doctorId, day).length ? @js(__('booking.full')) : @js(__('booking.closed')))"></small>
                                </button>
                            </template>
                        </div>
                        <p x-show="!date" class="mt-6 text-slate-500">{{ __('booking.pick_day_hint') }}</p>
                        @foreach(['morning', 'afternoon'] as $part)
                            <div class="mt-6" x-show="part('{{ $part }}').length">
                                <p class="mb-3 font-semibold text-navy-900">{{ __('booking.' . $part) }}</p>
                                <div class="hd-times">
                                    <template x-for="slot in part('{{ $part }}')" :key="slot.time">
                                        <button type="button" class="hd-timeb" @click="time = slot.time" :disabled="slot.taken" :aria-pressed="time === slot.time" x-text="slot.time"></button>
                                    </template>
                                </div>
                            </div>
                        @endforeach
                        <x-input-error :messages="$errors->get('scheduled_at')" class="mt-4" />
                    </div>
                </section>
            </div>

            <aside class="hd-passport hd-ticket">
                <h3>{{ __('booking.your_visit') }}</h3>
                <dl>
                    <div><dt>{{ __('booking.for_whom') }}</dt><dd>{{ $person }}</dd></div>
                    @foreach([[__('doctor.specialty'), "specialty ? (" . \Illuminate\Support\Js::from($specialties->mapWithKeys(fn ($spec) => [$spec['key'] => __('specialties.' . $spec['key'])])) . ")[specialty] : ''"], [__('admin.doctor_col'), "doctor ? doctor.name : ''"], [__('booking.date_time'), "date ? dateLabel + (time ? ', ' + time : '') : ''"]] as [$label, $value])
                        <div><dt>{{ $label }}</dt><dd x-text="({{ $value }}) || @js(__('staff.not_chosen'))" :class="!({{ $value }}) && 'is-empty'"></dd></div>
                    @endforeach
                </dl>
                <button class="hd-btn-primary w-full !py-4 !text-base" :disabled="!scheduledAt || submitting" :class="(!scheduledAt || submitting) && 'cursor-not-allowed opacity-50'">{{ __('booking.submit') }}</button>
                <p class="mt-4 text-sm leading-relaxed text-white/75">{{ __('booking.bring') }}</p>
                <div class="hd-ticket-face" aria-hidden="true">
                    <template x-if="!doctor"><span>@foreach([11, 13, 23] as $id)<img src="{{ asset("images/home/doctor-{$id}.webp") }}" alt="">@endforeach</span></template>
                    @foreach($doctors as $doctor)
                        @if($cut = \App\Support\DoctorPortrait::url($doctor))<template x-if="doctorId === {{ $doctor->id }}"><img src="{{ $cut }}" alt=""></template>@endif
                    @endforeach
                </div>
            </aside>
        </form>
    @endif
</x-app-layout>
