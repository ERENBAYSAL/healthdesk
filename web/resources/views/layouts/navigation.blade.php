@php
    $role = auth()->user()->role;
    $bell = ['notifications.index', 'notifications.*', 'bell', __('notifications.title'), $unreadNotificationCount ?? 0];

    // [rota, etkin sayilan rotalar, ikon, etiket, sayac]
    $groups = match ($role) {
        'patient' => [
            [null, [
                ['dashboard', 'dashboard', 'home', __('nav.panel'), 0],
                $bell,
            ]],
            [__('ui.group_appointments'), [
                ['appointments.book', 'appointments.book', 'plus', __('nav.book_appointment'), 0],
                ['doctors.index', 'doctors.index', 'doctor', __('nav.our_doctors'), 0],
                ['patient.visits', 'patient.visits|payments.*', 'clock', __('visits.title'), 0],
            ]],
            [__('ui.group_health'), [
                ['patient.profile.show', 'patient.profile.*', 'heart', __('nav.health_profile'), 0],
                ['medical-records', 'medical-records*', 'doc', __('nav.medical_records'), $medicalRecordsNotificationCount ?? 0],
                ['tracking', 'tracking*', 'pulse', __('care.tracking_title'), 0],
                ['medications', 'medications*', 'pill', __('care.medications_title'), 0],
                ['triage.create', 'triage.*', 'sparkle', __('nav.quick_assessment'), 0],
                ['health-tools', 'health-tools', 'chart', __('health.title'), 0],
            ]],
            [__('care.group_family'), [
                ['family', 'family*', 'users', __('care.family_title'), 0],
                ['sharing', 'sharing*', 'shield', __('care.sharing_title'), 0],
            ]],
        ],
        'doctor' => [
            [null, [
                ['dashboard', 'dashboard', 'home', __('nav.panel'), 0],
                $bell,
            ]],
            [__('ui.group_clinic'), [
                ['doctor.appointments', 'doctor.appointments|encounters.*', 'list', __('dashboard.my_appointments'), 0],
                ['doctor.patients', 'doctor.patients|doctor.patient-history', 'users', __('visit.patients'), 0],
                ['doctor.calendar', 'doctor.calendar', 'calendar', __('nav.weekly_calendar'), 0],
                ['doctor.records', 'doctor.records', 'doc', __('doctor.records_title'), 0],
            ]],
            [__('ui.group_system'), [
                ['doctor.stats', 'doctor.stats', 'chart', __('visit.stats'), 0],
                ['doctor.templates', 'doctor.templates*', 'copy', __('visit.templates'), 0],
                ['doctor.profile.show', 'doctor.profile.*', 'user', __('doctor.view_title'), 0],
                ['health-tools', 'health-tools', 'pulse', __('health.title'), 0],
            ]],
        ],
        'staff' => [
            [null, [
                ['dashboard', 'dashboard|staff.home', 'home', __('nav.panel'), 0],
                ['staff.patients.index', 'staff.patients.*', 'users', __('nav.patients'), 0],
                ['staff.appointments.index', 'staff.appointments.*', 'calendar', __('nav.appointments'), 0],
            ]],
        ],
        'admin' => [
            [null, [
                ['dashboard', 'dashboard|admin.dashboard', 'home', __('nav.panel'), 0],
                $bell,
            ]],
            [__('ui.group_clinic'), [
                ['admin.appointments', 'admin.appointments*', 'calendar', __('nav.appointments'), 0],
                ['admin.patients', 'admin.patients*', 'users', __('nav.patients'), 0],
                ['admin.doctors', 'admin.doctors*', 'heart', __('nav.doctors'), 0],
                ['admin.payments', 'admin.payments*', 'card', __('admin.payments_title'), 0],
                ['admin.time-offs.index', 'admin.time-offs.*', 'clock', __('admin.time_offs_title'), 0],
            ]],
            [__('ui.group_system'), [
                ['admin.staff.index', 'admin.staff.*', 'user', __('nav.staff'), 0],
                ['admin.audit-log.index', 'admin.audit-log.*', 'list', __('audit.title'), 0],
                ['admin.system', 'admin.system*', 'pulse', __('system.title'), \App\Support\SystemHealth::openErrors()],
                ['admin.trash', 'admin.trash', 'trash', __('nav.trash'), 0],
            ]],
        ],
        default => [],
    };
@endphp

<aside
    :class="mobileOpen ? 'translate-x-0' : '-translate-x-[110%] lg:translate-x-0'"
    class="hd-sidebar fixed bottom-3 left-3 top-3 z-40 flex w-[248px] flex-col rounded-[32px] transition-transform duration-200">

    <div class="flex h-20 shrink-0 items-center justify-between px-6">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <span class="text-[1.45rem] font-extrabold tracking-[-0.045em] text-white">HealthDesk</span>
        </a>
        <button type="button" @click="mobileOpen = false" class="p-1 text-white/80 lg:hidden" aria-label="{{ __('admin.cancel') }}">{{ \App\Support\Icons::svg('close', 'w-5 h-5', '2') }}</button>
    </div>

    <nav class="min-h-0 flex-1 overflow-y-auto px-3 pb-4">
        @if(\App\Support\TemporaryPasswords::mustChange(auth()->user()))
            <div class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-900">
                {{ __('auth.temp_banner') }}
                <a href="{{ route('profile.edit') }}" class="mt-1.5 block font-semibold underline">{{ __('auth.temp_banner_link') }}</a>
            </div>
        @endif

        @foreach($groups as [$title, $links])
            <div class="{{ $loop->first ? '' : 'mt-4' }}">
                @if($title)
                    <p class="mb-1.5 px-3 text-xs font-medium text-white/60">{{ $title }}</p>
                @endif
                @foreach($links as [$routeName, $patterns, $iconName, $label, $count])
                    @php $active = request()->routeIs(...explode('|', $patterns)); @endphp
                    <a href="{{ route($routeName) }}" class="hd-sidebar-link {{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif>
                        <span class="hd-sidebar-icon">{{ \App\Support\Icons::svg($iconName, 'w-[18px] h-[18px]', '1.75') }}</span>
                        <span class="min-w-0 flex-1 leading-snug">{{ $label }}</span>
                        @if($count > 0)
                            <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-orange-500 px-1.5 text-[11px] font-bold text-white">{{ $count > 99 ? '99+' : $count }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
</aside>
