@php
    $raw = preg_replace('/\D/', '', $doctor->phone ?? '');
    $displayPhone = strlen($raw) === 11
        ? '0 (' . substr($raw, 1, 3) . ') ' . substr($raw, 4, 3) . ' ' . substr($raw, 7, 2) . ' ' . substr($raw, 9, 2)
        : ($doctor->phone ?: __('patient.not_provided'));
    $portrait = \App\Support\DoctorPortrait::url($doctor);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="hd-page-title">{{ __('doctor.view_title') }}</h2>
            <x-doctor-profile-edit-modal :doctor="$doctor" />
        </div>
    </x-slot>

    <section class="hd-passport hd-profile">
        <div class="hd-profile-text">
            <p class="text-lg text-white/80">{{ __('specialties.' . $doctor->specialty) }}</p>
            <h3>{{ $doctor->user->name }}</h3>
            <p class="flex flex-wrap gap-x-6 gap-y-2 text-white/85">
                <span class="flex min-w-0 items-center gap-2 break-all">{{ \App\Support\Icons::svg('user', 'w-5 h-5 shrink-0', '1.75') }}{{ $doctor->user->email }}</span>
                <span class="flex items-center gap-2">{{ \App\Support\Icons::svg('phone', 'w-5 h-5 shrink-0', '1.75') }}{{ $displayPhone }}</span>
            </p>
            <dl>
                @foreach([[__('admin.total_appointments'), $total], [__('visit.completed_visits'), $completed], [__('visit.unique_patients'), $patients], [__('doctor.member_since'), $doctor->created_at->format('m.Y')]] as [$label, $value])
                    <div><dd>{{ $value }}</dd><dt>{{ $label }}</dt></div>
                @endforeach
            </dl>
        </div>
        <div class="hd-profile-photo {{ $portrait ? 'is-cut' : '' }}">
            @if($portrait)
                <img src="{{ $portrait }}" alt="{{ $doctor->user->name }}" style="--head: {{ \App\Support\DoctorPortrait::headroom($doctor) }}">
            @else
                <x-avatar :name="$doctor->user->name" :photo="$doctor->photo_url" class="h-52 w-52 text-6xl" />
            @endif
        </div>
    </section>

    <section class="hd-card mt-6 p-6 sm:p-7">
        <h3 class="hd-card-title mb-3">{{ __('doctor.bio') }}</h3>
        <p class="max-w-prose text-lg leading-relaxed text-slate-700">{{ $doctor->bio ?: __('patient.not_provided') }}</p>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2 [&>*]:min-w-0">
        <x-bar-chart :points="$week" :title="__('staff.week_title')" />
        <section class="hd-card p-5 sm:p-6">
            <h3 class="hd-card-title mb-3">{{ __('dashboard.upcoming_schedule') }}</h3>
            @forelse($upcoming as $visit)
                <a href="{{ route('doctor.patient-history', $visit->patient) }}" class="hd-visit is-next">
                    <time>{{ $visit->scheduled_at->translatedFormat('j M') }}<small>{{ $visit->scheduled_at->format('H:i') }}</small></time>
                    <x-avatar :name="$visit->patient->user->name" class="h-10 w-10 text-xs" />
                    <span class="min-w-0 flex-1"><strong>{{ $visit->patient->user->name }}</strong></span>
                    <span class="hd-badge hd-badge--{{ $visit->status }}">{{ __('status.' . $visit->status) }}</span>
                </a>
            @empty
                <p class="rounded-2xl bg-slate-50 p-5 text-slate-500">{{ __('dashboard.no_upcoming') }}</p>
            @endforelse
        </section>
    </div>
</x-app-layout>
