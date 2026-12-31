@php
    $isUpcoming = fn ($item) => in_array($item->status, ['pending', 'confirmed'], true) && $item->scheduled_at->isFuture();
    $upcoming = $appointments->filter($isUpcoming)->values();
    $past = $appointments->reject($isUpcoming)->sortByDesc('scheduled_at')->values();
    $next = $upcoming->first();
    $countdown = function ($at) {
        $days = (int) round(now()->startOfDay()->diffInDays($at->copy()->startOfDay()));

        return match (true) {
            $days <= 0 => __('dashboard.countdown_today'),
            $days === 1 => __('dashboard.countdown_tomorrow'),
            default => __('dashboard.countdown_days', ['count' => $days]),
        };
    };
    $visited = $past->where('status', 'completed')->take(3)->reverse()->values();
    $completion = $patient?->profileCompletion();
@endphp

@if($patientProfileMissing ?? false)
    <a href="{{ route('patient.profile.create') }}" class="mb-6 flex items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900">
        {{ __('dashboard.complete_patient_profile') }}
        {{ \App\Support\Icons::svg('arrow', 'w-4 h-4 shrink-0', '2') }}
    </a>
@endif

@foreach($waitlistNotifications ?? [] as $entry)
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900">
        <div>
            <p class="mb-1 font-semibold">{{ __('waitlist.notification_title') }}</p>
            <p>{{ __('waitlist.notification_body', ['doctor' => $entry->doctor->user->name, 'date' => optional($entry->freed_slot_at)->format('d.m.Y'), 'time' => optional($entry->freed_slot_at)->format('H:i')]) }}</p>
            @if($offerDeadline = \App\Services\WaitlistNotifier::offerDeadline($entry))
                <p class="mt-1 text-xs opacity-80">{{ __('waitlist.offer_until', ['time' => $offerDeadline->format('d.m.Y H:i')]) }}</p>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <form method="POST" action="{{ route('waitlist.bookNow', $entry) }}">
                @csrf
                <button class="hd-btn-primary">{{ __('waitlist.book_now') }}</button>
            </form>
            <form method="POST" action="{{ route('waitlist.dismiss', $entry) }}">
                @csrf
                @method('PATCH')
                <button class="hd-btn-secondary">{{ __('waitlist.dismiss') }}</button>
            </form>
        </div>
    </div>
@endforeach

{{-- Yarinki ve bugunku randevular: gelecek misiniz? --}}
@foreach($upcoming->filter(fn ($item) => \App\Support\AppointmentTransitions::attendanceOpen($item) && !$item->attendance_confirmed_at) as $item)
    <x-attendance-card :appointment="$item" />
@endforeach

