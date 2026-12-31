@php
    $opened = (int) \Illuminate\Support\Str::after((string) old('form_key'), 'edit_patient_') ?: $patients->first()?->id;
    $filters = [null => ['patients_all', $totals['all']], 'booked' => ['patients_booked', null], 'idle' => ['patients_idle', null], 'new' => ['patients_new', $totals['week']], 'sgk' => ['patients_sgk', $totals['sgk']]];
    $date = fn ($value, $format = 'j M Y') => $value ? \Illuminate\Support\Carbon::parse($value)->translatedFormat($format) : null;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <h2 class="hd-page-title">{{ __('admin.patients') }}</h2>
            <div class="flex items-center gap-3 flex-wrap">
                <x-export-menu type="patients" />
                <x-patient-form-modal :trigger-label="__('admin.add_patient')" trigger-class="hd-btn-primary" />
            </div>
        </div>
    </x-slot>

    <x-flash-errors field="delete" />

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex min-w-0 grow basis-80 gap-3">
            @if($filter)<input type="hidden" name="filter" value="{{ $filter }}">@endif
            <input type="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="{{ __('admin.search_patient_placeholder') }}" aria-label="{{ __('admin.search_patient_placeholder') }}" class="hd-input min-w-0 flex-1">
            <button class="hd-btn-primary shrink-0">{{ __('staff.search') }}</button>
        </form>
        <nav class="hd-tabs">
            @foreach($filters as $key => [$text, $count])
                <a href="{{ route('admin.patients', array_filter(['search' => request('search'), 'filter' => $key ?: null])) }}" class="hd-tab" aria-selected="{{ (string) $filter === (string) $key ? 'true' : 'false' }}">{{ __('admin.' . $text) }}@if($count !== null)<span class="ms-1.5 opacity-60">{{ $count }}</span>@endif</a>
            @endforeach
        </nav>
    </div>

    @if($patients->isEmpty())
        <x-blank icon="users" :message="__('admin.no_results')" />
    @else
        {{-- Solda hasta listesi, sagda secilen hastanin dosyasi; telefonda dosya tam ekran acilir. --}}
        <div class="grid gap-6 lg:grid-cols-[340px_1fr]" x-data="{ open: {{ $opened }}, sheet: false }" @keydown.escape.window="sheet = false">
            <div class="hd-card relative lg:min-h-[640px]">
                <ul class="space-y-1 p-3 lg:absolute lg:inset-0 lg:overflow-y-auto">
                    @foreach($patients as $patient)
                        <li>
                            <button type="button" class="hd-pick" @click="open = {{ $patient->id }}; sheet = true" :aria-pressed="open === {{ $patient->id }}">
                                <x-avatar :name="$patient->user->name" class="h-11 w-11 text-sm" />
                                <span class="min-w-0 flex-1 text-start">
                                    <strong>{{ $patient->user->name }}</strong>
                                    <small>{{ $patient->next_visit ? $date($patient->next_visit, 'j M, H:i') : __('admin.patients_idle') }}</small>
                                </span>
                                @if($patient->next_visit)<i aria-hidden="true"></i>@endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="hd-sheet" :class="sheet && 'is-open'">
                @foreach($patients as $patient)
                    <article x-show="open === {{ $patient->id }}" @if($patient->id !== $opened) x-cloak @endif class="hd-card flex h-full flex-col overflow-hidden">
                        <header class="hd-passport !rounded-none p-6 sm:p-8">
                            <button type="button" class="mb-5 flex items-center gap-2 text-sm font-semibold lg:hidden" @click="sheet = false">{{ \App\Support\Icons::svg('back', 'w-4 h-4', '2.2') }} {{ __('admin.back_to_list') }}</button>
                            <div class="flex flex-wrap items-center gap-5">
                                <x-avatar :name="$patient->user->name" class="h-20 w-20 text-2xl ring-4 ring-white/25" />
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-3xl font-extrabold leading-tight tracking-[-0.045em] sm:text-4xl">{{ $patient->user->name }}</h3>
                                    <p class="mt-1 truncate text-white/80">{{ $patient->contactLabel() }}</p>
                                </div>
                                @if($patient->has_sgk)<span class="rounded-full bg-white/20 px-4 py-1.5 text-sm font-semibold">SGK</span>@endif
                            </div>
                            <dl class="mt-7 grid grid-cols-2 gap-x-6 gap-y-5 sm:grid-cols-4">
                                @foreach([
                                    [__('health.age'), $patient->birth_date ? \Illuminate\Support\Carbon::parse($patient->birth_date)->age : '—'],
                                    [__('admin.total_appointments'), $patient->appointments_count],
                                    [__('visit.last_visit'), $date($patient->last_visit, 'j M') ?? __('visit.none_yet')],
                                    [__('admin.patient_debt'), number_format((float) ($debts[$patient->id] ?? 0), 0, ',', '.') . ' ₺'],
                                ] as [$label, $value])
                                    <div class="flex flex-col-reverse justify-end"><dt class="text-sm text-white/75">{{ $label }}</dt><dd class="text-2xl font-bold tracking-[-0.04em]">{{ $value }}</dd></div>
                                @endforeach
                            </dl>
                        </header>

                        <div class="grid flex-1 content-start gap-8 p-6 sm:p-8 xl:grid-cols-[1fr_1.35fr]">
                            <dl class="space-y-5">
                                @foreach([
                                    ['phone', __('admin.phone'), $patient->phone],
                                    ['card', __('admin.tc_no'), $patient->tc_no],
                                    ['heart', __('patient.birth_date'), $date($patient->birth_date)],
                                    ['calendar', __('admin.patient_since'), $date($patient->created_at)],
                                ] as [$icon, $label, $value])
                                    <div class="flex items-center gap-4">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700">{{ \App\Support\Icons::svg($icon, 'w-5 h-5', '1.75') }}</span>
                                        <div class="min-w-0"><dt class="hd-term">{{ $label }}</dt><dd class="truncate font-semibold text-navy-900">{{ $value ?: '—' }}</dd></div>
                                    </div>
                                @endforeach
                            </dl>
                            <div>
                                <h4 class="mb-4 text-lg font-bold tracking-[-0.03em] text-navy-900">{{ __('admin.patient_visits') }}</h4>
                                @forelse($patient->appointments as $visit)
                                    <div class="hd-visit {{ $visit->scheduled_at->isFuture() ? 'is-next' : '' }}">
                                        <time>{{ $visit->scheduled_at->translatedFormat('j M') }}<small>{{ $visit->scheduled_at->format('H:i') }}</small></time>
                                        <span class="min-w-0 flex-1"><strong>{{ $visit->doctor?->user?->name ?? '—' }}</strong><small>{{ $visit->doctor ? __('specialties.' . $visit->doctor->specialty) : '' }}</small></span>
                                        <span class="hd-badge hd-badge--{{ $visit->status }}">{{ __('status.' . $visit->status) }}</span>
                                    </div>
                                @empty
                                    <p class="rounded-2xl bg-slate-50 p-5 text-slate-500">{{ __('visit.none_yet') }}</p>
                                @endforelse
                            </div>
                        </div>

                        <footer class="flex flex-wrap items-center gap-3 border-t border-slate-100 p-5 sm:px-8">
                            <x-patient-form-modal :patient="$patient" :trigger-label="__('admin.edit')" trigger-class="hd-btn-secondary" />
                            <x-confirm-delete-form action="{{ route('admin.patients.destroy', $patient) }}" />
                        </footer>
                    </article>
                @endforeach
            </div>
        </div>
        <x-pager :paginator="$patients" />
    @endif
</x-app-layout>
