@props(['patient', 'full' => false])

{{-- Hastanin acil durumda da ise yarayan ozet karti. T.C. numarasi kartta maskelenir. --}}
@php
    $age = $patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->age : null;
    $masked = $patient->tc_no ? substr($patient->tc_no, 0, 3) . ' ••• •• ' . substr($patient->tc_no, -3) : '—';
@endphp

<div {{ $attributes->merge(['class' => 'hd-passport flex flex-col justify-between p-6']) }}>
    <div class="relative flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-sm text-white/70">{{ __('ui.health_card') }}</p>
            <p class="mt-1 truncate font-display text-xl font-extrabold">{{ $patient->user->name }}</p>
            <p class="font-mono-data mt-0.5 text-sm text-white/70">{{ $masked }}@if($age !== null)<span class="mx-2 text-white/40">|</span>{{ __('ui.age', ['count' => $age]) }}@endif</p>
        </div>
        <div class="shrink-0 rounded-2xl bg-white/15 px-4 py-2.5 text-center">
            <p class="font-display text-2xl font-extrabold leading-none">{{ $patient->blood_type ?: '?' }}</p>
            <p class="mt-1 text-xs text-white/70">{{ __('patient.blood_type') }}</p>
        </div>
    </div>

    <svg class="my-4 h-10 w-full text-white/30" viewBox="0 0 400 60" fill="none" stroke="currentColor" stroke-width="1.5" preserveAspectRatio="none" aria-hidden="true"><path vector-effect="non-scaling-stroke" stroke-linejoin="round" d="M0 32h118l10-12 12 12h16l8 7 14-36 16 52 10-23h20l12-10 14 10h150"/></svg>

    <div class="relative grid gap-4 text-sm {{ $full ? 'sm:grid-cols-2' : '' }}">
        <div class="min-w-0">
            <p class="text-xs text-white/60">{{ __('patient.chronic_conditions') }}</p>
            <p class="mt-0.5 font-semibold {{ $full ? '' : 'truncate' }}">{{ $patient->chronic_conditions ?: __('patient.not_provided') }}</p>
        </div>
        <div class="min-w-0">
            <p class="text-xs text-white/60">{{ __('ui.emergency_contact') }}</p>
            <p class="mt-0.5 font-semibold {{ $full ? '' : 'truncate' }}">
                @if($patient->emergency_contact_name || $patient->emergency_contact_phone)
                    {{ $patient->emergency_contact_name }}
                    <span class="font-mono-data font-normal text-white/80">{{ $patient->emergency_contact_phone }}</span>
                @else
                    {{ __('patient.not_provided') }}
                @endif
            </p>
        </div>
    </div>

    <div class="relative mt-5 flex items-center justify-between gap-3">
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $patient->has_sgk ? 'bg-emerald-300/25 text-white' : 'bg-white/10 text-white/70' }}">{{ $patient->has_sgk ? __('patient.sgk_active') : __('patient.sgk_inactive') }}</span>
        {{ $slot }}
    </div>
</div>
