<x-app-layout>
    <x-slot name="header"><h2 class="hd-page-title">{{ __('care.medications_title') }}</h2></x-slot>

    <x-form-errors />

    <div class="space-y-6">
        <div class="grid gap-6 md:auto-cols-fr md:grid-flow-col">
            <section class="hd-card p-5 sm:p-6">
                <h3 class="hd-card-title mb-4">{{ __('care.today_medicines') }}</h3>
                @if($today->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('care.no_medicines') }}</p>
                @else
                    <x-medicine-doses :doses="$today" />
                @endif
            </section>

            @if($week->sum('total') > 0)
                <section class="hd-card p-5 sm:p-6">
                    <h3 class="hd-card-title mb-4">{{ __('care.week') }}</h3>
                    <ol class="grid grid-cols-7 gap-2 text-center">
                        @foreach($week as $row)
                            @php $pct = $row['total'] ? round($row['taken'] / $row['total'] * 100) : 0; @endphp
                            <li>
                                <span class="relative mx-auto block h-20 w-full max-w-[28px] overflow-hidden rounded-lg bg-slate-100"><span class="absolute inset-x-0 bottom-0 rounded-lg bg-teal-600" style="height: {{ $pct }}%;"></span></span>
                                <span class="font-mono-data mt-2 block text-xs font-semibold text-navy-900">{{ $row['total'] ? $row['taken'] . '/' . $row['total'] : '—' }}</span>
                                <span class="block text-xs text-slate-500">{{ $row['day']->translatedFormat('D') }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        <div class="space-y-6">
            @if($suggestions->isNotEmpty())
                <section class="hd-card p-5 sm:p-6">
                    <h3 class="hd-card-title mb-4">{{ __('care.from_prescription') }}</h3>
                    <div class="hd-fill-grid">
                        @foreach($suggestions as $item)
                            <div class="rounded-2xl border border-slate-200 p-4" x-data="{ open: false }">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="min-w-0 text-sm">
                                        <p class="font-semibold text-navy-900">{{ $item->medicine_name }}</p>
                                        <p class="text-slate-500">{{ $item->dosage }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $item->prescription->appointment->doctor?->user?->name }}, {{ $item->prescription->created_at->format('d.m.Y') }}</p>
                                    </div>
                                    <button type="button" class="hd-btn-secondary" x-show="!open" @click="open = true">{{ __('care.set_times') }}</button>
                                </div>
                                <div x-show="open" x-cloak class="mt-5 border-t border-slate-100 pt-5">
                                    <x-medicine-form :action="route('medications.store')" :name="$item->medicine_name" :dosage="$item->dosage" :times="\App\Support\MedicationSchedule::guessTimes($item->dosage)" :item-id="$item->id" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="hd-card p-5 sm:p-6" x-data="{ adding: {{ $plans->isEmpty() && $suggestions->isEmpty() ? 'true' : 'false' }} }">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="hd-card-title">{{ __('care.my_medicines') }}</h3>
                    <button type="button" class="hd-btn-secondary" x-show="!adding" @click="adding = true">{{ \App\Support\Icons::svg('plus', 'w-5 h-5') }}{{ __('care.add_medicine') }}</button>
                </div>
                <div x-show="adding" x-cloak class="mb-5 rounded-2xl bg-slate-50 p-4 sm:p-5">
                    <x-medicine-form :action="route('medications.store')" />
                </div>
                <div class="hd-fill-grid">
                    @foreach($plans as $plan)
                        <div class="rounded-2xl border border-slate-200 p-4" x-data="{ open: false }">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3 text-sm">
                                    <span class="mt-0.5 text-teal-700">{{ \App\Support\Icons::svg('pill', 'w-5 h-5', '1.75') }}</span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-navy-900">{{ $plan->name }}</span>
                                        <span class="block text-slate-500">{{ $plan->dosage }}</span>
                                        <span class="font-mono-data mt-1 block text-xs font-semibold text-teal-700">{{ implode(', ', $plan->times) }}</span>
                                        @if($plan->ends_on)<span class="block text-xs text-slate-500">{{ __('care.until', ['date' => $plan->ends_on->format('d.m.Y')]) }}</span>@endif
                                    </span>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" class="hd-btn-sm hd-btn-sm--neutral" @click="open = !open">{{ __('care.edit') }}</button>
                                    <x-confirm-action :action="route('medications.finish', $plan)" :label="__('care.finish')" :title="__('care.finish_title')" :message="__('care.finish_body')" :danger="false">{{ $plan->name }}</x-confirm-action>
                                </div>
                            </div>
                            <div x-show="open" x-cloak class="mt-5 border-t border-slate-100 pt-5">
                                <x-medicine-form :action="route('medications.update', $plan)" method="PATCH" :name="$plan->name" :dosage="$plan->dosage" :times="$plan->times" :starts-on="$plan->starts_on->toDateString()" :ends-on="$plan->ends_on?->toDateString()" />
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-5 text-xs leading-relaxed text-slate-500">{{ __('care.medicine_note') }}</p>
            </section>
        </div>
    </div>
</x-app-layout>