<div class="grid gap-6 xl:grid-cols-5">
    {{-- Siradaki randevu --}}
    <section class="hd-card flex flex-col justify-between overflow-hidden p-6 sm:p-7 xl:col-span-3">
        @if($next)
            <div class="flex items-center justify-between gap-3">
                <h3 class="hd-card-title">{{ __('ui.next_visit') }}</h3>
                <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-bold text-orange-800">{{ $countdown($next->scheduled_at) }}</span>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-5 sm:gap-7">
                <div class="text-center">
                    <p class="font-display text-6xl font-extrabold leading-none tracking-tight text-navy-900">{{ $next->scheduled_at->format('j') }}</p>
                    <p class="mt-1 text-sm font-semibold text-slate-500">{{ $next->scheduled_at->translatedFormat('F') }}</p>
                </div>
                <div class="h-16 w-px bg-slate-200" aria-hidden="true"></div>
                <div class="flex min-w-0 items-center gap-4">
                    <x-avatar :name="$next->doctor->user->name" :photo="$next->doctor->photo_url" class="h-16 w-16 text-lg" />
                    <div class="min-w-0">
                        <p class="truncate text-lg font-bold text-navy-900">{{ $next->doctor->user->name }}</p>
                        <p class="text-sm text-slate-500">{{ __('specialties.' . $next->doctor->specialty) }}</p>
                        <p class="font-mono-data mt-1 text-sm font-semibold text-teal-700">{{ $next->scheduled_at->translatedFormat('l') }}, {{ $next->scheduled_at->format('H:i') }}</p>
                    </div>
                </div>
            </div>
        @else
            <div>
                <h3 class="font-display text-2xl font-extrabold text-navy-900">{{ __('ui.no_visit_title') }}</h3>
                <p class="mt-2 max-w-md text-sm text-slate-500">{{ __('ui.no_visit_desc') }}</p>
            </div>
        @endif

        <div class="mt-7 flex flex-wrap items-center gap-3">
            <a href="{{ route('appointments.book') }}" class="hd-btn-primary">{{ \App\Support\Icons::svg('plus', 'w-5 h-5', '1.75') }}{{ __('nav.book_appointment') }}</a>
            @if($next)
                <x-cancel-appointment :appointment="$next" :action="route('appointments.cancel', $next)" trigger="hd-btn-secondary" />
                @if($next->attendance_confirmed_at)<span class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700">{{ \App\Support\Icons::svg('check', 'w-4 h-4', '2.5') }}{{ __('care.attendance_confirmed') }}</span>@endif
            @endif
        </div>
    </section>

    {{-- Saglik karti --}}
    <section class="xl:col-span-2">
        @if($patient)
            <x-health-card :patient="$patient" class="h-full">
                <a href="{{ route('patient.profile.show') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-white hover:underline">{{ __('nav.health_profile') }}{{ \App\Support\Icons::svg('arrow', 'w-4 h-4', '2') }}</a>
            </x-health-card>
        @else
            <a href="{{ route('patient.profile.show') }}" class="hd-passport flex h-full min-h-[180px] flex-col justify-end p-6">
                <span class="text-sm text-white/70">{{ __('ui.health_card') }}</span>
                <span class="mt-1 font-display text-xl font-extrabold">{{ __('nav.health_profile') }}</span>
            </a>
        @endif
    </section>
</div>

{{-- Kisayollar --}}
<nav class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="{{ __('dashboard.quick_actions') }}">
    @foreach([
        ['triage.create', 'sparkle', 'nav.quick_assessment', 'bg-orange-50 text-orange-800'],
        ['medical-records', 'doc', 'nav.medical_records', 'bg-sky-50 text-sky-700'],
        ['doctors.index', 'doctor', 'nav.our_doctors', 'bg-teal-50 text-teal-700'],
        ['tracking', 'pulse', 'care.tracking_title', 'bg-emerald-50 text-emerald-700'],
    ] as [$routeName, $iconName, $labelKey, $tone])
        <a href="{{ route($routeName) }}" class="group flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3 rounded-2xl border border-slate-200/70 bg-white p-3 transition-colors hover:border-teal-300">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}">{{ \App\Support\Icons::svg($iconName, 'w-5 h-5', '1.75') }}</span>
            <span class="min-w-0 break-words text-sm font-semibold leading-snug text-navy-900">{{ __($labelKey) }}</span>
        </a>
    @endforeach
</nav>

