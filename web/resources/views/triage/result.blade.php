@php
    $look = [
        'critical' => ['linear-gradient(120deg, #7f1d1d, #dc2626)', 3],
        'moderate' => ['linear-gradient(120deg, #7c2d12, #c2610c)', 2],
        'low' => ['linear-gradient(150deg, #08298c, #1a63f5 72%, #4fa8ff)', 1],
    ][$urgencyLevel];
    $image = \App\Support\Illustrations::specialty($specialty);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="hd-page-title">{{ __('triage.result_title') }}</h2>
            <a href="{{ route('triage.create') }}" class="hd-btn-secondary">{{ __('triage.reassess') }}</a>
        </div>
    </x-slot>

    <section class="flex flex-col gap-6 rounded-3xl p-6 text-white shadow-lift sm:p-8 md:flex-row md:items-center" style="background: {{ $look[0] }};">
        <div class="flex h-20 shrink-0 items-end gap-2" aria-hidden="true">
            @for($bar = 1; $bar <= 3; $bar++)<span class="w-5 rounded-full" style="height: {{ 24 + $bar * 18 }}px; background: rgba(255,255,255,{{ $bar <= $look[1] ? '1' : '0.25' }});"></span>@endfor
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-sm text-white/80">{{ $categoryLabel }}</p>
            <p class="mt-1 font-display text-3xl font-extrabold tracking-tight">{{ __('care.level_' . $urgencyLevel) }}</p>
            <p class="mt-2 max-w-2xl leading-relaxed text-white/90">{{ $recommendation }}</p>
        </div>
        @if($urgencyLevel === 'critical')
            <a href="tel:112" class="hd-keep-light inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-6 py-3 font-display text-xl font-extrabold" style="color:#b91c1c;">{{ \App\Support\Icons::svg('phone', 'w-5 h-5', '2') }}112</a>
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="hd-card p-6 sm:p-7">
            <h3 class="hd-card-title mb-5">{{ __('triage.action_steps_title') }}</h3>
            <ol class="space-y-4">
                @foreach(__('triage.action_steps_' . $urgencyLevel) as $step)
                    <li class="flex items-start gap-4 text-sm leading-relaxed text-slate-700">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-50 font-display font-extrabold text-teal-700">{{ $loop->iteration }}</span>
                        <span class="pt-1.5">{{ $step }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="hd-card p-6 sm:p-7">
            <div class="flex items-center gap-4">
                @if($image)<img src="{{ $image }}" alt="" class="h-16 w-16 rounded-2xl object-cover">@endif
                <div>
                    <p class="text-sm text-slate-500">{{ __('triage.recommended_specialty') }}</p>
                    <p class="font-display text-2xl font-extrabold tracking-tight text-navy-900">{{ __('specialties.' . $specialty) }}</p>
                </div>
            </div>

            @if($answeredYes->isNotEmpty())
                <p class="mb-2 mt-6 text-sm font-semibold text-navy-900">{{ __('triage.yes_answers') }}</p>
                <ul class="space-y-2 text-sm leading-relaxed text-slate-600">
                    @foreach($answeredYes as $item)
                        <li class="flex gap-2"><span class="mt-0.5 shrink-0 text-teal-700">{{ \App\Support\Icons::svg('check', 'w-4 h-4', '2.5') }}</span>{{ $item }}</li>
                    @endforeach
                </ul>
            @endif

            @if($healthNote)
                <div class="mt-6 rounded-2xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">
                    <p class="mb-1 font-semibold text-navy-900">{{ __('triage.health_note_title') }}</p>
                    @foreach(['chronic_conditions', 'current_medications'] as $note)
                        @if($healthNote[$note])<p>{{ __('patient.' . $note) }}: {{ $healthNote[$note] }}</p>@endif
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="mt-8">
        <h3 class="mb-4 font-display text-xl font-extrabold tracking-tight text-navy-900">{{ __('triage.doctors_in_field') }}</h3>
        @if($doctors->isEmpty())
            <p class="hd-card p-6 text-sm text-slate-500">{{ __('triage.no_doctors') }}</p>
        @else
            <div class="hd-fill-grid">
                @foreach($doctors as $doctor)
                    <article class="hd-card flex items-center gap-4 p-5">
                        <x-avatar :name="$doctor->user->name" :photo="$doctor->photo_url" class="h-16 w-16 text-lg" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-navy-900">{{ $doctor->user->name }}</p>
                            <p class="text-sm text-slate-500">{{ __('specialties.' . $doctor->specialty) }}</p>
                        </div>
                        <a href="{{ route('appointments.book', ['doctor_id' => $doctor->id]) }}" class="hd-btn-primary shrink-0">{{ __('triage.book') }}</a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <p class="mt-6 text-xs leading-relaxed text-slate-500">{{ __('triage.disclaimer') }}</p>
</x-app-layout>
