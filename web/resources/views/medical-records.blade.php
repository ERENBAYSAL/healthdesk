<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="hd-page-title">{{ __('records.title') }}</h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('tracking', ['tab' => 'labs']) }}" class="hd-btn-secondary">{{ \App\Support\Icons::svg('pulse', 'w-5 h-5') }}{{ __('care.type_labs') }}: {{ __('care.tracking_title') }}</a>
                <a href="{{ route('medical-records.timeline') }}" class="hd-btn-secondary">{{ \App\Support\Icons::svg('clock', 'w-5 h-5') }}{{ __('records.timeline_title') }}</a>
                <a href="{{ route('medical-records.fhir') }}" class="hd-btn-secondary" title="{{ __('records.download_hint') }}">{{ \App\Support\Icons::svg('download', 'w-5 h-5') }}{{ __('records.download') }}</a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6" x-data="{ tab: 'all' }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="hd-tabs" role="tablist">
                @foreach([
                    ['all', __('ui.all'), null],
                    ['encounters', __('records.encounter_notes'), $encounters->count()],
                    ['prescriptions', __('records.prescriptions'), $prescriptions->count()],
                    ['labs', __('records.lab_results'), $labResults->count()],
                    ['invoices', __('records.invoices'), $invoices->count()],
                ] as [$key, $label, $count])
                    <button type="button" role="tab" class="hd-tab" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'">{{ $label }}@if($count !== null) ({{ $count }})@endif</button>
                @endforeach
            </div>
        </div>

        <div class="space-y-6">
        <div class="hd-card" x-show="tab === 'all' || tab === 'encounters'">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('records.encounter_notes') }}</h3>
            </div>
            <div class="p-6">
                @if($encounters->isEmpty())
                    <x-empty-state image="empty-records" size="sm" :message="__('records.no_encounters')" />
                @else
                    <div class="hd-fill-grid">
                        @foreach($encounters as $note)
                            <div class="rounded-2xl border border-slate-200  p-4 text-sm">
                                <div class="flex justify-between items-start mb-3">
                                    <p class="font-semibold text-navy-900">{{ $note->doctor?->user?->name }}</p>
                                    <p class="text-xs text-gray-500 font-mono-data">{{ $note->appointment?->scheduled_at?->format('d.m.Y') }}</p>
                                </div>

                                <p class="hd-term">{{ __('clinical.encounter_complaint') }}</p>
                                <p class="text-navy-900 mb-3" style="white-space: pre-line;">{{ $note->chief_complaint }}</p>

                                @if($note->findings)
                                    <p class="hd-term">{{ __('clinical.encounter_findings') }}</p>
                                    <p class="text-navy-900 mb-3" style="white-space: pre-line;">{{ $note->findings }}</p>
                                @endif

                                <p class="hd-term">{{ __('clinical.encounter_diagnosis') }}</p>
                                <p class="text-navy-900 font-medium mb-3" style="white-space: pre-line;">{{ $note->diagnosis }}</p>

                                @if($note->plan)
                                    <p class="hd-term">{{ __('clinical.encounter_plan') }}</p>
                                    <p class="text-navy-900" style="white-space: pre-line;">{{ $note->plan }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="hd-card" x-show="tab === 'all' || tab === 'prescriptions'">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('records.prescriptions') }}</h3>
            </div>
            <div class="p-6">
                @if($prescriptions->isEmpty())
                    <x-empty-state image="empty-records" size="sm" :message="__('records.no_prescriptions')" />
                @else
                    <div class="hd-fill-grid">
                        @foreach($prescriptions as $prescription)
                            <div class="rounded-2xl border border-slate-200  p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <p class="font-semibold text-navy-900">{{ $prescription->appointment->doctor->user->name }}</p>
                                    <p class="text-xs text-gray-500 font-mono-data">{{ $prescription->created_at->format('d.m.Y') }}</p>
                                </div>

                                @if($prescription->notes)
                                    <p class="text-sm text-gray-600 mb-2 italic">{{ $prescription->notes }}</p>
                                @endif

                                <ul class="text-sm space-y-1">
                                    @foreach($prescription->items as $item)
                                        <li class="flex justify-between border-t border-gray-100 pt-1">
                                            <span>{{ $item->medicine_name }}</span>
                                            <span class="text-gray-500">{{ $item->dosage }}</span>
                                        </li>
                                    @endforeach
                                </ul>

                                <a href="{{ route('prescriptions.pdf', $prescription) }}" class="text-xs text-navy-700 underline mt-2 inline-block">{{ __('records.download_pdf') }}</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="hd-card" x-show="tab === 'all' || tab === 'labs'">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('records.lab_results') }}</h3>
            </div>
            <div class="p-6">
                @if($labResults->isEmpty())
                    <x-empty-state image="empty-records" size="sm" :message="__('records.no_lab_results')" />
                @else
                    <div class="hd-fill-grid">
                        @foreach($labResults as $result)
                            <div class="rounded-2xl border border-slate-200  p-4" x-data="{ open: false }">
                                <div class="flex justify-between items-center gap-4">
                                    <div class="flex items-center gap-4 min-w-0">
                                        @if($result->image_path)
                                            <button type="button" @click="open = true" class="shrink-0 overflow-hidden border border-gray-200 hover:border-navy-700 transition-colors" style="width:64px;height:64px;" title="{{ __('records.view_image') }}">
                                                <img src="{{ asset($result->image_path) }}" alt="{{ $result->test_name }}" class="w-full h-full object-cover">
                                            </button>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-semibold text-navy-900">{{ $result->test_name }}</p>
                                            <p class="text-xs text-gray-500 font-mono-data">{{ $result->tested_at->format('d.m.Y') }}</p>
                                        </div>
                                    </div>
                                    <span class="text-sm font-semibold text-navy-900 shrink-0">{{ $result->result }}</span>
                                </div>
                                @if($result->file_path)
                                    <a href="{{ route('lab-results.file', $result) }}" target="_blank" class="text-xs text-navy-700 underline mt-2 inline-block">{{ __('records.view_report') }}</a>
                                @endif

                                @if($result->image_path)
                                    <template x-teleport="body">
                                        <div x-show="open" style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4" @keydown.escape.window="open = false">
                                            <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" @click="open = false"></div>
                                            <div class="relative bg-white shadow-2xl border-t-4 border-navy-700 w-full max-w-3xl"
                                                 x-show="open"
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="opacity-0 scale-95"
                                                 x-transition:enter-end="opacity-100 scale-100">
                                                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                                                    <div>
                                                        <p class="font-semibold text-navy-900">{{ $result->test_name }}</p>
                                                        <p class="text-xs text-gray-500 font-mono-data">{{ $result->tested_at->format('d.m.Y') }}</p>
                                                    </div>
                                                    <button type="button" @click="open = false" style="width:32px;height:32px;border-radius:50%;" class="flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors shrink-0">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    </button>
                                                </div>
                                                <div class="bg-black flex items-center justify-center">
                                                    <img src="{{ asset($result->image_path) }}" alt="{{ $result->test_name }}" style="max-height:70vh;max-width:100%;object-fit:contain;">
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="hd-card" x-show="tab === 'all' || tab === 'invoices'">
            <div class="hd-card-header">
                <h3 class="hd-card-title">{{ __('records.invoices') }}</h3>
            </div>
            <div class="p-6">
                @if($invoices->isEmpty())
                    <x-empty-state image="empty-records" size="sm" :message="__('records.no_invoices')" />
                @else
                    <div class="hd-fill-grid">
                        @foreach($invoices as $invoice)
                            <div class="rounded-2xl border border-slate-200  p-4 flex justify-between items-center">
                                <div>
                                    <p class="font-semibold text-navy-900">{{ $invoice->appointment->doctor->user->name }}</p>
                                    <p class="text-xs text-gray-500 font-mono-data">{{ $invoice->created_at->format('d.m.Y') }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-navy-900 font-mono-data">{{ number_format($invoice->amount, 2) }} ₺</p>
                                    <span class="hd-badge {{ $invoice->status === 'paid' ? 'hd-badge--completed' : 'hd-badge--pending' }}">
                                        {{ $invoice->status === 'paid' ? __('records.paid') : __('records.unpaid') }}
                                    </span>
                                    <a href="{{ route('invoices.pdf', $invoice) }}" class="text-xs text-navy-700 underline block mt-1">{{ __('records.download_pdf') }}</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
