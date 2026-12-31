@php
    $hour = now()->hour;
    $greeting = $hour < 5 || $hour >= 18 ? 'ui.greet_evening' : ($hour < 12 ? 'ui.greet_morning' : 'ui.greet_day');
    $most = max(1, $week->max('count'));
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('nav.panel') }}</h2>
        <p class="text-sm text-slate-500">{{ now()->translatedFormat('j F Y, l') }}</p>
    </x-slot>

    <x-flash-errors field="status" />

    <div class="space-y-6">
        <div class="grid gap-6 xl:grid-cols-5">
            <section class="hd-passport flex flex-col justify-between gap-8 p-6 sm:p-7 xl:col-span-3">
                <div>
                    <h3 class="font-display text-2xl font-extrabold sm:text-3xl">{{ __($greeting, ['name' => \Illuminate\Support\Str::before(Auth::user()->name, ' ')]) }}</h3>
                    <p class="mt-1 text-white/75">{{ $closed ? __('staff.clinic_closed') : __('staff.today_count', ['count' => $appointments->count()]) }}</p>
                    <form method="GET" action="{{ route('staff.patients.index') }}" class="mt-6 flex flex-wrap gap-3 sm:flex-nowrap">
                        <input type="search" name="search" placeholder="{{ __('staff.find_patient') }}" aria-label="{{ __('staff.find_patient') }}" class="hd-input min-w-0 flex-1 !py-3">
                        <button class="shrink-0 rounded-xl border border-white/25 bg-white/15 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-white/25">{{ __('staff.search') }}</button>
                    </form>
                </div>
                <div>
                    <p class="mb-3 text-sm font-semibold">{{ __('staff.week_title') }}</p>
                    <div class="grid grid-cols-7 gap-2 sm:gap-3">
                        @foreach($week as $row)
                            <div class="flex min-w-0 flex-col items-center">
                                <div class="flex h-32 w-full flex-col items-center justify-end">
                                    <span class="mb-1 font-mono-data text-xs text-white/85">{{ $row['count'] ?: '' }}</span>
                                    <span class="w-full rounded-t-lg {{ $row['count'] ? 'bg-teal-300' : 'bg-white/15' }}" style="height: {{ max(5, round($row['count'] / $most * 75)) }}%"></span>
                                </div>
                                <span class="mt-2 w-full truncate text-center text-xs {{ $loop->first ? 'font-semibold text-white' : 'text-white/65' }}">{{ $row['day']->translatedFormat('j D') }}</span>
                                <span class="min-h-4 w-full truncate text-center text-[11px] text-white/55">{{ $row['closed'] ? __('staff.closed') : '' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="hd-card flex flex-col justify-between gap-5 p-6 sm:p-7 xl:col-span-2">
                <div>
                    <h3 class="hd-card-title mb-4">{{ __('staff.next_up') }}</h3>
                    @if($next)
                        <div class="flex items-center gap-4 rounded-2xl bg-teal-50 p-4">
                            <x-avatar :name="$next->patient->user->name" class="h-14 w-14 text-base" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-bold text-navy-900">{{ $next->patient->user->name }}</p>
                                <p class="truncate text-sm text-slate-600">{{ $next->doctor->user->name }}</p>
                            </div>
                            <span class="font-display text-2xl font-extrabold text-teal-700">{{ $next->scheduled_at->format('H:i') }}</span>
                        </div>
                    @else
                        <p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500">{{ __('staff.none_next') }}</p>
                    @endif
                </div>
                <div>
                    @foreach([
                        [route('staff.appointments.index'), 'clock', 'bg-teal-50 text-teal-700', __('staff.left_today'), $leftCount],
                        ['#odemeler', 'card', 'bg-orange-50 text-orange-800', __('staff.unpaid_title'), $unpaidCount],
                        [route('staff.patients.index'), 'users', 'bg-sky-50 text-sky-700', __('admin.new_patients_week'), $newPatients],
                    ] as [$url, $icon, $tone, $label, $value])
                        <a href="{{ $url }}" class="-mx-2 flex items-center gap-4 rounded-2xl p-2 transition-colors hover:bg-slate-50">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}">{{ \App\Support\Icons::svg($icon, 'w-5 h-5', '1.75') }}</span>
                            <span class="min-w-0 flex-1 text-sm text-navy-900">{{ $label }}</span>
                            <span class="font-display text-xl font-extrabold text-navy-900">{{ $value }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <a href="{{ route('staff.patients.index') }}" class="hd-btn-primary w-full">{{ __('nav.book_appointment') }}</a>
                    <a href="{{ route('staff.appointments.index') }}" class="hd-btn-secondary w-full">{{ __('nav.appointments') }}</a>
                </div>
            </section>
        </div>

        <section class="hd-card p-5 sm:p-6">
            <h3 class="hd-card-title mb-4">{{ __('staff.today_title') }}</h3>
            @if($appointments->isEmpty())
                <p class="text-sm text-slate-500">{{ __('staff.no_today') }}</p>
            @else
                <div class="space-y-3">
                    @foreach($appointments as $appointment)<x-staff-appointment-row :appointment="$appointment" />@endforeach
                </div>
            @endif
        </section>

        <section id="odemeler" class="hd-card scroll-mt-24 p-5 sm:p-6">
            <h3 class="hd-card-title mb-4">{{ __('staff.unpaid_title') }}</h3>
            @if($unpaid->isEmpty())
                <p class="text-sm text-slate-500">{{ __('staff.no_unpaid') }}</p>
            @else
                <div class="hd-fill-grid">
                    @foreach($unpaid as $invoice)
                        @php
                            $patient = $invoice->appointment->patient;
                            $payable = \App\Models\Invoice::calculateSgkSplit((float) $invoice->amount, (bool) $patient->has_sgk)['payable'];
                        @endphp
                        <div class="flex flex-wrap items-center gap-4 rounded-2xl bg-slate-50 p-4 sm:flex-nowrap">
                            <x-avatar :name="$patient->user->name" class="h-12 w-12 text-sm" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-navy-900">{{ $patient->user->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $invoice->appointment->scheduled_at->format('d.m.Y') }}, {{ $invoice->appointment->doctor->user->name }}</p>
                            </div>
                            <div class="flex w-full shrink-0 items-center justify-between gap-2 sm:w-auto sm:flex-col sm:items-end">
                                <span class="font-mono-data font-bold text-navy-900">{{ number_format($payable, 2) }} ₺</span>
                                <x-collect-invoice :invoice="$invoice" :patient="$patient" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="hd-card p-5 sm:p-6">
            <h3 class="hd-card-title mb-4">{{ __('staff.doctors_today') }}</h3>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($doctors as $row)
                    <a href="{{ route('staff.appointments.index', ['when' => 'all', 'search' => $row['doctor']->user->name]) }}" class="flex items-center gap-3 rounded-2xl bg-slate-50 p-3 transition-colors hover:bg-slate-100">
                        <x-avatar :name="$row['doctor']->user->name" :photo="$row['doctor']->photo_url" class="h-12 w-12 text-sm" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-navy-900">{{ $row['doctor']->user->name }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ __('specialties.' . $row['doctor']->specialty) }}</span>
                            <span class="mt-0.5 block truncate text-xs font-semibold {{ $row['leave'] ? 'text-orange-800' : ($row['count'] ? 'text-teal-700' : 'text-slate-500') }}">{{ $row['leave'] ? __('staff.on_leave') : ($row['count'] ? __('staff.count_appointments', ['count' => $row['count']]) : __('staff.free_today')) }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</x-app-layout>
