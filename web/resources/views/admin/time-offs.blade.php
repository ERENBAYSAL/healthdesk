@php
    $label = fn ($off) => $off->doctor_id === null ? ($off->reason ?: __('admin.time_off_all_clinic')) : ($off->doctor?->user?->name ?? '—');
    $away = $next ? (int) today()->diffInDays($next->starts_on) : 0;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('admin.time_offs_title') }}</h2>
    </x-slot>

    <section class="hd-passport mb-6 grid gap-x-8 gap-y-6 p-6 sm:grid-cols-2 sm:p-8 xl:grid-cols-[1.3fr_1.5fr_auto] xl:items-center">
        <div class="min-w-0">
            <p class="text-sm text-white/75">{{ __('admin.off_today') }}</p>
            <p class="mt-1 text-xl font-bold tracking-[-0.03em]">{{ $today->isEmpty() ? __('admin.off_today_none') : $today->map($label)->implode(', ') }}</p>
        </div>
        <div class="flex min-w-0 items-center gap-4">
            @if($next)
                <span class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-2xl" style="background: #fff; color: #0a3aa8;"><strong class="text-2xl leading-none">{{ $next->starts_on->format('j') }}</strong><span class="mt-1 text-xs font-semibold">{{ $next->starts_on->translatedFormat('M') }}</span></span>
                <span class="min-w-0">
                    <span class="block text-sm text-white/75">{{ __('admin.off_next') }}, {{ $away === 1 ? __('admin.off_tomorrow') : __('admin.off_in_days', ['count' => $away]) }}</span>
                    <strong class="block truncate text-xl tracking-[-0.03em]">{{ $label($next) }}</strong>
                </span>
            @else
                <span><span class="block text-sm text-white/75">{{ __('admin.off_next') }}</span><strong class="block text-xl tracking-[-0.03em]">{{ __('admin.time_off_none') }}</strong></span>
            @endif
        </div>
        <div class="flex gap-10">
        @foreach(['off_doctors' => $timeOffs->whereNotNull('doctor_id')->count(), 'off_holidays' => $timeOffs->whereNull('doctor_id')->count()] as $key => $count)
            <div><p class="text-sm text-white/75">{{ __('admin.' . $key) }}</p><p class="mt-1 text-4xl font-extrabold leading-none tracking-[-0.05em]">{{ $count }}</p></div>
        @endforeach
        </div>
    </section>

    <div class="grid items-stretch gap-6 xl:grid-cols-[1fr_360px]" x-data="timeOffCalendar(@js($calendar + ['doctor' => (string) old('doctor_id'), 'from' => (string) old('starts_on'), 'to' => (string) old('ends_on')]))">
        <section class="hd-card p-4 sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h3 class="text-2xl font-bold tracking-[-0.04em] text-navy-900 first-letter:uppercase" x-text="title"></h3>
                <div class="flex gap-2">
                    <button type="button" class="hd-round" @click="move(-1)" :disabled="!canGoBack" aria-label="{{ __('admin.month_prev') }}">{{ \App\Support\Icons::svg('back', 'w-5 h-5', '2') }}</button>
                    <button type="button" class="hd-round" @click="move(1)" aria-label="{{ __('admin.month_next') }}">{{ \App\Support\Icons::svg('arrow', 'w-5 h-5', '2') }}</button>
                </div>
            </div>
            <div class="hd-month">
                <template x-for="name in weekdays" :key="name"><span class="hd-month-name" x-text="name"></span></template>
                <template x-for="day in days" :key="day.iso">
                    <button type="button" class="hd-day" @click="pick(day)" :disabled="day.past" :aria-pressed="picked(day)"
                        :class="{ 'is-outside': day.outside, 'is-past': day.past, 'is-closed': day.closed, 'is-holiday': day.holiday, 'is-today': day.iso === today, 'is-picked': picked(day) }">
                        <span class="hd-day-top"><b x-text="day.number"></b><small x-show="day.count" x-text="@js(__('admin.off_visits')).replace(':count', day.count)"></small></span>
                        <template x-for="(off, index) in day.offs.slice(0, 2)" :key="index"><span class="hd-day-off" :class="off.doctor === null && 'is-clinic'" x-text="off.name"></span></template>
                        <span class="hd-day-more" x-show="day.offs.length > 2" x-text="'+' + (day.offs.length - 2)"></span>
                    </button>
                </template>
            </div>
        </section>

        <section class="hd-card flex flex-col p-6 sm:p-7">
            <h3 class="hd-card-title">{{ __('admin.off_new') }}</h3>
            <p class="mb-5 mt-1 text-sm text-slate-500">{{ __('admin.off_pick_hint') }}</p>
            <form method="POST" action="{{ route('admin.time-offs.store') }}" class="flex flex-1 flex-col gap-4">
                @csrf
                <div>
                    <label for="doctor_id" class="hd-label">{{ __('admin.time_off_scope') }}</label>
                    <select id="doctor_id" name="doctor_id" class="hd-input" x-model="doctor">
                        <option value="">{{ __('admin.time_off_all_clinic') }}</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}">{{ $doctor->user?->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('doctor_id')" class="mt-2" />
                </div>
                @foreach([['starts_on', 'time_off_starts', 'from'], ['ends_on', 'time_off_ends', 'to']] as [$field, $text, $model])
                    <div>
                        <label for="{{ $field }}" class="hd-label">{{ __('admin.' . $text) }}</label>
                        <input id="{{ $field }}" class="hd-input" type="date" name="{{ $field }}" x-model="{{ $model }}" min="{{ now()->toDateString() }}" required>
                        <x-input-error :messages="$errors->get($field)" class="mt-2" />
                    </div>
                @endforeach
                <div>
                    <label for="reason" class="hd-label">{{ __('admin.time_off_reason') }}</label>
                    <input id="reason" class="hd-input" type="text" name="reason" value="{{ old('reason') }}" maxlength="255">
                    <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                </div>
                <div class="mt-auto space-y-4 pt-2">
                    <p x-show="from" x-cloak class="rounded-2xl p-4 text-sm font-semibold" :class="conflicts ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-800'"
                        x-text="conflicts ? @js(__('admin.off_conflict')).replace(':count', conflicts) : @js(__('admin.off_free'))"></p>
                    <button class="hd-btn-primary w-full">{{ __('admin.time_off_add') }}</button>
                </div>
            </form>
        </section>
    </div>

    <h3 class="mb-4 mt-9 text-2xl font-bold tracking-[-0.04em] text-navy-900">{{ __('admin.off_planned') }}</h3>
    @if($timeOffs->isEmpty())
        <x-blank icon="calendar" :message="__('admin.time_off_none')" />
    @else
        <div class="hd-fill-grid">
            @foreach($timeOffs as $off)
                @php $span = (int) $off->starts_on->diffInDays($off->ends_on) + 1; @endphp
                <article class="hd-card flex items-center gap-4 p-5">
                    @if($off->doctor_id === null)
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-700">{{ \App\Support\Icons::svg('home', 'w-7 h-7', '1.6') }}</span>
                    @else
                        <x-avatar :name="$off->doctor?->user?->name ?? '—'" :photo="$off->doctor?->photo_url" class="h-14 w-14 text-base" />
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold text-navy-900">{{ $off->doctor_id === null ? __('admin.time_off_all_clinic') : ($off->doctor?->user?->name ?? '—') }}</p>
                        <p class="text-sm font-semibold text-teal-700">{{ $off->starts_on->translatedFormat('j M') }}@if($span > 1) - {{ $off->ends_on->translatedFormat('j M') }}@endif<span class="font-normal text-slate-500">, {{ __('admin.off_days', ['count' => $span]) }}</span></p>
                        @if($off->reason)<p class="truncate text-sm text-slate-500">{{ $off->reason }}</p>@endif
                    </div>
                    <x-confirm-delete-form action="{{ route('admin.time-offs.destroy', $off) }}" />
                </article>
            @endforeach
        </div>
    @endif
</x-app-layout>
