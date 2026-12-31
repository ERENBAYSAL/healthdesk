@if($doctorProfileMissing ?? false)
    <a href="{{ route('doctor.profile.create') }}" class="mb-6 flex items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900">
        {{ __('dashboard.complete_doctor_profile') }}
        {{ \App\Support\Icons::svg('arrow', 'w-4 h-4 shrink-0', '2') }}
    </a>
@endif

@if($doctorStats ?? null)
    @php $next = $doctorStats['nextAppointment']; @endphp
    <div class="grid gap-6 xl:grid-cols-5">
        <section class="hd-passport flex flex-col justify-between p-6 sm:p-7 xl:col-span-2">
            <div>
                <p class="text-sm text-white/70">{{ __('dashboard.stat_next_appointment') }}</p>
                @if($next)
                    <div class="mt-5 flex items-center gap-4">
                        <x-avatar :name="$next->patient->user->name" class="h-14 w-14 text-base ring-2 ring-white/30" />
                        <div class="min-w-0">
                            <p class="truncate font-display text-xl font-extrabold">{{ $next->patient->user->name }}</p>
                            <p class="font-mono-data text-sm text-white/80">{{ $next->scheduled_at->translatedFormat('j F, l') }}, {{ $next->scheduled_at->format('H:i') }}</p>
                        </div>
                    </div>
                    @if($next->patient->chronic_conditions)
                        <p class="mt-5 rounded-2xl bg-white/10 px-4 py-3 text-sm"><span class="block text-xs text-white/60">{{ __('patient.chronic_conditions') }}</span>{{ $next->patient->chronic_conditions }}</p>
                    @endif
                @else
                    <p class="mt-4 font-display text-xl font-extrabold">{{ __('dashboard.no_upcoming') }}</p>
                @endif
            </div>
            <div class="mt-6 flex flex-wrap gap-3">
                @if($next)
                    <a href="{{ route('doctor.patient-history', $next->patient) }}" class="hd-keep-light inline-flex items-center rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-navy-900">{{ __('ui.open_history') }}</a>
                @endif
                <a href="{{ route('doctor.calendar') }}" class="inline-flex items-center rounded-xl bg-white/15 px-5 py-2.5 text-sm font-semibold text-white hover:bg-white/25">{{ __('nav.weekly_calendar') }}</a>
            </div>
        </section>

        <div class="grid grid-cols-2 gap-4 xl:col-span-3">
            <x-stat-card :label="__('dashboard.stat_today')" :value="$doctorStats['today']" :icon="\App\Support\Icons::svg('calendar')" tone="teal" />
            <x-stat-card :label="__('dashboard.stat_week')" :value="$doctorStats['week']" :icon="\App\Support\Icons::svg('clock')" tone="blue" />
            <x-stat-card :label="__('dashboard.stat_total_patients')" :value="$doctorStats['totalPatients']" :icon="\App\Support\Icons::svg('users')" tone="amber" />
            <x-stat-card :label="__('dashboard.stat_completion_rate')" :value="'%' . $doctorStats['completionRate']" :icon="\App\Support\Icons::svg('check')" tone="emerald" />
        </div>
    </div>

    @if($attention->isNotEmpty())
        <section class="hd-card mt-6 p-5 sm:p-6">
            <div class="mb-4 flex items-baseline justify-between gap-3">
                <h3 class="hd-card-title">{{ __('visit.attention_title') }}</h3>
                <a href="{{ route('doctor.patients', ['filter' => 'attention']) }}" class="text-sm font-semibold text-teal-700 hover:text-teal-900">{{ __('dashboard.view_all') }}</a>
            </div>
            <x-attention-list :rows="$attention->take(3)" />
        </section>
    @endif

    @if($withoutNote->isNotEmpty())
        <section class="hd-card mt-6 p-5 sm:p-6">
            <h3 class="hd-card-title">{{ __('visit.note_missing') }}</h3>
            <p class="mb-4 mt-1 text-sm text-slate-500">{{ __('visit.note_missing_desc') }}</p>
            <ul class="hd-fill-grid !gap-3">
                @foreach($withoutNote as $visit)
                    <li class="flex items-center gap-4 rounded-2xl bg-slate-50 p-4">
                        <x-avatar :name="$visit->patient->user->name" class="h-11 w-11 text-sm" />
                        <span class="min-w-0 flex-1"><strong class="block truncate text-navy-900">{{ $visit->patient->user->name }}</strong><span class="block text-sm text-slate-500">{{ $visit->scheduled_at->translatedFormat('j F, H:i') }}</span></span>
                        <a href="{{ route('encounters.edit', $visit) }}" class="hd-btn-sm hd-btn-sm--neutral shrink-0">{{ __('visit.write_note') }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @foreach([
        ['dashboard.today_schedule', $todayAppointments, 'dashboard.no_today'],
        ['dashboard.upcoming_schedule', $upcomingAppointments, 'dashboard.no_upcoming'],
    ] as [$titleKey, $rows, $emptyKey])
        <section class="hd-card mt-6">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __($titleKey) }}</h3>
                <span class="flex flex-wrap items-center gap-x-5 gap-y-2">
                    @if($loop->first)<a href="{{ route('doctor.appointments.export-pdf', ['when' => 'today']) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-teal-700 hover:text-teal-900">{{ \App\Support\Icons::svg('download', 'w-4 h-4', '2') }} {{ __('visit.print_today') }}</a>@endif
                    <a href="{{ route('doctor.appointments') }}" class="text-sm font-semibold text-teal-700 hover:text-teal-900">{{ __('dashboard.view_all') }}</a>
                </span>
            </div>
            <div class="space-y-3 p-5 sm:p-6">
                @forelse($rows as $appointment)
                    <x-doctor-appointment-row :appointment="$appointment" :lab-test-options="$labTestOptions ?? []" />
                @empty
                    <x-empty-state image="empty-appointments" size="sm" :message="__($emptyKey)" />
                @endforelse
            </div>
        </section>
    @endforeach
@endif
