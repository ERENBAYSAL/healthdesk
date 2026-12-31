<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('visits.title') }}</h2>
    </x-slot>

    <div class="space-y-6">
        @if($visits->isNotEmpty())
            <div x-data="{ show: false, loading: false }" class="hd-card p-6">
                <div class="flex items-center justify-between gap-3" :class="show ? 'mb-4' : ''">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-navy-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" /></svg>
                        <p class="hd-eyebrow">{{ __('visits.ai_summary_title') }}</p>
                    </div>
                    <button
                        type="button"
                        @click="loading = true; setTimeout(() => { loading = false; show = true }, 1100)"
                        x-show="!loading && !show"
                        class="hd-btn-secondary text-sm"
                    >
                        {{ __('visits.ai_summary_button') }}
                    </button>
                    <span x-show="loading" x-cloak class="text-sm text-gray-500">{{ __('clinical.ai_summary_loading') }}</span>
                </div>

                <div x-show="show" x-transition x-cloak>
                    <p class="text-sm text-gray-700 mb-4">{{ __('visits.ai_summary_intro', ['count' => $totalVisits]) }}</p>

                    <div class="grid sm:grid-cols-2 gap-6 mb-4">
                        @if($topDoctor)
                            <div>
                                <p class="hd-term mb-2">{{ __('visits.ai_summary_top_doctor_title') }}</p>
                                <p class="text-sm text-gray-700">{{ $topDoctor->user->name }} — {{ __('specialties.' . $topDoctor->specialty) }}</p>
                            </div>
                        @endif

                        <div>
                            <p class="hd-term mb-2">{{ __('clinical.ai_summary_meds_title') }}</p>
                            @if($medications->isEmpty())
                                <p class="text-sm text-gray-500">{{ __('clinical.ai_summary_no_meds') }}</p>
                            @else
                                <ul class="text-sm text-gray-700 space-y-1">
                                    @foreach($medications as $med)
                                        <li class="flex items-start gap-1.5"><span class="text-navy-300">•</span>{{ $med }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>

                    @if($recentLabs->isNotEmpty())
                        <div class="mb-4">
                            <p class="hd-term mb-2">{{ __('clinical.ai_summary_labs_title') }}</p>
                            <ul class="text-sm text-gray-700 space-y-1">
                                @foreach($recentLabs as $lab)
                                    <li class="flex items-start gap-1.5"><span class="text-navy-300">•</span>{{ $lab->test_name }}: <span class="font-medium">{{ $lab->result }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="rounded-2xl border border-amber-200 bg-amber-50 text-amber-900 p-3 text-xs">
                        {{ __('clinical.ai_summary_disclaimer') }}
                    </div>
                </div>
            </div>
        @endif

        @if($visits->isEmpty())
            <div class="hd-card p-8 text-center">
                <p class="text-gray-500 text-sm">{{ __('visits.no_visits') }}</p>
            </div>
        @else
            <ol class="relative space-y-4 before:absolute before:bottom-8 before:left-8 before:top-8 before:w-0.5 before:bg-slate-200 max-sm:before:hidden">
                @foreach($visits as $visit)
                    <li class="relative flex gap-5">
                        <x-date-box :date="$visit->scheduled_at" class="relative hidden h-fit self-start ring-4 ring-[#f3f7fd] sm:flex" />
                        <article class="hd-card min-w-0 flex-1 p-5 sm:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-4">
                                <div class="flex min-w-0 items-center gap-4">
                                    <x-avatar :name="$visit->doctor->user->name" :photo="$visit->doctor->photo_url" class="h-12 w-12 text-sm" />
                                    <div class="min-w-0">
                                        <p class="font-semibold text-navy-900">{{ $visit->doctor->user->name }}</p>
                                        <p class="text-sm text-slate-500">{{ __('specialties.' . $visit->doctor->specialty) }}</p>
                                    </div>
                                </div>
                                <p class="font-mono-data text-sm text-slate-500">{{ $visit->scheduled_at->format('d.m.Y H:i') }}</p>
                            </div>

                            @if($visit->prescription && $visit->prescription->items->isNotEmpty())
                                <div class="mt-5">
                                    <p class="hd-term mb-2">{{ __('clinical.prescription_label') }}</p>
                                    <ul class="grid gap-2 sm:grid-cols-2">
                                        @foreach($visit->prescription->items as $item)
                                            <li class="flex items-start gap-3 rounded-2xl bg-slate-50 p-3 text-sm">
                                                <span class="text-teal-700">{{ \App\Support\Icons::svg('pill', 'w-5 h-5', '1.75') }}</span>
                                                <span><span class="block font-semibold text-navy-900">{{ $item->medicine_name }}</span><span class="text-slate-500">{{ $item->dosage }}</span></span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-sm">
                                @if($visit->invoice)
                                    <span class="font-mono-data font-semibold text-navy-900">{{ number_format((float) $visit->invoice->amount, 2) }} ₺</span>
                                    @if($visit->invoice->status === 'paid')
                                        <span class="hd-badge hd-badge--completed">{{ __('admin.paid') }}</span>
                                    @else
                                        <a href="{{ route('payments.create', $visit->invoice) }}" class="hd-btn-primary !py-2">{{ __('payment.pay_now') }}</a>
                                    @endif
                                @else
                                    <span class="text-slate-400">{{ __('admin.no_invoice') }}</span>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</x-app-layout>
