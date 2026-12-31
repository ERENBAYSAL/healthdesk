<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="hd-page-title">{{ __('visit.stats') }}</h2>
            <nav class="hd-tabs">
                @foreach($periods as $period)
                    <a href="{{ route('doctor.stats', ['months' => $period]) }}" class="hd-tab" aria-selected="{{ $months === $period ? 'true' : 'false' }}" @if($months === $period) aria-current="page" @endif>{{ __('visit.period', ['count' => $period]) }}</a>
                @endforeach
            </nav>
        </div>
    </x-slot>

    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-stat-card :label="__('visit.completed_visits')" :value="$completed" :icon="\App\Support\Icons::svg('check')" tone="teal" />
        <x-stat-card :label="__('visit.unique_patients')" :value="$patients" :icon="\App\Support\Icons::svg('users')" tone="blue" />
        <x-stat-card :label="__('visit.no_show_rate')" :value="$noShowRate === null ? '—' : '%' . $noShowRate" :icon="\App\Support\Icons::svg('clock')" tone="amber" />
        <x-stat-card :label="__('visit.returning')" :value="$returningRate === null ? '—' : '%' . $returningRate" :icon="\App\Support\Icons::svg('heart')" tone="emerald" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-bar-chart :points="$visitsByMonth" :title="__('visit.visits_by_month')" />
        <x-bar-chart :points="$newByMonth" :title="__('visit.new_by_month')" />
        <x-bar-chart :points="$byHour" :title="__('visit.busy_hours')" />
        <x-bar-chart :points="$byDay" :title="__('visit.busy_days')" />
    </div>

    <section class="hd-card mt-6 p-5 sm:p-6">
        <h3 class="hd-card-title mb-5">{{ __('visit.top_diagnoses') }}</h3>
        @if($diagnoses->isEmpty())
            <p class="text-sm text-slate-500">{{ __('visit.no_data') }}</p>
        @else
            <ul class="grid gap-x-10 gap-y-4 md:grid-cols-2">
                @foreach($diagnoses as $row)
                    <li class="text-sm">
                        <span class="mb-1.5 flex justify-between gap-4"><span class="text-navy-900">{{ $row['label'] }}</span><span class="font-mono-data font-semibold text-navy-900">{{ $row['value'] }}</span></span>
                        <span class="block h-2 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full bg-teal-600" style="width: {{ round($row['value'] / $diagnoses->max('value') * 100) }}%"></span></span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