{{-- Bakim yolu: gecmis ziyaretler, bugun ve siradakiler tek cizgide --}}
@if($visited->isNotEmpty() || $upcoming->isNotEmpty())
    <section class="hd-card mt-6 p-4 sm:p-6">
        <h3 class="hd-card-title">{{ __('ui.care_path') }}</h3>
        <p class="text-sm text-slate-500">{{ __('ui.care_path_desc') }}</p>

        <div class="-mx-4 mt-5 overflow-x-auto px-4 pb-1 sm:-mx-6 sm:px-6">
            <ol class="flex w-full min-w-max items-start">
                @foreach($visited as $item)
                    <li class="min-w-[10rem] flex-1">
                        <div class="flex h-10 items-center"><span class="h-3 w-3 shrink-0 rounded-full bg-teal-600"></span><span class="h-0.5 w-full bg-teal-600"></span></div>
                        <p class="pr-4 text-sm font-semibold leading-snug text-navy-900">{{ $item->doctor->user->name }}</p>
                        <p class="pr-4 text-xs text-slate-500">{{ __('specialties.' . $item->doctor->specialty) }}</p>
                        <p class="font-mono-data mt-1 text-xs text-slate-500">{{ $item->scheduled_at->translatedFormat('j M Y') }}</p>
                    </li>
                @endforeach
                <li class="w-32 shrink-0">
                    <svg class="h-10 w-32 text-orange-500" viewBox="0 0 128 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M0 20h26l6-7 7 7h8l5 5 8-23 10 34 6-16h10l6-6 7 6h29"/></svg>
                    <p class="text-sm font-bold text-orange-800">{{ __('ui.today') }}</p>
                    <p class="font-mono-data text-xs text-slate-500">{{ now()->translatedFormat('j M Y') }}</p>
                </li>
                @foreach($upcoming->take(4) as $item)
                    <li class="min-w-[10rem] flex-1">
                        <div class="flex h-10 items-center"><span class="h-3 w-3 shrink-0 rounded-full border-2 border-teal-600"></span><span class="w-full border-t-2 border-dashed border-slate-300 {{ $loop->last ? 'invisible' : '' }}"></span></div>
                        <p class="pr-4 text-sm font-semibold leading-snug text-navy-900">{{ $item->doctor->user->name }}</p>
                        <p class="pr-4 text-xs text-slate-500">{{ __('specialties.' . $item->doctor->specialty) }}</p>
                        <p class="font-mono-data mt-1 text-xs font-semibold text-teal-700">{{ $item->scheduled_at->translatedFormat('j M') }}, {{ $item->scheduled_at->format('H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endif

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <section class="hd-card xl:col-span-2" x-data="{ tab: 'upcoming' }">
        <div class="hd-card-header">
            <h3 class="hd-card-title">{{ __('dashboard.my_appointments') }}</h3>
            <div class="hd-tabs" role="tablist">
                <button type="button" role="tab" class="hd-tab" :aria-selected="tab === 'upcoming'" @click="tab = 'upcoming'">{{ __('dashboard.tab_upcoming') }} ({{ $upcoming->count() }})</button>
                <button type="button" role="tab" class="hd-tab" :aria-selected="tab === 'past'" @click="tab = 'past'">{{ __('dashboard.tab_past') }} ({{ $past->count() }})</button>
            </div>
        </div>

        <div class="p-5 sm:p-6">
            @foreach(['upcoming' => $upcoming, 'past' => $past] as $key => $items)
                <div x-show="tab === '{{ $key }}'" class="space-y-3" @if($key === 'past') style="display:none;" @endif>
                    @forelse($items as $appointment)
                        <div class="hd-record hd-record--{{ $appointment->status }}">
                            <div class="flex min-w-0 items-center gap-4">
                                <x-date-box :date="$appointment->scheduled_at" :past="$key === 'past'" />
                                <x-avatar :name="$appointment->doctor->user->name" :photo="$appointment->doctor->photo_url" class="hidden h-12 w-12 text-sm sm:inline-flex" />
                                <div class="min-w-0">
                                    <p class="font-semibold text-navy-900">{{ $appointment->doctor->user->name }}</p>
                                    <p class="text-sm text-slate-500">{{ __('specialties.' . $appointment->doctor->specialty) }}</p>
                                    <p class="font-mono-data text-sm text-slate-500">{{ $appointment->scheduled_at->format('d.m.Y H:i') }}@if($key === 'upcoming')<span class="ml-2 whitespace-nowrap font-semibold text-teal-700">{{ $countdown($appointment->scheduled_at) }}</span>@endif</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <span class="hd-badge hd-badge--{{ $appointment->status }}">{{ __('status.' . $appointment->status) }}</span>
                                @if($key === 'upcoming')
                                    <x-cancel-appointment :appointment="$appointment" :action="route('appointments.cancel', $appointment)" />
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-empty-state image="empty-appointments" size="sm" :message="__('dashboard.no_appointments')" />
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>

    <div class="flex flex-col gap-6">
        @if($todayMedicines->isNotEmpty())
            <section class="hd-card p-6">
                <div class="mb-4 flex items-baseline justify-between gap-3">
                    <h3 class="hd-card-title">{{ __('care.today_medicines') }}</h3>
                    <a href="{{ route('medications') }}" class="font-mono-data text-sm font-semibold text-teal-700 hover:text-teal-900">{{ $todayMedicines->where('taken', true)->count() }}/{{ $todayMedicines->count() }}</a>
                </div>
                <x-medicine-doses :doses="$todayMedicines" />
            </section>
        @endif

        <section class="hd-card flex-1 p-6">
            <h3 class="hd-card-title mb-4">{{ __('ui.todo') }}</h3>
            @php
                $todos = collect();
                if ($unpaidInvoices->isNotEmpty()) {
                    $due = $unpaidInvoices->sum(fn ($i) => (float) ($i->patient_payable_amount ?: $i->amount));
                    $todos->push([route('patient.visits'), 'card', 'bg-amber-50 text-amber-700', __('ui.todo_invoice', ['count' => $unpaidInvoices->count(), 'amount' => number_format($due, 2)])]);
                }
                if (($medicalRecordsNotificationCount ?? 0) > 0) {
                    $todos->push([route('medical-records'), 'doc', 'bg-sky-50 text-sky-700', __('ui.todo_records', ['count' => $medicalRecordsNotificationCount])]);
                }
                if ($completion !== null && $completion < 100) {
                    $todos->push([route('patient.profile.show'), 'heart', 'bg-teal-50 text-teal-700', __('ui.todo_profile', ['pct' => $completion])]);
                }
            @endphp
            @forelse($todos as [$url, $iconName, $tone, $text])
                <a href="{{ $url }}" class="group -mx-2 flex items-center gap-3 rounded-2xl p-2 transition-colors hover:bg-slate-50">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $tone }}">{{ \App\Support\Icons::svg($iconName, 'w-5 h-5', '1.75') }}</span>
                    <span class="min-w-0 flex-1 text-sm leading-snug text-navy-900">{{ $text }}</span>
                    <span class="text-slate-400">{{ \App\Support\Icons::svg('arrow', 'w-4 h-4', '2') }}</span>
                </a>
            @empty
                <p class="text-sm text-slate-500">{{ __('ui.todo_none') }}</p>
            @endforelse
        </section>
    </div>
</div>

{{-- Son satir: kartlar satiri her zaman doldurur --}}
<div class="mt-6 grid gap-6 md:auto-cols-fr md:grid-flow-col">
    @if($latestPrescription)
        <section class="hd-card p-6">
            <div class="mb-4 flex items-baseline justify-between gap-3">
                <h3 class="hd-card-title">{{ __('ui.last_prescription') }}</h3>
                <span class="font-mono-data text-xs text-slate-500">{{ $latestPrescription->created_at->format('d.m.Y') }}</span>
            </div>
            <ul class="space-y-3">
                @foreach($latestPrescription->items as $item)
                    <li class="flex items-start gap-3 text-sm">
                        <span class="mt-0.5 text-teal-700">{{ \App\Support\Icons::svg('pill', 'w-5 h-5', '1.75') }}</span>
                        <span class="min-w-0"><span class="block font-semibold text-navy-900">{{ $item->medicine_name }}</span><span class="text-slate-500">{{ $item->dosage }}</span></span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($recentLabs->isNotEmpty())
        <section class="hd-card p-6">
            <h3 class="hd-card-title mb-4">{{ __('ui.recent_labs') }}</h3>
            <ul class="divide-y divide-slate-100">
                @foreach($recentLabs as $lab)
                    <li class="flex items-center justify-between gap-4 py-2.5 text-sm first:pt-0 last:pb-0">
                        <span class="min-w-0"><span class="block truncate font-medium text-navy-900">{{ $lab->test_name }}</span><span class="font-mono-data text-xs text-slate-500">{{ $lab->tested_at->format('d.m.Y') }}</span></span>
                        <span class="max-w-[55%] text-end font-semibold text-navy-900">{{ $lab->result }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($latestMeasurements->isNotEmpty())
        <section class="hd-card p-6">
            <div class="mb-4 flex items-baseline justify-between gap-3">
                <h3 class="hd-card-title">{{ __('care.recent_values') }}</h3>
                <a href="{{ route('tracking') }}" class="text-sm font-semibold text-teal-700 hover:text-teal-900">{{ __('dashboard.view_all') }}</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach($latestMeasurements as $measurement)
                    <li class="flex items-center justify-between gap-4 py-2.5 text-sm first:pt-0 last:pb-0">
                        <span><span class="block font-medium text-navy-900">{{ __('care.type_' . $measurement->type) }}</span><span class="font-mono-data text-xs text-slate-500">{{ $measurement->measured_at->format('d.m.Y') }}</span></span>
                        <span class="font-display text-lg font-extrabold text-navy-900">{{ $measurement->label() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
