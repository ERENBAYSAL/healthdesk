@php
    $most = max(1, $week->max('count'));
    $work = ['patient' => ['done_patients', 'users'], 'appointment' => ['done_appointments', 'calendar'], 'invoice' => ['done_payments', 'card']];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-3">
            <h2 class="hd-page-title">{{ __('staff.title') }}</h2>
            <x-staff-form-modal :trigger-label="__('staff.add')" trigger-class="hd-btn-primary" />
        </div>
    </x-slot>

    <section class="hd-passport mb-6 grid gap-8 p-6 sm:p-8 lg:grid-cols-2">
        <div class="flex flex-col justify-between gap-8">
            <h3 class="max-w-[12ch] text-3xl font-extrabold leading-[1.05] tracking-[-0.045em] sm:text-4xl">{{ __('staff.month_team') }}</h3>
            <dl class="grid grid-cols-3 gap-4">
                @foreach($work as $type => [$text, $icon])
                    <div class="flex flex-col-reverse justify-end gap-1"><dt class="text-sm leading-snug text-white/75">{{ __('staff.' . $text) }}</dt><dd class="text-4xl font-extrabold leading-none tracking-[-0.05em] sm:text-5xl">{{ $team[$type] ?? 0 }}</dd></div>
                @endforeach
            </dl>
        </div>
        <div>
            <p class="mb-3 text-sm font-semibold">{{ __('staff.last_days') }}</p>
            <div class="grid grid-cols-7 gap-2 sm:gap-3">
                @foreach($week as $row)
                    <div class="flex min-w-0 flex-col items-center">
                        <div class="flex h-36 w-full flex-col items-center justify-end">
                            <span class="mb-1 text-xs text-white/85">{{ $row['count'] ?: '' }}</span>
                            <span class="w-full rounded-t-lg {{ $row['count'] ? 'bg-teal-300' : 'bg-white/15' }}" style="height: {{ max(5, round($row['count'] / $most * 80)) }}%"></span>
                        </div>
                        <span class="mt-2 w-full truncate text-center text-xs {{ $loop->last ? 'font-semibold text-white' : 'text-white/65' }}">{{ $row['day']->translatedFormat('j D') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if($staff->isEmpty())
        <x-blank icon="user" :message="__('staff.empty_list')" />
    @else
        <div class="space-y-4">
            @foreach($staff as $member)
                <article class="hd-card grid items-center gap-5 p-5 sm:p-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1.6fr)_auto]">
                    <div class="flex min-w-0 items-center gap-4">
                        <x-avatar :name="$member->name" class="h-16 w-16 text-lg" />
                        <div class="min-w-0">
                            <p class="truncate text-xl font-bold tracking-[-0.03em] text-navy-900">{{ $member->name }}</p>
                            <p class="truncate text-sm text-slate-500">{{ $member->email }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ __('staff.last_action') }}: <span class="font-semibold text-navy-900">{{ isset($last[$member->id]) ? \Illuminate\Support\Carbon::parse($last[$member->id])->diffForHumans() : __('staff.no_action') }}</span></p>
                        </div>
                    </div>
                    <dl class="grid grid-cols-3 gap-2 sm:gap-3">
                        @foreach($work as $type => [$text, $icon])
                            <div class="flex flex-col-reverse justify-end rounded-2xl bg-slate-50 p-3 sm:p-4"><dt class="text-xs leading-snug text-slate-500">{{ __('staff.' . $text) }}</dt><dd class="text-2xl font-bold tracking-[-0.04em] text-navy-900">{{ $month[$member->id][$type] ?? 0 }}</dd></div>
                        @endforeach
                    </dl>
                    <div class="flex flex-wrap gap-2">
                        <x-staff-form-modal :member="$member" :trigger-label="__('admin.edit')" trigger-class="hd-btn-sm hd-btn-sm--neutral" />
                        <x-confirm-delete-form action="{{ route('admin.staff.destroy', $member) }}" />
                    </div>
                </article>
            @endforeach
        </div>
        <x-pager :paginator="$staff" />
    @endif

    <section class="hd-card mt-6 p-5 sm:p-7">
        <h3 class="hd-card-title mb-5">{{ __('staff.activity') }}</h3>
        @if($activity->isEmpty())
            <p class="rounded-2xl bg-slate-50 p-5 text-slate-500">{{ __('staff.activity_none') }}</p>
        @else
            <ul class="grid gap-3 lg:grid-cols-2">
                @foreach($activity as $row)
                    @php [$text, $icon] = $work[$row['log']->subject_type]; @endphp
                    <li class="flex min-w-0 items-center gap-4 rounded-2xl bg-slate-50 p-4 {{ $loop->last && $loop->odd ? 'lg:col-span-2' : '' }}">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700">{{ \App\Support\Icons::svg($icon, 'w-5 h-5', '1.75') }}</span>
                        <span class="min-w-0 flex-1"><strong class="block truncate text-navy-900">{{ $row['patient'] ?? '—' }}</strong><span class="block truncate text-sm text-slate-500">{{ __('staff.' . $text) }}, {{ $row['log']->user?->name ?? '—' }}</span></span>
                        <time class="shrink-0 text-end text-sm text-slate-500">{{ $row['log']->created_at->translatedFormat('j M') }}<br>{{ $row['log']->created_at->format('H:i') }}</time>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
