@php
    $urgencyTones = [
        'critical' => ['#ef4444', 'clinical.urgency_critical'],
        'moderate' => ['#f59e0b', 'clinical.urgency_moderate'],
        'low' => ['#10b981', 'clinical.urgency_low'],
    ];
    $dense = count($weeklyData) > 10;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('admin.panel_title') }}</h2>
        <p class="text-sm text-slate-500">{{ now()->translatedFormat('j F Y, l') }}</p>
    </x-slot>

    <div class="space-y-6">
        <div class="grid gap-6 xl:grid-cols-5">
            {{-- Gelir ve randevu yogunlugu --}}
            <section class="hd-passport flex flex-col justify-between p-6 sm:p-7 xl:col-span-3">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm text-white/70">{{ __('admin.monthly_revenue') }}</p>
                        <p class="mt-1 font-display text-4xl font-extrabold tracking-tight sm:text-5xl">{{ number_format($monthlyRevenue, 2) }} ₺</p>
                    </div>
                    <form method="GET">
                        <label class="sr-only" for="range">{{ __('admin.appointments_chart_title') }}</label>
                        <select id="range" name="range" data-auto-submit class="hd-select-on-dark">
                            <option value="7" @selected($selectedRange == '7')>{{ __('admin.range_7_days') }}</option>
                            <option value="30" @selected($selectedRange == '30')>{{ __('admin.range_30_days') }}</option>
                            <option value="month" @selected($selectedRange == 'month')>{{ __('admin.range_this_month') }}</option>
                        </select>
                    </form>
                </div>

                <div class="mt-8">
                    <p class="mb-3 text-sm font-semibold">{{ __('admin.appointments_chart_title') }}</p>
                    <div class="flex h-36 items-end {{ $dense ? 'gap-1' : 'gap-3' }}">
                        @foreach($weeklyData as $day)
                            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end" title="{{ $day['label'] }}: {{ $day['count'] }}">
                                <span class="{{ $dense ? 'text-[9px]' : 'text-xs' }} font-mono-data mb-1 min-h-4 text-white/80">{{ $day['count'] ?: '' }}</span>
                                <div class="flex w-full min-h-0 flex-1 items-end"><div class="w-full rounded-t-lg {{ $day['count'] ? 'bg-teal-300' : 'bg-white/15' }}" style="height: {{ max(($day['count'] / $maxCount) * 100, 3) }}%;"></div></div>
                                <span class="{{ $dense ? 'text-[9px]' : 'text-xs' }} mt-2 w-full truncate text-center text-white/60">{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Dikkat bekleyenler --}}
            <section class="hd-card p-6 sm:p-7 xl:col-span-2">
                <h3 class="hd-card-title mb-3">{{ __('ui.attention') }}</h3>
                @foreach([
                    [route('admin.appointments', ['status' => 'pending']), 'clock', 'bg-amber-50 text-amber-700', __('admin.pending_appointments'), $pendingCount],
                    [route('admin.appointments'), 'card', 'bg-orange-50 text-orange-800', __('admin.unpaid_invoices'), $unpaidInvoicesCount],
                    [route('notifications.index'), 'sparkle', 'bg-red-50 text-red-700', __('clinical.urgency_critical'), $triageByUrgency['critical']],
                    [route('admin.patients'), 'user', 'bg-teal-50 text-teal-700', __('admin.new_patients_week'), $newPatientsWeek],
                ] as [$url, $iconName, $tone, $label, $value])
                    <a href="{{ $url }}" class="-mx-2 flex items-center gap-4 rounded-2xl p-2 transition-colors hover:bg-slate-50">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tone }}">{{ \App\Support\Icons::svg($iconName, 'w-5 h-5', '1.75') }}</span>
                        <span class="min-w-0 flex-1 text-sm text-navy-900">{{ $label }}</span>
                        <span class="font-display text-xl font-extrabold text-navy-900">{{ $value }}</span>
                    </a>
                @endforeach
            </section>
        </div>

        {{-- Sistem ozeti --}}
        <div x-data="{ show: false, loading: false }" class="hd-card p-6">
            <div class="flex items-center justify-between gap-3" :class="show ? 'mb-4' : ''">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-700">{{ \App\Support\Icons::svg('sparkle', 'w-5 h-5', '1.75') }}</span>
                    <h3 class="hd-card-title">{{ __('admin.ai_summary_title') }}</h3>
                </div>
                <button type="button" @click="loading = true; setTimeout(() => { loading = false; show = true }, 400)" x-show="!loading && !show" class="hd-btn-secondary">{{ __('admin.ai_summary_button') }}</button>
                <span x-show="loading" x-cloak class="text-sm text-slate-500">{{ __('clinical.ai_summary_loading') }}</span>
            </div>

            <div x-show="show" x-transition x-cloak>
                @php
                    $criticalPct = $triageTotal > 0 ? round(($triageByUrgency['critical'] / $triageTotal) * 100) : 0;
                    $topSpecialtyRow = $triageBySpecialty->first();
                @endphp
                <ul class="space-y-2 text-sm text-slate-700">
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 shrink-0" style="width:5px;height:5px;border-radius:50%;background:#0a5be0;"></span>
                        {{ __('admin.ai_summary_revenue', ['amount' => number_format($monthlyRevenue, 2)]) }}
                    </li>
                    @if($sgkCoveredTotal > 0)
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 shrink-0" style="width:5px;height:5px;border-radius:50%;background:#059669;"></span>
                            {{ __('admin.ai_summary_sgk', ['amount' => number_format($sgkCoveredTotal, 2), 'count' => $sgkPatientCount]) }}
                        </li>
                    @endif
                    @if($topDoctors->isNotEmpty())
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 shrink-0" style="width:5px;height:5px;border-radius:50%;background:#0a5be0;"></span>
                            {{ __('admin.ai_summary_top_doctor', ['name' => $topDoctors->first()->user->name, 'count' => $topDoctors->first()->appointments_count]) }}
                        </li>
                    @endif
                    @if($unpaidInvoicesCount > 0)
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 shrink-0" style="width:5px;height:5px;border-radius:50%;background:#b45309;"></span>
                            {{ __('admin.ai_summary_unpaid', ['count' => $unpaidInvoicesCount]) }}
                        </li>
                    @endif
                    @if($triageTotal > 0)
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 shrink-0" style="width:5px;height:5px;border-radius:50%;background:{{ $criticalPct >= 20 ? '#dc2626' : '#0a5be0' }};"></span>
                            {{ __('admin.ai_summary_triage', ['pct' => $criticalPct, 'specialty' => $topSpecialtyRow ? __('specialties.' . $topSpecialtyRow->specialty) : '—']) }}
                        </li>
                    @endif
                </ul>

                <div class="rounded-xl border border-amber-200 bg-amber-50 text-amber-900 p-3 text-xs mt-4">
                    {{ __('clinical.ai_summary_disclaimer') }}
                </div>
            </div>
        </div>

        {{-- Klinik sayilari: tek seritte --}}
        <section class="hd-card grid grid-cols-2 gap-px overflow-hidden bg-slate-100 md:grid-cols-3 xl:grid-cols-6">
            @foreach([
                [route('admin.patients'), __('admin.total_patients'), $patientCount],
                [route('admin.doctors'), __('admin.total_doctors'), $doctorCount],
                [route('admin.appointments'), __('admin.total_appointments'), $appointmentCount],
                [route('admin.patients'), __('admin.sgk_patient_count'), $sgkPatientCount],
                [route('admin.payments'), __('admin.sgk_covered_total'), number_format($sgkCoveredTotal, 0) . ' ₺'],
                [route('admin.payments'), __('admin.patient_paid_total'), number_format($patientPaidTotal, 0) . ' ₺'],
            ] as [$url, $label, $value])
                <a href="{{ $url }}" class="bg-white p-5 transition-colors hover:bg-slate-50">
                    <p class="font-display text-2xl font-extrabold text-navy-900">{{ $value }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $label }}</p>
                </a>
            @endforeach
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="hd-card p-6 sm:p-7">
                <h3 class="hd-card-title mb-5">{{ __('admin.triage_stats_title') }}</h3>
                @if($triageTotal === 0)
                    <p class="text-sm text-slate-500">{{ __('admin.no_data_yet') }}</p>
                @else
                    <p class="hd-term mb-2">{{ __('admin.triage_urgency_breakdown') }}</p>
                    <div class="flex h-3 gap-0.5 overflow-hidden rounded-full" aria-hidden="true">
                        @foreach($urgencyTones as $level => [$color])
                            @if($triageByUrgency[$level] > 0)
                                <span style="flex: {{ $triageByUrgency[$level] }}; background: {{ $color }};"></span>
                            @endif
                        @endforeach
                    </div>
                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                        @foreach($urgencyTones as $level => [$color, $labelKey])
                            <span class="flex items-center gap-2 text-slate-600"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ $color }};"></span>{{ __($labelKey) }} <strong class="text-navy-900">{{ $triageByUrgency[$level] }}</strong></span>
                        @endforeach
                    </div>

                    <p class="hd-term mb-3 mt-7">{{ __('admin.triage_top_specialties') }}</p>
                    @php $topTriage = max(1, (int) $triageBySpecialty->max('total')); @endphp
                    <div class="space-y-3">
                        @foreach($triageBySpecialty as $row)
                            <div class="text-sm">
                                <div class="mb-1 flex justify-between gap-3"><span class="text-navy-900">{{ __('specialties.' . $row->specialty) }}</span><span class="font-mono-data font-semibold text-navy-900">{{ $row->total }}</span></div>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-teal-600" style="width: {{ round($row->total / $topTriage * 100) }}%"></div></div>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-5 text-xs text-slate-500">{{ __('admin.triage_total') }}: {{ $triageTotal }}</p>
                @endif
            </section>

            <section class="hd-card p-6 sm:p-7">
                <h3 class="hd-card-title mb-5">{{ __('admin.most_preferred') }}</h3>
                @if($topDoctors->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('admin.no_data_yet') }}</p>
                @else
                    @php $topCount = max(1, (int) $topDoctors->max('appointments_count')); @endphp
                    <div class="space-y-4">
                        @foreach($topDoctors as $doctor)
                            <div class="flex items-center gap-4 text-sm">
                                <x-avatar :name="$doctor->user->name" :photo="$doctor->photo_url" class="h-12 w-12 text-sm" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex justify-between gap-3"><span class="truncate font-semibold text-navy-900">{{ $doctor->user->name }}</span><span class="font-mono-data font-semibold text-navy-900">{{ $doctor->appointments_count }}</span></div>
                                    <p class="text-xs text-slate-500">{{ __('specialties.' . $doctor->specialty) }}</p>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-teal-600" style="width: {{ round($doctor->appointments_count / $topCount * 100) }}%"></div></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
